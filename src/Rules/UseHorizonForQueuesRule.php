<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Rules;

use JayGaha\AiPrepKit\Contracts\Rule;
use JayGaha\AiPrepKit\Data\ClassInfo;
use JayGaha\AiPrepKit\Data\FixerResult;
use JayGaha\AiPrepKit\Data\RuleResult;
use JayGaha\AiPrepKit\Data\RuleViolation;
use PhpParser\Error;
use PhpParser\Node;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;
use PhpParser\ParserFactory;

class UseHorizonForQueuesRule implements Rule
{
    public function key(): string
    {
        return 'use_horizon_for_queues';
    }

    public function label(): string
    {
        return 'Use Horizon for Queues';
    }

    /**
     * @param  array<ClassInfo>  $classInfos
     */
    public function evaluate(string $basePath, array $classInfos): RuleResult
    {
        $violations = [];

        // Check for Job classes without ShouldQueue
        foreach ($classInfos as $classInfo) {
            if ($this->isJobClass($classInfo) && ! in_array('ShouldQueue', $classInfo->interfaces, true)) {
                $violations[] = new RuleViolation(
                    ruleKey: $this->key(),
                    filePath: $classInfo->filePath,
                    className: $classInfo->className,
                    line: null,
                    message: "Job class {$classInfo->className} does not implement ShouldQueue.",
                    severity: 'error',
                    suggestion: 'Add `implements ShouldQueue` to enable async processing.',
                    autoFixable: true,
                );
            }
        }

        // Check for direct Queue::push() calls
        foreach ($classInfos as $classInfo) {
            if (in_array('Queue', $classInfo->facadeCalls, true)) {
                $directPushLines = $this->findDirectQueuePush($classInfo->filePath);

                foreach ($directPushLines as $line) {
                    $violations[] = new RuleViolation(
                        ruleKey: $this->key(),
                        filePath: $classInfo->filePath,
                        className: $classInfo->className,
                        line: $line,
                        message: "Direct Queue::push() call found in {$classInfo->className}.",
                        severity: 'warning',
                        suggestion: 'Use a dedicated Job class with dispatch() instead of Queue::push().',
                        autoFixable: true,
                    );
                }
            }
        }

        // Check for Horizon installation
        $composerPath = rtrim($basePath, '/').'/composer.json';
        if (file_exists($composerPath)) {
            $content = (string) file_get_contents($composerPath);
            $hasQueues = ! empty(array_filter(
                $classInfos,
                fn (ClassInfo $c) => in_array('ShouldQueue', $c->interfaces, true)
                || in_array('Queue', $c->facadeCalls, true)
                || in_array('Bus', $c->facadeCalls, true),
            ));

            if ($hasQueues && ! str_contains($content, 'laravel/horizon')) {
                $violations[] = new RuleViolation(
                    ruleKey: $this->key(),
                    filePath: $composerPath,
                    className: null,
                    line: null,
                    message: 'Queue usage detected but Laravel Horizon is not installed.',
                    severity: 'info',
                    suggestion: 'Install laravel/horizon for queue monitoring and management.',
                );
            }
        }

        return new RuleResult(
            key: $this->key(),
            label: $this->label(),
            violations: $violations,
        );
    }

    public function canAutoFix(): bool
    {
        return true;
    }

    /**
     * @param  array<RuleViolation>  $violations
     */
    public function fix(string $basePath, array $violations, bool $dryRun): FixerResult
    {
        $filesCreated = 0;
        $changes = [];

        foreach ($violations as $violation) {
            if (! $violation->autoFixable) {
                continue;
            }

            // Add ShouldQueue interface to Job classes that are missing it
            if (str_contains($violation->message, 'does not implement ShouldQueue')) {
                $result = $this->addShouldQueueToJob($violation->filePath, $dryRun);
                $filesCreated += $result['files_created'];
                $changes = [...$changes, ...$result['changes']];

                continue;
            }

            // Generate a Job stub with ShouldQueue for direct Queue::push violations
            if (str_contains($violation->message, 'Queue::push()')) {
                $className = ($violation->className ?? 'Process').'Job';
                $result = $this->generateJobStub($basePath, $className, $dryRun);
                $filesCreated += $result['files_created'];
                $changes = [...$changes, ...$result['changes']];
            }
        }

        return new FixerResult(
            key: $this->key(),
            label: $this->label(),
            success: true,
            filesChanged: $filesCreated,
            changes: $changes,
        );
    }

    /**
     * @return array{files_created: int, changes: array<string>}
     */
    private function addShouldQueueToJob(string $filePath, bool $dryRun): array
    {
        $code = file_get_contents($filePath);
        if ($code === false) {
            return ['files_created' => 0, 'changes' => []];
        }

        $relativePath = basename($filePath);

        // Already implements ShouldQueue — skip
        if (str_contains($code, 'ShouldQueue')) {
            return ['files_created' => 0, 'changes' => ["{$relativePath} already implements ShouldQueue."]];
        }

        if ($dryRun) {
            return ['files_created' => 0, 'changes' => ["[dry-run] Would add ShouldQueue to {$relativePath}"]];
        }

        // Add use statement if missing
        if (! str_contains($code, 'use Illuminate\Contracts\Queue\ShouldQueue;')) {
            $code = (string) preg_replace(
                '/(namespace\s+[^;]+;\s*\n)/',
                "$1\nuse Illuminate\\Contracts\\Queue\\ShouldQueue;\n",
                $code,
                1,
            );
        }

        // Add ShouldQueue to class declaration
        $code = (string) preg_replace(
            '/class\s+(\w+)(\s+extends\s+\w+)?(\s+implements\s+)([^\n{]+)/',
            'class $1$2$3ShouldQueue, $4',
            $code,
            1,
        );

        // Handle classes with no existing implements clause
        if (! str_contains($code, 'implements')) {
            $code = (string) preg_replace(
                '/class\s+(\w+)(\s+extends\s+\w+)?/',
                'class $1$2 implements ShouldQueue',
                $code,
                1,
            );
        }

        file_put_contents($filePath, $code);

        return ['files_created' => 1, 'changes' => ["Added ShouldQueue to {$relativePath}"]];
    }

    private function isJobClass(ClassInfo $classInfo): bool
    {
        if (str_contains($classInfo->filePath, 'Jobs/') || str_contains($classInfo->filePath, 'Jobs\\')) {
            return true;
        }

        if ($classInfo->className !== null && str_ends_with($classInfo->className, 'Job')) {
            return true;
        }

        return false;
    }

    /**
     * @return array<int>
     */
    private function findDirectQueuePush(string $filePath): array
    {
        $code = file_get_contents($filePath);
        if ($code === false) {
            return [];
        }

        $parser = (new ParserFactory)->createForNewestSupportedVersion();

        try {
            $ast = $parser->parse($code);
        } catch (Error) {
            return [];
        }

        if ($ast === null) {
            return [];
        }

        $visitor = new class extends NodeVisitorAbstract
        {
            /** @var array<int> */
            public array $foundLines = [];

            public function enterNode(Node $node): ?int
            {
                if (
                    $node instanceof StaticCall
                    && $node->class instanceof Name
                    && $node->class->getLast() === 'Queue'
                    && $node->name instanceof Node\Identifier
                    && $node->name->name === 'push'
                ) {
                    $this->foundLines[] = $node->getStartLine();
                }

                return null;
            }
        };

        $traverser = new NodeTraverser;
        $traverser->addVisitor($visitor);
        $traverser->traverse($ast);

        return $visitor->foundLines;
    }

    /**
     * @return array{files_created: int, changes: array<string>}
     */
    private function generateJobStub(string $basePath, string $className, bool $dryRun): array
    {
        $dir = rtrim($basePath, '/').'/app/Jobs';
        $filePath = $dir.'/'.$className.'.php';

        if (file_exists($filePath)) {
            return ['files_created' => 0, 'changes' => ["{$className} already exists."]];
        }

        $content = $this->renderJobStub($className);

        $relativePath = str_replace(rtrim($basePath, '/').'/', '', $filePath);

        if ($dryRun) {
            return ['files_created' => 0, 'changes' => ["[dry-run] Would create {$relativePath}"]];
        }

        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        file_put_contents($filePath, $content);

        return ['files_created' => 1, 'changes' => ["Created {$relativePath}"]];
    }

    private function renderJobStub(string $className): string
    {
        $stubPath = dirname(__DIR__, 2).'/stubs/ai-job.stub';
        if (file_exists($stubPath)) {
            $content = (string) file_get_contents($stubPath);

            return str_replace(
                ['{{ namespace }}', '{{ class }}'],
                ['App\\Jobs', $className],
                $content,
            );
        }

        return <<<PHP
        <?php

        declare(strict_types=1);

        namespace App\\Jobs;

        use Illuminate\\Bus\\Queueable;
        use Illuminate\\Contracts\\Queue\\ShouldQueue;
        use Illuminate\\Foundation\\Bus\\Dispatchable;
        use Illuminate\\Queue\\InteractsWithQueue;
        use Illuminate\\Queue\\SerializesModels;

        class {$className} implements ShouldQueue
        {
            use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

            public function handle(): void
            {
                // TODO: Implement job logic
            }
        }
        PHP;
    }
}
