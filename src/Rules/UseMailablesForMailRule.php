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
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;
use PhpParser\ParserFactory;

class UseMailablesForMailRule implements Rule
{
    public function key(): string
    {
        return 'use_mailables_for_mail';
    }

    public function label(): string
    {
        return 'Use Mailables for Mail';
    }

    /**
     * @param  array<ClassInfo>  $classInfos
     */
    public function evaluate(string $basePath, array $classInfos): RuleResult
    {
        $violations = [];

        foreach ($classInfos as $classInfo) {
            if (! in_array('Mail', $classInfo->facadeCalls, true)) {
                continue;
            }

            $directUsages = $this->findDirectMailUsage($classInfo->filePath);

            foreach ($directUsages as $usage) {
                $violations[] = new RuleViolation(
                    ruleKey: $this->key(),
                    filePath: $classInfo->filePath,
                    className: $classInfo->className,
                    line: $usage['line'],
                    message: "Direct Mail::{$usage['method']}() call found in {$classInfo->className}.",
                    severity: 'error',
                    suggestion: 'Use a dedicated Mailable class instead of Mail::'.$usage['method'].'().',
                    autoFixable: true,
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
        $generated = [];

        foreach ($violations as $violation) {
            if (! $violation->autoFixable) {
                continue;
            }

            $mailableName = $this->deriveMailableName($violation->className);
            if (in_array($mailableName, $generated, true)) {
                continue;
            }

            $result = $this->generateMailableStub($basePath, $mailableName, $dryRun);
            $filesCreated += $result['files_created'];
            $changes = [...$changes, ...$result['changes']];
            $generated[] = $mailableName;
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
     * @return array<array{method: string, line: int}>
     */
    private function findDirectMailUsage(string $filePath): array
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
            /** @var array<array{method: string, line: int}> */
            public array $foundUsages = [];

            private const array DIRECT_METHODS = ['raw', 'send', 'html'];

            public function enterNode(Node $node): ?int
            {
                if (
                    $node instanceof StaticCall
                    && $node->class instanceof Name
                    && $node->class->getLast() === 'Mail'
                    && $node->name instanceof Identifier
                    && in_array($node->name->name, self::DIRECT_METHODS, true)
                ) {
                    $this->foundUsages[] = [
                        'method' => $node->name->name,
                        'line' => $node->getStartLine(),
                    ];
                }

                return null;
            }
        };

        $traverser = new NodeTraverser;
        $traverser->addVisitor($visitor);
        $traverser->traverse($ast);

        return $visitor->foundUsages;
    }

    private function deriveMailableName(?string $className): string
    {
        if ($className === null) {
            return 'AppMailable';
        }

        $name = str_replace('Controller', '', $className);

        return $name.'Mailable';
    }

    /**
     * @return array{files_created: int, changes: array<string>}
     */
    private function generateMailableStub(string $basePath, string $className, bool $dryRun): array
    {
        $dir = rtrim($basePath, '/').'/app/Mail';
        $filePath = $dir.'/'.$className.'.php';

        if (file_exists($filePath)) {
            return ['files_created' => 0, 'changes' => ["{$className} already exists."]];
        }

        $content = $this->renderMailableStub($className);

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

    private function renderMailableStub(string $className): string
    {
        $stubPath = dirname(__DIR__, 2).'/stubs/ai-mailable.stub';
        if (file_exists($stubPath)) {
            $content = (string) file_get_contents($stubPath);

            return str_replace(
                ['{{ namespace }}', '{{ class }}'],
                ['App\\Mail', $className],
                $content,
            );
        }

        return <<<PHP
        <?php

        declare(strict_types=1);

        namespace App\\Mail;

        use Illuminate\\Bus\\Queueable;
        use Illuminate\\Mail\\Mailable;
        use Illuminate\\Mail\\Mailables\\Content;
        use Illuminate\\Mail\\Mailables\\Envelope;
        use Illuminate\\Queue\\SerializesModels;

        class {$className} extends Mailable
        {
            use Queueable, SerializesModels;

            public function envelope(): Envelope
            {
                return new Envelope(
                    subject: '{$className}',
                );
            }

            public function content(): Content
            {
                return new Content(
                    view: 'emails.placeholder', // TODO: Create the view
                );
            }

            /**
             * @return array<int, \\Illuminate\\Mail\\Mailables\\Attachment>
             */
            public function attachments(): array
            {
                return [];
            }
        }
        PHP;
    }
}
