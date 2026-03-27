<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\SimulationReport;
use JayGaha\AiPrepKit\Data\SimulationResult;
use JayGaha\AiPrepKit\Hooks\NeuronAiHook;

test('NeuronAiHook is not available when NeuronAI is not installed', function () {
    $hook = new NeuronAiHook;

    expect($hook->isAvailable())->toBeFalse()
        ->and($hook->key())->toBe('neuron-ai')
        ->and($hook->label())->toBe('NeuronAI Integration');
});

test('NeuronAiHook enhanceSimulation passes through when unavailable', function () {
    $hook = new NeuronAiHook;

    $report = SimulationReport::fromResults([
        new SimulationResult('test', 'Test', 'test prompt'),
    ]);

    $enhanced = $hook->enhanceSimulation($report);

    expect($enhanced)->toBe($report);
});
