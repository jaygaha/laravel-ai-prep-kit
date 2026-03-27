<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\SimulationPrompt;

test('SimulationPrompt stores scenario key and description', function () {
    $prompt = new SimulationPrompt(
        scenarioKey: 'crud',
        description: 'Add CRUD to OrderController',
    );

    expect($prompt->scenarioKey)->toBe('crud')
        ->and($prompt->description)->toBe('Add CRUD to OrderController')
        ->and($prompt->parameters)->toBe([]);
});

test('SimulationPrompt stores parameters', function () {
    $prompt = new SimulationPrompt(
        scenarioKey: 'crud',
        description: 'Add CRUD to OrderController',
        parameters: ['controller' => 'OrderController'],
    );

    expect($prompt->parameters)->toBe(['controller' => 'OrderController'])
        ->and($prompt->parameters['controller'])->toBe('OrderController');
});
