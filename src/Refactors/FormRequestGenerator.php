<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Refactors;

use JayGaha\AiPrepKit\Data\ControllerInspection;
use JayGaha\AiPrepKit\Data\ControllerMethodInfo;
use JayGaha\AiPrepKit\Data\ValidationRuleInfo;

class FormRequestGenerator
{
    /**
     * Generate FormRequest classes for methods that need them.
     *
     * @param  array<ControllerInspection>  $inspections
     * @return array{files_created: int, changes: array<string>}
     */
    public function generate(string $basePath, array $inspections, bool $dryRun): array
    {
        $filesCreated = 0;
        $changes = [];

        foreach ($inspections as $inspection) {
            foreach ($inspection->methodsNeedingFormRequest() as $method) {
                $className = $this->generateClassName($inspection->className ?? '', $method);
                $requestNamespace = $this->mapNamespace($inspection->namespace);
                $filePath = $this->mapFilePath($basePath, $requestNamespace, $className);

                if (is_file($filePath)) {
                    continue;
                }

                $content = $this->renderStub($requestNamespace, $className, $method);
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

        // Strip "Controller" suffix to get the model name
        $modelName = str_ends_with($controllerName, 'Controller')
            ? substr($controllerName, 0, -10)
            : $controllerName;

        if ($method->isInvokable) {
            return $modelName.'Request';
        }

        $methodPrefix = ucfirst($method->methodName);

        return $methodPrefix.$modelName.'Request';
    }

    public function mapNamespace(?string $controllerNamespace): string
    {
        if ($controllerNamespace === null) {
            return 'App\\Http\\Requests';
        }

        // Replace Controllers namespace with Requests namespace
        // App\Http\Controllers\Api\V1 -> App\Http\Requests\Api\V1
        if (str_contains($controllerNamespace, 'Http\\Controllers')) {
            return str_replace('Http\\Controllers', 'Http\\Requests', $controllerNamespace);
        }

        return 'App\\Http\\Requests';
    }

    public function mapFilePath(string $basePath, string $namespace, string $className): string
    {
        // Convert namespace to path: App\Http\Requests\Api\V1 -> app/Http/Requests/Api/V1
        $relativePath = str_replace('\\', '/', $namespace);

        // Replace App with app
        if (str_starts_with($relativePath, 'App/')) {
            $relativePath = 'app/'.substr($relativePath, 4);
        }

        return $basePath.'/'.$relativePath.'/'.$className.'.php';
    }

    protected function renderStub(string $namespace, string $className, ControllerMethodInfo $method): string
    {
        $stubPath = $this->getStubPath();
        $stub = file_get_contents($stubPath);

        if ($stub === false) {
            return $this->renderFallback($namespace, $className, $method);
        }

        $rulesContent = $this->formatRules($method->inferredRules);

        $stub = str_replace('{{ namespace }}', $namespace, $stub);
        $stub = str_replace('{{ class }}', $className, $stub);

        return str_replace('{{ rules }}', $rulesContent, $stub);
    }

    protected function getStubPath(): string
    {
        return dirname(__DIR__, 2).'/stubs/form-request.stub';
    }

    /**
     * @param  array<ValidationRuleInfo>  $rules
     */
    protected function formatRules(array $rules): string
    {
        if (empty($rules)) {
            return '            // TODO: Add validation rules';
        }

        $lines = [];
        foreach ($rules as $rule) {
            $field = addslashes($rule->field);
            $ruleStr = addslashes($rule->rules);
            $lines[] = "            '{$field}' => '{$ruleStr}',";
        }

        return implode("\n", $lines);
    }

    protected function renderFallback(string $namespace, string $className, ControllerMethodInfo $method): string
    {
        $rulesContent = $this->formatRules($method->inferredRules);

        return <<<PHP
        <?php

        declare(strict_types=1);

        namespace {$namespace};

        use Illuminate\Foundation\Http\FormRequest;

        class {$className} extends FormRequest
        {
            public function authorize(): bool
            {
                return true; // TODO: Implement authorization logic
            }

            /**
             * @return array<string, mixed>
             */
            public function rules(): array
            {
                return [
        {$rulesContent}
                ];
            }
        }
        PHP;
    }
}
