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
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Identifier;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;
use PhpParser\ParserFactory;

class UseGatesForAuthRule implements Rule
{
    public function key(): string
    {
        return 'use_gates_for_auth';
    }

    public function label(): string
    {
        return 'Use Gates/Policies for Auth';
    }

    /**
     * @param  array<ClassInfo>  $classInfos
     */
    public function evaluate(string $basePath, array $classInfos): RuleResult
    {
        $violations = [];

        // Detect inline auth checks in controllers
        $controllers = array_filter(
            $classInfos,
            fn (ClassInfo $c) => str_contains($c->filePath, 'Controllers/')
            || str_contains($c->filePath, 'Controllers\\'),
        );

        foreach ($controllers as $controller) {
            $inlineAuthLines = $this->findInlineAuthChecks($controller->filePath);

            foreach ($inlineAuthLines as $line) {
                $violations[] = new RuleViolation(
                    ruleKey: $this->key(),
                    filePath: $controller->filePath,
                    className: $controller->className,
                    line: $line,
                    message: "Inline auth check found in {$controller->className}.",
                    severity: 'warning',
                    suggestion: 'Use a Policy or Gate instead of inline role/permission checks.',
                );
            }
        }

        // Detect models without corresponding Policies
        $models = array_filter(
            $classInfos,
            fn (ClassInfo $c) => $c->parentClass === 'Model'
            || (str_contains($c->filePath, 'Models/') && $c->className !== null),
        );

        $policies = array_filter(
            $classInfos,
            fn (ClassInfo $c) => str_contains($c->filePath, 'Policies/')
            || str_ends_with($c->className ?? '', 'Policy'),
        );

        $policyModelNames = array_map(
            fn (ClassInfo $c) => str_replace('Policy', '', $c->className ?? ''),
            $policies,
        );

        foreach ($models as $model) {
            if ($model->className === null) {
                continue;
            }

            if (! in_array($model->className, $policyModelNames, true)) {
                $violations[] = new RuleViolation(
                    ruleKey: $this->key(),
                    filePath: $model->filePath,
                    className: $model->className,
                    line: null,
                    message: "Model {$model->className} has no corresponding Policy class.",
                    severity: 'info',
                    suggestion: "Create a {$model->className}Policy class for model-based authorization.",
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
            if (! $violation->autoFixable || $violation->className === null) {
                continue;
            }

            $policyName = $violation->className.'Policy';
            if (in_array($policyName, $generated, true)) {
                continue;
            }

            $result = $this->generatePolicyStub($basePath, $policyName, $violation->className, $dryRun);
            $filesCreated += $result['files_created'];
            $changes = [...$changes, ...$result['changes']];
            $generated[] = $policyName;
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
     * @return array<int>
     */
    private function findInlineAuthChecks(string $filePath): array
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

            private const AUTH_PROPERTIES = ['role', 'is_admin', 'isAdmin', 'permission', 'permissions'];

            public function enterNode(Node $node): ?int
            {
                // Detect $request->user()->role, $request->user()->is_admin, etc.
                if (
                    $node instanceof PropertyFetch
                    && $node->name instanceof Identifier
                    && in_array($node->name->name, self::AUTH_PROPERTIES, true)
                    && $node->var instanceof MethodCall
                    && $node->var->name instanceof Identifier
                    && $node->var->name->name === 'user'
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
    private function generatePolicyStub(string $basePath, string $policyName, string $modelName, bool $dryRun): array
    {
        $dir = rtrim($basePath, '/').'/app/Policies';
        $filePath = $dir.'/'.$policyName.'.php';

        if (file_exists($filePath)) {
            return ['files_created' => 0, 'changes' => ["{$policyName} already exists."]];
        }

        $content = $this->renderPolicyStub($policyName, $modelName);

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

    private function renderPolicyStub(string $policyName, string $modelName): string
    {
        $stubPath = dirname(__DIR__, 2).'/stubs/ai-policy.stub';
        if (file_exists($stubPath)) {
            $content = (string) file_get_contents($stubPath);

            return str_replace(
                ['{{ namespace }}', '{{ class }}', '{{ model }}'],
                ['App\\Policies', $policyName, $modelName],
                $content,
            );
        }

        $modelVar = lcfirst($modelName);

        return <<<PHP
        <?php

        declare(strict_types=1);

        namespace App\\Policies;

        use App\\Models\\{$modelName};
        use App\\Models\\User;

        class {$policyName}
        {
            public function viewAny(User \$user): bool
            {
                // TODO: Implement authorization logic
                return true;
            }

            public function view(User \$user, {$modelName} \${$modelVar}): bool
            {
                // TODO: Implement authorization logic
                return true;
            }

            public function create(User \$user): bool
            {
                // TODO: Implement authorization logic
                return true;
            }

            public function update(User \$user, {$modelName} \${$modelVar}): bool
            {
                // TODO: Implement authorization logic
                return true;
            }

            public function delete(User \$user, {$modelName} \${$modelVar}): bool
            {
                // TODO: Implement authorization logic
                return false;
            }

            public function restore(User \$user, {$modelName} \${$modelVar}): bool
            {
                // TODO: Implement authorization logic
                return false;
            }

            public function forceDelete(User \$user, {$modelName} \${$modelVar}): bool
            {
                // TODO: Implement authorization logic
                return false;
            }
        }
        PHP;
    }
}
