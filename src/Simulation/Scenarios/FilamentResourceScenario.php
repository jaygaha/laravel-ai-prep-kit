<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Simulation\Scenarios;

use JayGaha\AiPrepKit\Contracts\PromptScenario;
use JayGaha\AiPrepKit\Data\ClassInfo;
use JayGaha\AiPrepKit\Data\PredictedAction;
use JayGaha\AiPrepKit\Data\PredictedObstacle;
use JayGaha\AiPrepKit\Data\SimulationPrompt;
use JayGaha\AiPrepKit\Data\SimulationResult;

class FilamentResourceScenario implements PromptScenario
{
    public function key(): string
    {
        return 'filament_resource';
    }

    public function label(): string
    {
        return 'Filament Resource';
    }

    public function simulate(
        string $basePath,
        SimulationPrompt $prompt,
        array $classInfos,
        array $inspections,
        array $ruleResults,
        array $directories,
    ): SimulationResult {
        $model = $prompt->parameters['model'] ?? 'Model';
        $actions = [];
        $obstacles = [];
        $suggestions = [];

        $hasFilamentDir = in_array('app/Filament', $directories, true)
            || in_array('app/Filament/Resources', $directories, true);

        // Create resource
        $actions[] = new PredictedAction(
            type: 'create_file',
            description: "Create {$model}Resource Filament resource class",
            filePath: "app/Filament/Resources/{$model}Resource.php",
            confidence: $hasFilamentDir ? 'high' : 'medium',
        );

        // Create pages
        $actions[] = new PredictedAction(
            type: 'create_file',
            description: "Create List{$model}s, Create{$model}, Edit{$model} resource pages",
            filePath: "app/Filament/Resources/{$model}Resource/Pages/",
            confidence: 'high',
        );

        // Check for existing resources as reference
        $existingResources = array_filter(
            $classInfos,
            fn (ClassInfo $c) => $c->namespace !== null
            && str_contains($c->namespace, 'Filament')
            && $c->parentClass !== null
            && str_contains($c->parentClass, 'Resource'),
        );

        if (empty($existingResources)) {
            $obstacles[] = new PredictedObstacle(
                severity: 'warning',
                description: 'No existing Filament resources found — AI agent has no reference pattern',
                suggestion: 'Create one Filament resource manually first to establish the project pattern',
            );
        }

        if (! $hasFilamentDir) {
            $obstacles[] = new PredictedObstacle(
                severity: 'warning',
                description: 'No Filament directory structure detected — may need to install Filament first',
                suggestion: 'Run php artisan filament:install before generating resources',
            );
        }

        $suggestions[] = "Include the {$model} model fields in the prompt so the AI agent can build accurate form/table schemas";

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

        // Find models that don't have a Filament resource yet
        $resourceModels = [];
        foreach ($classInfos as $info) {
            if (
                $info->namespace !== null && str_contains($info->namespace, 'Filament')
                && $info->className !== null && str_ends_with($info->className, 'Resource')
            ) {
                $resourceModels[] = str_replace('Resource', '', $info->className);
            }
        }

        foreach ($classInfos as $info) {
            if (
                $info->parentClass !== null && str_contains($info->parentClass, 'Model')
                && $info->className !== null && ! in_array($info->className, $resourceModels, true)
            ) {
                $prompts[] = new SimulationPrompt(
                    scenarioKey: $this->key(),
                    description: "Create Filament resource for {$info->className}",
                    parameters: ['model' => $info->className],
                );
            }
        }

        return $prompts;
    }
}
