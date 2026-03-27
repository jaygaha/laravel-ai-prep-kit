<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\PredictedAction;
use JayGaha\AiPrepKit\Data\PredictedObstacle;
use JayGaha\AiPrepKit\Data\SimulationResult;

test('SimulationResult stores all properties', function () {
    $result = new SimulationResult(
        scenarioKey: 'crud',
        label: 'CRUD Operations',
        promptDescription: 'Add CRUD to OrderController',
        predictedActions: [new PredictedAction(type: 'create_file', description: 'Create controller')],
        predictedObstacles: [new PredictedObstacle(severity: 'warning', description: 'No tests')],
        suggestions: ['Add tests first'],
    );

    expect($result->scenarioKey)->toBe('crud')
        ->and($result->label)->toBe('CRUD Operations')
        ->and($result->promptDescription)->toBe('Add CRUD to OrderController')
        ->and($result->predictedActions)->toHaveCount(1)
        ->and($result->predictedObstacles)->toHaveCount(1)
        ->and($result->suggestions)->toHaveCount(1);
});

test('SimulationResult defaults to empty arrays', function () {
    $result = new SimulationResult(
        scenarioKey: 'test',
        label: 'Test',
        promptDescription: 'Test prompt',
    );

    expect($result->predictedActions)->toBe([])
        ->and($result->predictedObstacles)->toBe([])
        ->and($result->suggestions)->toBe([]);
});
