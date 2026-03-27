<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Simulation\Scenarios;

use JayGaha\AiPrepKit\Contracts\PromptScenario;
use JayGaha\AiPrepKit\Data\ClassInfo;
use JayGaha\AiPrepKit\Data\PredictedAction;
use JayGaha\AiPrepKit\Data\PredictedObstacle;
use JayGaha\AiPrepKit\Data\SimulationPrompt;
use JayGaha\AiPrepKit\Data\SimulationResult;

class NotificationScenario implements PromptScenario
{
    public function key(): string
    {
        return 'notification';
    }

    public function label(): string
    {
        return 'Email Notification';
    }

    public function simulate(
        string $basePath,
        SimulationPrompt $prompt,
        array $classInfos,
        array $inspections,
        array $ruleResults,
        array $directories,
    ): SimulationResult {
        $actions = [];
        $obstacles = [];
        $suggestions = [];

        $hasMailDir = in_array('app/Mail', $directories, true);
        $hasEventsDir = in_array('app/Events', $directories, true);
        $hasListenersDir = in_array('app/Listeners', $directories, true);
        $hasNotificationsDir = in_array('app/Notifications', $directories, true);

        // Find existing Mailable classes
        $existingMailables = $this->findMailables($classInfos);

        // Mailable creation
        $actions[] = new PredictedAction(
            type: 'create_file',
            description: 'Create Mailable class for the notification email',
            filePath: $hasMailDir ? 'app/Mail/' : null,
            confidence: $hasMailDir && ! empty($existingMailables) ? 'high' : 'medium',
        );

        // Event + Listener pattern
        if ($hasEventsDir || $hasListenersDir) {
            $actions[] = new PredictedAction(
                type: 'create_file',
                description: 'Create Event class to trigger the notification',
                filePath: $hasEventsDir ? 'app/Events/' : null,
                confidence: 'high',
            );

            $actions[] = new PredictedAction(
                type: 'create_file',
                description: 'Create Listener to handle the event and dispatch the mail',
                filePath: $hasListenersDir ? 'app/Listeners/' : null,
                confidence: 'high',
            );
        } else {
            $actions[] = new PredictedAction(
                type: 'modify_file',
                description: 'Dispatch mail directly from controller (no event/listener pattern detected)',
                confidence: 'medium',
            );

            $suggestions[] = 'Consider using Event/Listener pattern for better decoupling';
        }

        // Check for Notification class usage
        if ($hasNotificationsDir) {
            $actions[] = new PredictedAction(
                type: 'create_file',
                description: 'Create Notification class (project uses Laravel Notifications)',
                filePath: 'app/Notifications/',
                confidence: 'high',
            );
        }

        // Obstacles
        if (! $hasMailDir) {
            $obstacles[] = new PredictedObstacle(
                severity: 'warning',
                description: 'No app/Mail directory exists — AI agent may use Mail::raw() instead of Mailable',
                suggestion: 'Create app/Mail directory with at least one Mailable as a reference',
            );
        }

        // Check for Mail::raw violations
        $mailRuleResult = null;
        foreach ($ruleResults as $ruleResult) {
            if ($ruleResult->key === 'use_mailables_for_mail') {
                $mailRuleResult = $ruleResult;

                break;
            }
        }

        if ($mailRuleResult !== null && ! $mailRuleResult->passed()) {
            $obstacles[] = new PredictedObstacle(
                severity: 'error',
                description: 'Existing codebase uses Mail::raw() — AI agent will likely follow the same anti-pattern',
                suggestion: 'Fix existing Mail::raw() usages before adding new email functionality',
            );
        }

        if (empty($existingMailables) && $hasMailDir) {
            $obstacles[] = new PredictedObstacle(
                severity: 'info',
                description: 'app/Mail directory exists but no Mailable classes found — no reference pattern',
                suggestion: 'Add a sample Mailable so the AI agent can follow the established pattern',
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

        // Find controllers that might need notifications
        foreach ($classInfos as $info) {
            if ($info->className !== null && str_ends_with($info->className, 'Controller')) {
                $modelName = str_replace('Controller', '', $info->className);
                if ($modelName !== '') {
                    $prompts[] = new SimulationPrompt(
                        scenarioKey: $this->key(),
                        description: "Add email notification when {$modelName} is created",
                        parameters: ['model' => $modelName, 'controller' => $info->className],
                    );
                }
            }
        }

        return $prompts;
    }

    /**
     * @param  array<ClassInfo>  $classInfos
     * @return array<ClassInfo>
     */
    protected function findMailables(array $classInfos): array
    {
        return array_values(array_filter(
            $classInfos,
            fn (ClassInfo $info) => $info->parentClass !== null
            && str_contains($info->parentClass, 'Mailable'),
        ));
    }
}
