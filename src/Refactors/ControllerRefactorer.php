<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Refactors;

use JayGaha\AiPrepKit\Data\ControllerInspection;
use JayGaha\AiPrepKit\Data\ControllerMethodInfo;
use JayGaha\AiPrepKit\Data\RefactorSuggestion;

class ControllerRefactorer
{
    /**
     * Generate Action/Service classes for bloated controller methods.
     *
     * @param  array<ControllerInspection>  $inspections
     * @return array{files_created: int, changes: array<string>, suggestions: array<RefactorSuggestion>}
     */
    public function generate(
        string $basePath,
        array $inspections,
        bool $dryRun,
        int $lineThreshold = 20,
        int $complexityThreshold = 5,
    ): array {
        $filesCreated = 0;
        $changes = [];
        $suggestions = [];

        foreach ($inspections as $inspection) {
            $bloatedMethods = $inspection->bloatedMethods($lineThreshold, $complexityThreshold);

            if (empty($bloatedMethods)) {
                continue;
            }

            $controllerName = $inspection->className ?? 'Unknown';
            $modelName = str_ends_with($controllerName, 'Controller')
                ? substr($controllerName, 0, -10)
                : $controllerName;

            // Decide Action vs Service: 1 bloated method -> Action, 2+ -> Service
            $useService = count($bloatedMethods) >= 2;

            if ($useService) {
                $result = $this->generateService($basePath, $inspection, $modelName, $bloatedMethods, $dryRun);
                $filesCreated += $result['files_created'];
                $changes = [...$changes, ...$result['changes']];
                $suggestions = [...$suggestions, ...$result['suggestions']];
            } else {
                foreach ($bloatedMethods as $method) {
                    $result = $this->generateAction($basePath, $inspection, $modelName, $method, $dryRun);
                    $filesCreated += $result['files_created'];
                    $changes = [...$changes, ...$result['changes']];
                    $suggestions = [...$suggestions, ...$result['suggestions']];
                }
            }
        }

        return ['files_created' => $filesCreated, 'changes' => $changes, 'suggestions' => $suggestions];
    }

    /**
     * @return array{files_created: int, changes: array<string>, suggestions: array<RefactorSuggestion>}
     */
    protected function generateAction(
        string $basePath,
        ControllerInspection $inspection,
        string $modelName,
        ControllerMethodInfo $method,
        bool $dryRun,
    ): array {
        $methodPrefix = ucfirst($method->methodName);
        $className = $method->isInvokable ? "{$modelName}Action" : "{$methodPrefix}{$modelName}Action";
        $namespace = 'App\\Actions';
        $filePath = "$basePath/app/Actions/$className.php";

        $suggestions = [
            new RefactorSuggestion(
                controllerClass: $inspection->className ?? 'Unknown',
                methodName: $method->methodName,
                suggestedClassName: "$namespace\\$className",
                type: 'action',
                reason: "Method has {$method->lineCount} lines and complexity score of {$method->complexityScore}.",
            ),
        ];

        if (is_file($filePath)) {
            return ['files_created' => 0, 'changes' => [], 'suggestions' => $suggestions];
        }

        $content = $this->renderActionStub($namespace, $className, $inspection, $method);
        $relativePath = str_replace("$basePath/", '', $filePath);

        if ($dryRun) {
            return ['files_created' => 0, 'changes' => ["Would create: {$relativePath}"], 'suggestions' => $suggestions];
        }

        $dir = dirname($filePath);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        file_put_contents($filePath, $content);

        return ['files_created' => 1, 'changes' => ["Created: {$relativePath}"], 'suggestions' => $suggestions];
    }

    /**
     * @param  array<ControllerMethodInfo>  $methods
     * @return array{files_created: int, changes: array<string>, suggestions: array<RefactorSuggestion>}
     */
    protected function generateService(
        string $basePath,
        ControllerInspection $inspection,
        string $modelName,
        array $methods,
        bool $dryRun,
    ): array {
        $className = $modelName.'Service';
        $namespace = 'App\\Services';
        $filePath = $basePath.'/app/Services/'.$className.'.php';

        $suggestions = [];
        foreach ($methods as $method) {
            $suggestions[] = new RefactorSuggestion(
                controllerClass: $inspection->className ?? 'Unknown',
                methodName: $method->methodName,
                suggestedClassName: "$namespace\\$className",
                type: 'service',
                reason: "Method has {$method->lineCount} lines and complexity score of {$method->complexityScore}.",
            );
        }

        if (is_file($filePath)) {
            return ['files_created' => 0, 'changes' => [], 'suggestions' => $suggestions];
        }

        $content = $this->renderServiceStub($namespace, $className, $inspection, $methods);
        $relativePath = str_replace("$basePath/", '', $filePath);

        if ($dryRun) {
            return ['files_created' => 0, 'changes' => ["Would create: {$relativePath}"], 'suggestions' => $suggestions];
        }

        $dir = dirname($filePath);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        file_put_contents($filePath, $content);

        return [
            'files_created' => 1,
            'changes' => [
                "Created: {$relativePath}",
            ],
            'suggestions' => $suggestions,
        ];
    }

    protected function renderActionStub(string $namespace, string $className, ControllerInspection $inspection, ControllerMethodInfo $method): string
    {
        $stubPath = dirname(__DIR__, 2).'/stubs/action.stub';
        $stub = file_get_contents($stubPath);

        $source = ($inspection->className ?? 'Controller').'::'.$method->methodName.'()';

        if ($stub === false) {
            return $this->renderActionFallback($namespace, $className, $source);
        }

        $stub = str_replace('{{ namespace }}', $namespace, $stub);
        $stub = str_replace('{{ class }}', $className, $stub);
        $stub = str_replace('{{ imports }}', '', $stub);
        $stub = str_replace('{{ parameters }}', '', $stub);
        $stub = str_replace('{{ return }}', '', $stub);
        $stub = str_replace('{{ source }}', $source, $stub);

        return $stub;
    }

    /**
     * @param  array<ControllerMethodInfo>  $methods
     */
    protected function renderServiceStub(string $namespace, string $className, ControllerInspection $inspection, array $methods): string
    {
        $stubPath = dirname(__DIR__, 2).'/stubs/service.stub';
        $stub = file_get_contents($stubPath);

        if ($stub === false) {
            return $this->renderServiceFallback($namespace, $className, $methods);
        }

        $methodsContent = $this->formatServiceMethods($methods, $inspection->className ?? 'Controller');

        $stub = str_replace('{{ namespace }}', $namespace, $stub);
        $stub = str_replace('{{ class }}', $className, $stub);
        $stub = str_replace('{{ imports }}', '', $stub);

        return str_replace('{{ methods }}', $methodsContent, $stub);
    }

    /**
     * @param  array<ControllerMethodInfo>  $methods
     */
    protected function formatServiceMethods(array $methods, string $controllerName): string
    {
        $lines = [];

        foreach ($methods as $method) {
            $name = $method->methodName === '__invoke' ? 'handle' : $method->methodName;
            $source = "$controllerName::{$method->methodName}()";
            $lines[] = <<<PHP
                /**
                     * @return mixed
                     */
                    public function {$name}()
                    {
                        // TODO: Implement logic extracted from {$source}
                    }
                PHP;
        }

        return '    '.implode("\n\n    ", $lines);
    }

    protected function renderActionFallback(string $namespace, string $className, string $source): string
    {
        return <<<PHP
        <?php

        declare(strict_types=1);

        namespace {$namespace};

        class {$className}
        {
            /**
             * Execute the action.
             *
             * @return mixed
             */
            public function execute()
            {
                // TODO: Implement action logic extracted from {$source}
            }
        }
        PHP;
    }

    /**
     * @param  array<ControllerMethodInfo>  $methods
     */
    protected function renderServiceFallback(string $namespace, string $className, array $methods): string
    {
        $methodsContent = '';
        foreach ($methods as $method) {
            $name = $method->methodName === '__invoke' ? 'handle' : $method->methodName;
            $methodsContent .= <<<PHP

                /**
                 * @return mixed
                 */
                public function {$name}()
                {
                    // TODO: Implement logic
                }

            PHP;
        }

        return <<<PHP
        <?php

        declare(strict_types=1);

        namespace {$namespace};

        class {$className}
        {
        {$methodsContent}
        }
        PHP;
    }
}
