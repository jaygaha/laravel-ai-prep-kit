<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\PredictedObstacle;

test('PredictedObstacle stores severity and description', function () {
    $obstacle = new PredictedObstacle(
        severity: 'error',
        description: 'Class not found',
    );

    expect($obstacle->severity)->toBe('error')
        ->and($obstacle->description)->toBe('Class not found')
        ->and($obstacle->suggestion)->toBeNull();
});

test('PredictedObstacle stores all severity levels with suggestion', function () {
    $error = new PredictedObstacle(severity: 'error', description: 'Critical', suggestion: 'Fix this');
    $warning = new PredictedObstacle(severity: 'warning', description: 'Moderate');
    $info = new PredictedObstacle(severity: 'info', description: 'FYI');

    expect($error->severity)->toBe('error')
        ->and($error->suggestion)->toBe('Fix this')
        ->and($warning->severity)->toBe('warning')
        ->and($info->severity)->toBe('info');
});
