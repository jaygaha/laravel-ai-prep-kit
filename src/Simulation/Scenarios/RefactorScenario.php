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

class RefactorScenario implements PromptScenario
{
    public function key(): string
    {
        return 'refactor';
    }

    public function label(): string
    {
        return 'Refactoring';
    }

    public function simulate(
        string $basePath,
        SimulationPrompt $prompt,
        array $classInfos,
        array $inspections,
        array $ruleResults,
        array $directories,
    ): SimulationResult {
        $target = $prompt->parameters['class'] ?? 'TargetClass';
        $actions = [];
        $obstacles = [];
        $suggestions = [];

        $hasActions = in_array('app/Actions', $directories, true);
        $hasServices = in_array('app/Services', $directories, true);
        $hasFormRequests = in_array('app/Http/Requests', $directories, true);
        $hasDTOs = in_array('app/Data', $directories, true) || in_array('app/DTOs', $directories, true);

        // Find target inspection
        $targetInspection = $this->findInspection($target, $inspections);

        if ($targetInspection !== null) {
            $bloatedMethods = $targetInspection->bloatedMethods();
            $methodsNeedingFormRequest = $targetInspection->methodsNeedingFormRequest();

            // Predict Action/Service extraction
            if (! empty($bloatedMethods)) {
                foreach ($bloatedMethods as $method) {
                    if ($hasActions) {
                        $actionName = ucfirst($method->methodName).str_replace('Controller', '', $target).'Action';
                        $actions[] = new PredictedAction(
                            type: 'create_file',
                            description: "Extract {$actionName} from {$target}::{$method->methodName}()",
                            filePath: "app/Actions/{$actionName}.php",
                            confidence: 'high',
                        );
                    } elseif ($hasServices) {
                        $serviceName = str_replace('Controller', '', $target).'Service';
                        $actions[] = new PredictedAction(
                            type: 'create_file',
                            description: "Extract {$serviceName} from {$target}",
                            filePath: "app/Services/{$serviceName}.php",
                            confidence: 'high',
                        );
                    } else {
                        $actions[] = new PredictedAction(
                            type: 'create_file',
                            description: "Extract service/action class from {$target}::{$method->methodName}()",
                            confidence: 'low',
                        );

                        $obstacles[] = new PredictedObstacle(
                            severity: 'warning',
                            description: 'No app/Actions or app/Services directory — AI agent may not know the extraction pattern',
                            suggestion: 'Create either app/Actions or app/Services directory to guide the AI agent',
                        );
                    }
                }

                // Controller modification
                $actions[] = new PredictedAction(
                    type: 'modify_file',
                    description: "Simplify {$target} by delegating to extracted classes",
                    filePath: $targetInspection->filePath,
                    confidence: 'high',
                );
            }

            // FormRequest generation
            if (! empty($methodsNeedingFormRequest)) {
                foreach ($methodsNeedingFormRequest as $method) {
                    $requestName = ucfirst($method->methodName).str_replace('Controller', '', $target).'Request';
                    $actions[] = new PredictedAction(
                        type: 'create_file',
                        description: "Create {$requestName} for {$target}::{$method->methodName}()",
                        filePath: $hasFormRequests ? "app/Http/Requests/{$requestName}.php" : null,
                        confidence: $hasFormRequests ? 'high' : 'medium',
                    );
                }
            }

            // DTO generation
            if ($hasDTOs && ! empty($bloatedMethods)) {
                $dtoName = str_replace('Controller', '', $target).'Data';
                $actions[] = new PredictedAction(
                    type: 'create_file',
                    description: "Create {$dtoName} DTO for structured data passing",
                    filePath: "app/Data/{$dtoName}.php",
                    confidence: 'medium',
                );
            }

            // Complexity obstacles
            $maxComplexity = 0;
            foreach ($targetInspection->methods as $method) {
                if ($method->complexityScore > $maxComplexity) {
                    $maxComplexity = $method->complexityScore;
                }
            }

            if ($maxComplexity > 10) {
                $obstacles[] = new PredictedObstacle(
                    severity: 'error',
                    description: "Very high complexity ({$maxComplexity}) — refactoring may introduce bugs",
                    suggestion: 'Add tests before refactoring to ensure behavior is preserved',
                );
            } elseif ($maxComplexity > 5) {
                $obstacles[] = new PredictedObstacle(
                    severity: 'warning',
                    description: "Moderate complexity ({$maxComplexity}) — ensure test coverage before refactoring",
                );
            }
        } else {
            // Target not found as controller — generic refactor
            $targetClass = $this->findClassByName($target, $classInfos);

            if ($targetClass !== null) {
                $actions[] = new PredictedAction(
                    type: 'modify_file',
                    description: "Refactor {$target} for better structure",
                    filePath: $targetClass->filePath,
                    confidence: 'medium',
                );
            } else {
                $obstacles[] = new PredictedObstacle(
                    severity: 'error',
                    description: "Class {$target} not found in the codebase",
                    suggestion: "Verify the class name and ensure it's in the scanned paths",
                );
            }
        }

        // Check for mixed patterns
        if ($hasActions && $hasServices) {
            $obstacles[] = new PredictedObstacle(
                severity: 'info',
                description: 'Project uses both Actions and Services patterns — AI agent may be inconsistent',
                suggestion: 'Specify which pattern to use in the prompt (Action or Service)',
            );
        }

        if (! empty($actions)) {
            $suggestions[] = 'Run existing tests after refactoring to verify behavior is preserved';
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

        foreach ($classInfos as $info) {
            if ($info->className !== null && str_ends_with($info->className, 'Controller')) {
                $prompts[] = new SimulationPrompt(
                    scenarioKey: $this->key(),
                    description: "Refactor {$info->className} for better structure",
                    parameters: ['class' => $info->className],
                );
            }
        }

        return $prompts;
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
