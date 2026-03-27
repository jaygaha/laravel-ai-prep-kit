<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\PredictedAction;
use JayGaha\AiPrepKit\Data\PredictedObstacle;
use JayGaha\AiPrepKit\Data\SimulationReport;
use JayGaha\AiPrepKit\Data\SimulationResult;

test('SimulationReport stores all properties', function () {
    $report = new SimulationReport(
        results: [],
        totalActions: 5,
        totalObstacles: 2,
        readinessEstimate: 85,
    );

    expect($report->results)->toBe([])
        ->and($report->totalActions)->toBe(5)
        ->and($report->totalObstacles)->toBe(2)
        ->and($report->readinessEstimate)->toBe(85);
});

test('SimulationReport fromResults calculates totals', function () {
    $results = [
        new SimulationResult(
            scenarioKey: 'crud',
            label: 'CRUD',
            promptDescription: 'Test',
            predictedActions: [
                new PredictedAction(type: 'create_file', description: 'A'),
                new PredictedAction(type: 'modify_file', description: 'B'),
            ],
            predictedObstacles: [
                new PredictedObstacle(severity: 'warning', description: 'W'),
            ],
        ),
        new SimulationResult(
            scenarioKey: 'test',
            label: 'Test',
            promptDescription: 'Test 2',
            predictedActions: [
                new PredictedAction(type: 'create_file', description: 'C'),
            ],
        ),
    ];

    $report = SimulationReport::fromResults($results);

    expect($report->results)->toHaveCount(2)
        ->and($report->totalActions)->toBe(3)
        ->and($report->totalObstacles)->toBe(1);
});

test('SimulationReport fromResults calculates readiness from obstacles', function () {
    $results = [
        new SimulationResult(
            scenarioKey: 'crud',
            label: 'CRUD',
            promptDescription: 'Test',
            predictedObstacles: [
                new PredictedObstacle(severity: 'error', description: 'E1'),
                new PredictedObstacle(severity: 'error', description: 'E2'),
                new PredictedObstacle(severity: 'warning', description: 'W1'),
            ],
        ),
    ];

    $report = SimulationReport::fromResults($results);

    // 100 - (2 * 15) - (1 * 5) = 65
    expect($report->readinessEstimate)->toBe(65);
});
