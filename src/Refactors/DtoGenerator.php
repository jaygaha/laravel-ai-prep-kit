<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Refactors;

use JayGaha\AiPrepKit\Data\ControllerInspection;
use JayGaha\AiPrepKit\Data\ControllerMethodInfo;
use JayGaha\AiPrepKit\Data\ValidationRuleInfo;

class DtoGenerator
{
    public function isAvailable(): bool
    {
        return class_exists('Spatie\LaravelData\Data');
    }

    /**
     * Generate DTO classes for methods with validation rules.
     *
     * @param  array<ControllerInspection>  $inspections
     * @return array{files_created: int, changes: array<string>}
     */
    public function generate(string $basePath, array $inspections, bool $dryRun): array
    {
        $filesCreated = 0;
        $changes = [];

        if (! $this->isAvailable()) {
            return [
                'files_created' => 0,
                'changes' => ['Skipped: spatie/laravel-data is not installed.'],
            ];
        }

        $generatedNames = [];

        foreach ($inspections as $inspection) {
            foreach ($inspection->methodsNeedingFormRequest() as $method) {
                if (empty($method->inferredRules)) {
                    continue;
                }

                $className = $this->generateClassName($inspection->className ?? '', $method);

                // Skip duplicates (e.g., store and update might produce same DTO)
                if (in_array($className, $generatedNames, true)) {
                    continue;
                }
                $generatedNames[] = $className;

                $namespace = 'App\\Data';
                $filePath = "$basePath/app/Data/$className.php";

                if (is_file($filePath)) {
                    continue;
                }

                $content = $this->renderStub($namespace, $className, $method);
                $relativePath = str_replace("$basePath/", '', $filePath);

                if ($dryRun) {
                    $changes[] = "Would create: {$relativePath}";
                } else {
                    $dir = dirname($filePath);
                    if (! is_dir($dir)) {
                        mkdir($dir, 0755, true);
                    }
                    file_put_contents($filePath, $content);
                    $changes[] = "Created: {$relativePath}";
                    $filesCreated++;
                }
            }
        }

        return ['files_created' => $filesCreated, 'changes' => $changes];
    }

    public function generateClassName(?string $controllerName, ControllerMethodInfo $method): string
    {
        $controllerName ??= 'App';

        $modelName = str_ends_with($controllerName, 'Controller')
            ? substr($controllerName, 0, -10)
            : $controllerName;

        return $modelName.'Data';
    }

    /**
     * Map a validation rule string to a PHP type.
     */
    public function mapRuleToType(string $rules): string
    {
        $isNullable = str_contains($rules, 'nullable');
        $parts = explode('|', $rules);

        $type = 'mixed';

        foreach ($parts as $part) {
            $ruleName = explode(':', $part)[0];

            $type = match ($ruleName) {
                'string', 'email', 'url', 'uuid', 'ip' => 'string',
                'integer', 'int', 'numeric' => 'int',
                'boolean', 'bool' => 'bool',
                'array' => 'array',
                'float', 'decimal' => 'float',
                'date', 'date_format' => 'string',
                'file', 'image' => 'string',
                default => $type,
            };
        }

        if ($isNullable && $type !== 'mixed') {
            return "?$type";
        }

        return $type;
    }

    protected function renderStub(string $namespace, string $className, ControllerMethodInfo $method): string
    {
        $stubPath = $this->getStubPath();
        $stub = file_get_contents($stubPath);

        if ($stub === false) {
            return $this->renderFallback($namespace, $className, $method);
        }

        $properties = $this->formatProperties($method->inferredRules);

        $stub = str_replace('{{ namespace }}', $namespace, $stub);
        $stub = str_replace('{{ class }}', $className, $stub);
        $stub = str_replace('{{ imports }}', '', $stub);

        return str_replace('{{ properties }}', $properties, $stub);
    }

    protected function getStubPath(): string
    {
        return dirname(__DIR__, 2).'/stubs/dto.stub';
    }

    /**
     * @param  array<ValidationRuleInfo>  $rules
     */
    protected function formatProperties(array $rules): string
    {
        $lines = [];

        foreach ($rules as $rule) {
            $type = $this->mapRuleToType($rule->rules);
            $name = $this->toPropertyName($rule->field);
            $lines[] = "        public readonly {$type} \${$name},";
        }

        return implode("\n", $lines);
    }

    protected function toPropertyName(string $field): string
    {
        // Convert snake_case to camelCase
        return lcfirst(str_replace('_', '', ucwords($field, '_')));
    }

    protected function renderFallback(string $namespace, string $className, ControllerMethodInfo $method): string
    {
        $properties = $this->formatProperties($method->inferredRules);

        return <<<PHP
        <?php

        declare(strict_types=1);

        namespace {$namespace};

        use Spatie\LaravelData\Data;

        class {$className} extends Data
        {
            public function __construct(
        {$properties}
            ) {}
        }
        PHP;
    }
}
