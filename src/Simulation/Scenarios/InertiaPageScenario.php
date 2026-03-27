<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Simulation\Scenarios;

use JayGaha\AiPrepKit\Contracts\PromptScenario;
use JayGaha\AiPrepKit\Data\ClassInfo;
use JayGaha\AiPrepKit\Data\PredictedAction;
use JayGaha\AiPrepKit\Data\PredictedObstacle;
use JayGaha\AiPrepKit\Data\SimulationPrompt;
use JayGaha\AiPrepKit\Data\SimulationResult;

class InertiaPageScenario implements PromptScenario
{
    public function key(): string
    {
        return 'inertia_page';
    }

    public function label(): string
    {
        return 'Inertia Page Component';
    }

    public function simulate(
        string $basePath,
        SimulationPrompt $prompt,
        array $classInfos,
        array $inspections,
        array $ruleResults,
        array $directories,
    ): SimulationResult {
        $page = $prompt->parameters['page'] ?? 'Page';
        $actions = [];
        $obstacles = [];
        $suggestions = [];

        // Check for existing Inertia usage
        $inertiaControllers = array_filter(
            $classInfos,
            fn (ClassInfo $c) => in_array('Inertia', $c->facadeCalls, true),
        );

        // Controller update
        $actions[] = new PredictedAction(
            type: 'modify_file',
            description: "Add Inertia::render('{$page}') response to controller",
            confidence: ! empty($inertiaControllers) ? 'high' : 'medium',
        );

        // Page component
        $actions[] = new PredictedAction(
            type: 'create_file',
            description: "Create {$page} page component",
            filePath: "resources/js/Pages/{$page}.vue",
            confidence: 'high',
        );

        // Route
        $actions[] = new PredictedAction(
            type: 'modify_file',
            description: "Add route for {$page} page",
            filePath: 'routes/web.php',
            confidence: 'high',
        );

        if (empty($inertiaControllers)) {
            $obstacles[] = new PredictedObstacle(
                severity: 'warning',
                description: 'No existing Inertia controllers found — AI agent may not use Inertia::render()',
                suggestion: 'Install Inertia.js and create a reference controller first',
            );
        }

        // Check for page component directory
        $pagesPath = rtrim($basePath, '/').'/resources/js/Pages';
        if (! is_dir($pagesPath)) {
            $obstacles[] = new PredictedObstacle(
                severity: 'info',
                description: 'No resources/js/Pages directory — AI agent may use wrong path for page components',
                suggestion: 'Create the Pages directory structure to guide the AI agent',
            );
        }

        $suggestions[] = 'Specify the props interface/type the page component should receive';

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

        // Find Inertia controllers and suggest new pages
        foreach ($classInfos as $info) {
            if (
                $info->className !== null
                && str_ends_with($info->className, 'Controller')
                && in_array('Inertia', $info->facadeCalls, true)
            ) {
                $pageName = str_replace('Controller', '', $info->className);
                if ($pageName !== '') {
                    $prompts[] = new SimulationPrompt(
                        scenarioKey: $this->key(),
                        description: "Create Inertia page for {$pageName}",
                        parameters: ['page' => $pageName],
                    );
                }
            }
        }

        return $prompts;
    }
}
