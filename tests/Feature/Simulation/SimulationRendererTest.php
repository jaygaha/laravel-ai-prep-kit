<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\PredictedAction;
use JayGaha\AiPrepKit\Data\PredictedObstacle;
use JayGaha\AiPrepKit\Data\SimulationReport;
use JayGaha\AiPrepKit\Data\SimulationResult;
use JayGaha\AiPrepKit\Simulation\SimulationRenderer;

test('SimulationRenderer renders markdown report', function () {
    $renderer = new SimulationRenderer;
    $report = SimulationReport::fromResults([
        new SimulationResult(
            scenarioKey: 'crud',
            label: 'CRUD Operations',
            promptDescription: 'Add CRUD to OrderController',
            predictedActions: [
                new PredictedAction(type: 'create_file', description: 'Create controller', confidence: 'high'),
            ],
            predictedObstacles: [
                new PredictedObstacle(severity: 'warning', description: 'No FormRequests', suggestion: 'Create FormRequest dir'),
            ],
            suggestions: ['Add model schema to prompt'],
        ),
    ]);

    $markdown = $renderer->render($report);

    expect($markdown)->toContain('# AI Agent Simulation Report')
        ->and($markdown)->toContain('## Summary')
        ->and($markdown)->toContain('CRUD Operations')
        ->and($markdown)->toContain('Create controller')
        ->and($markdown)->toContain('No FormRequests')
        ->and($markdown)->toContain('Add model schema to prompt');
});

test('SimulationRenderer includes recommendations for error obstacles', function () {
    $renderer = new SimulationRenderer;
    $report = SimulationReport::fromResults([
        new SimulationResult(
            scenarioKey: 'notification',
            label: 'Email Notification',
            promptDescription: 'Add notification',
            predictedObstacles: [
                new PredictedObstacle(
                    severity: 'error',
                    description: 'Mail::raw() usage detected',
                    suggestion: 'Fix existing Mail::raw() usages',
                ),
            ],
        ),
    ]);

    $markdown = $renderer->render($report);

    expect($markdown)->toContain('## Top Recommendations')
        ->and($markdown)->toContain('Mail::raw() usage detected');
});
