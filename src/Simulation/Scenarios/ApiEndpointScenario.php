<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Simulation\Scenarios;

use JayGaha\AiPrepKit\Contracts\PromptScenario;
use JayGaha\AiPrepKit\Data\ClassInfo;
use JayGaha\AiPrepKit\Data\PredictedAction;
use JayGaha\AiPrepKit\Data\PredictedObstacle;
use JayGaha\AiPrepKit\Data\SimulationPrompt;
use JayGaha\AiPrepKit\Data\SimulationResult;

class ApiEndpointScenario implements PromptScenario
{
    public function key(): string
    {
        return 'api_endpoint';
    }

    public function label(): string
    {
        return 'API Endpoint';
    }

    public function simulate(
        string $basePath,
        SimulationPrompt $prompt,
        array $classInfos,
        array $inspections,
        array $ruleResults,
        array $directories,
    ): SimulationResult {
        $target = $prompt->parameters['resource'] ?? 'Resource';
        $actions = [];
        $obstacles = [];
        $suggestions = [];

        $hasResources = in_array('app/Http/Resources', $directories, true);
        $hasFormRequests = in_array('app/Http/Requests', $directories, true);
        $hasControllers = in_array('app/Http/Controllers', $directories, true);

        // Find existing API Resources
        $existingResources = $this->findResources($classInfos);

        // Controller
        $controllerName = $target.'Controller';
        $existingController = $this->findClassByName($controllerName, $classInfos);

        if ($existingController !== null) {
            $actions[] = new PredictedAction(
                type: 'add_method',
                description: "Add API endpoint method to {$controllerName}",
                filePath: $existingController->filePath,
                confidence: 'high',
            );
        } else {
            $actions[] = new PredictedAction(
                type: 'create_file',
                description: "Create {$controllerName} with API endpoint",
                filePath: $hasControllers ? "app/Http/Controllers/Api/{$controllerName}.php" : null,
                confidence: 'high',
            );
        }

        // FormRequest
        $actions[] = new PredictedAction(
            type: 'create_file',
            description: "Create {$target}Request for validation",
            filePath: $hasFormRequests ? "app/Http/Requests/{$target}Request.php" : null,
            confidence: $hasFormRequests ? 'high' : 'medium',
        );

        // API Resource
        if ($hasResources || ! empty($existingResources)) {
            $actions[] = new PredictedAction(
                type: 'create_file',
                description: "Create {$target}Resource for response transformation",
                filePath: "app/Http/Resources/{$target}Resource.php",
                confidence: 'high',
            );
        } else {
            $actions[] = new PredictedAction(
                type: 'create_file',
                description: 'Create API Resource class for consistent response format',
                confidence: 'low',
            );

            $obstacles[] = new PredictedObstacle(
                severity: 'warning',
                description: 'No app/Http/Resources directory — AI agent may return raw model data via ->toArray()',
                suggestion: 'Create app/Http/Resources directory with a sample Resource for consistent API responses',
            );
        }

        // Route
        $actions[] = new PredictedAction(
            type: 'add_route',
            description: 'Add API route to routes/api.php',
            filePath: 'routes/api.php',
            confidence: 'medium',
        );

        // Check for inconsistent response formats
        $hasJsonResponses = false;
        $hasResourceResponses = false;
        foreach ($inspections as $inspection) {
            foreach ($inspection->methods as $method) {
                if ($method->eloquentCallCount > 0) {
                    $hasJsonResponses = true;
                }
            }
        }
        if (! empty($existingResources)) {
            $hasResourceResponses = true;
        }

        if ($hasJsonResponses && ! $hasResourceResponses) {
            $obstacles[] = new PredictedObstacle(
                severity: 'warning',
                description: 'Controllers return raw data without API Resources — inconsistent response format risk',
                suggestion: 'Adopt API Resources across all endpoints for consistent responses',
            );
        }

        // Check for API versioning
        $hasApiVersioning = false;
        foreach ($classInfos as $info) {
            if ($info->namespace !== null && preg_match('/Api\\\\V\d+/', $info->namespace)) {
                $hasApiVersioning = true;

                break;
            }
        }

        if ($hasApiVersioning) {
            $suggestions[] = 'Project uses API versioning — specify which version the endpoint belongs to';
        }

        if (! $hasFormRequests) {
            $obstacles[] = new PredictedObstacle(
                severity: 'warning',
                description: 'No FormRequest classes found — AI agent may use inline validation',
                suggestion: 'Create FormRequest classes for type-safe request validation',
            );
        }

        return new SimulationResult(
            scenarioKey: $this->key(),
            label: $this->label(),
            promptDescription: $prompt->description,
            predictedActions: $actions,
            predictedObstacles: $obstacles,
            suggestions: $suggestions,
        );
    }

    public function builtInPrompts(array $classInfos): array
    {
        $prompts = [];

        // Find models that could have API endpoints
        foreach ($classInfos as $info) {
            if (
                $info->className !== null
                && $info->namespace !== null
                && str_contains($info->namespace, 'Models')
            ) {
                $prompts[] = new SimulationPrompt(
                    scenarioKey: $this->key(),
                    description: "Add API endpoint for {$info->className}",
                    parameters: ['resource' => $info->className],
                );
            }
        }

        return $prompts;
    }

    /**
     * @param  array<ClassInfo>  $classInfos
     * @return array<ClassInfo>
     */
    protected function findResources(array $classInfos): array
    {
        return array_values(array_filter(
            $classInfos,
            fn (ClassInfo $info) => $info->namespace !== null
            && str_contains($info->namespace, 'Resources'),
        ));
    }

    /**
     * @param  array<ClassInfo>  $classInfos
     */
    protected function findClassByName(string $name, array $classInfos): ?ClassInfo
    {
        foreach ($classInfos as $info) {
            if ($info->className === $name) {
                return $info;
            }
        }

        return null;
    }
}
