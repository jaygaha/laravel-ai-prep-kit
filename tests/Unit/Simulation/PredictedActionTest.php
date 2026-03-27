<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\PredictedAction;

test('PredictedAction stores type, description and defaults', function () {
    $action = new PredictedAction(
        type: 'create_file',
        description: 'Create OrderController',
    );

    expect($action->type)->toBe('create_file')
        ->and($action->description)->toBe('Create OrderController')
        ->and($action->filePath)->toBeNull()
        ->and($action->confidence)->toBe('medium');
});

test('PredictedAction stores all confidence levels', function () {
    $high = new PredictedAction(type: 'create_file', description: 'test', confidence: 'high');
    $medium = new PredictedAction(type: 'modify_file', description: 'test', confidence: 'medium');
    $low = new PredictedAction(type: 'add_method', description: 'test', confidence: 'low');

    expect($high->confidence)->toBe('high')
        ->and($medium->confidence)->toBe('medium')
        ->and($low->confidence)->toBe('low');
});
