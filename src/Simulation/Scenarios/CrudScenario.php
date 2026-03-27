<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Simulation\Scenarios;

use JayGaha\AiPrepKit\Contracts\PromptScenario;
use JayGaha\AiPrepKit\Data\ClassInfo;
use JayGaha\AiPrepKit\Data\ControllerInspection;
use JayGaha\AiPrepKit\Data\PredictedAction;
use JayGaha\AiPrepKit\Data\PredictedObstacle;
use JayGaha\AiPrepKit\Data\SimulationPrompt;
use JayGaha\AiPrepKit\Data\SimulationResult;

class CrudScenario implements PromptScenario
{
    public function key(): string
    {
        return 'crud';
    }

    public function label(): string
    {
        return 'CRUD Operations';
    }

    public function simulate(
        string $basePath,
        SimulationPrompt $prompt,
        array $classInfos,
        array $inspections,
        array $ruleResults,
        array $directories,
    ): SimulationResult {
        $target = $prompt->parameters['controller'] ?? 'Controller';
        $actions = [];
        $obstacles = [];
        $suggestions = [];

        $hasModels = in_array('app/Models', $directories, true);
        $hasFormRequests = in_array('app/Http/Requests', $directories, true);
        $hasControllers = in_array('app/Http/Controllers', $directories, true);

        // Find existing controller
        $existingController = $this->findController($target, $classInfos);
        $existingInspection = $this->findInspection($target, $inspections);

        if ($existingController !== null) {
            $actions[] = new PredictedAction(
                type: 'modify_file',
                description: "Modify existing {$target} to add CRUD methods",
                filePath: $existingController->filePath,
                confidence: 'high',
            );
        } else {
            $actions[] = new PredictedAction(
                type: 'create_file',
                description: "Create {$target} with CRUD methods (index, store, show, update, destroy)",
                filePath: $hasControllers ? "app/Http/Controllers/{$target}.php" : null,
                confidence: 'high',
            );
        }

        // Model
        $modelName = $this->inferModelName($target);
        $existingModel = $this->findClassByName($modelName, $classInfos);

        if ($existingModel === null) {
            $actions[] = new PredictedAction(
                type: 'create_file',
                description: "Create {$modelName} Eloquent model",
                filePath: $hasModels ? "app/Models/{$modelName}.php" : null,
                confidence: 'high',
            );

            $actions[] = new PredictedAction(
                type: 'create_file',
                description: "Create migration for {$modelName} table",
                filePath: null,
                confidence: 'high',
            );
        }

        // FormRequest
        if ($hasFormRequests) {
            $actions[] = new PredictedAction(
                type: 'create_file',
                description: "Create Store{$modelName}Request and Update{$modelName}Request form requests",
                filePath: "app/Http/Requests/Store{$modelName}Request.php",
                confidence: 'high',
            );
        } else {
            $actions[] = new PredictedAction(
                type: 'create_file',
                description: 'Create form request validation classes',
                confidence: 'medium',
            );

            $obstacles[] = new PredictedObstacle(
                severity: 'warning',
                description: 'No app/Http/Requests directory exists — AI agent may use inline $request->validate() instead',
                suggestion: 'Create app/Http/Requests directory or use existing FormRequest patterns',
            );
        }

        // Routes
        $actions[] = new PredictedAction(
            type: 'add_route',
            description: "Add resource route for {$target}",
            filePath: 'routes/web.php',
            confidence: 'medium',
        );

        // Check for bloated controller
        if ($existingInspection !== null) {
            $bloatedMethods = $existingInspection->bloatedMethods();
            if (! empty($bloatedMethods)) {
                $obstacles[] = new PredictedObstacle(
                    severity: 'warning',
                    description: "Existing {$target} has bloated methods — agent may add more complexity",
                    suggestion: 'Refactor controller before adding CRUD to avoid compounding complexity',
                );
            }

            // Check for raw Request usage
            foreach ($existingInspection->methods as $method) {
                if ($method->usesRawRequest) {
                    $obstacles[] = new PredictedObstacle(
                        severity: 'warning',
                        description: "Method {$method->methodName}() uses raw Request instead of FormRequest",
                        suggestion: 'Existing raw Request usage may lead AI agent to follow the same anti-pattern',
                    );

                    break;
                }
            }
        }

        // Check for pattern violations
        foreach ($ruleResults as $ruleResult) {
            if (! $ruleResult->passed()) {
                $obstacles[] = new PredictedObstacle(
                    severity: 'info',
                    description: "Rule '{$ruleResult->label}' has existing violations — new code may replicate issues",
                    suggestion: 'Fix existing violations before asking AI agent to add new features',
                );
            }
        }

        // Missing tests directory
        if (! in_array('app/Models', $directories, true) && $existingModel === null) {
            $suggestions[] = 'Consider creating the Model first so the AI agent has a reference point';
        }

        $suggestions[] = "Provide the {$modelName} model schema/fields in the prompt for better results";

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

        // Find controllers that look like they could use CRUD
        foreach ($classInfos as $info) {
            if ($info->className !== null && str_ends_with($info->className, 'Controller')) {
                $prompts[] = new SimulationPrompt(
                    scenarioKey: $this->key(),
                    description: "Add CRUD operations to {$info->className}",
                    parameters: ['controller' => $info->className],
                );
            }
        }

        return $prompts;
    }

    /**
     * @param  array<ClassInfo>  $classInfos
     */
    protected function findController(string $name, array $classInfos): ?ClassInfo
    {
        foreach ($classInfos as $info) {
            if ($info->className === $name) {
                return $info;
            }
        }

        return null;
    }

    /**
     * @param  array<ControllerInspection>  $inspections
     */
    protected function findInspection(string $name, array $inspections): ?ControllerInspection
    {
        foreach ($inspections as $inspection) {
            if ($inspection->className === $name) {
                return $inspection;
            }
        }

        return null;
    }

    protected function inferModelName(string $controllerName): string
    {
        return str_replace('Controller', '', $controllerName) ?: 'Model';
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
