<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\SimulationReport;
use JayGaha\AiPrepKit\Data\SimulationResult;
use JayGaha\AiPrepKit\Hooks\PrismHook;

test('PrismHook is not available when Prism is not installed', function () {
    $hook = new PrismHook;

    expect($hook->isAvailable())->toBeFalse()
        ->and($hook->key())->toBe('prism')
        ->and($hook->label())->toBe('Prism AI Integration');
});

test('PrismHook enhanceSimulation passes through when unavailable', function () {
    $hook = new PrismHook;

    $report = SimulationReport::fromResults([
        new SimulationResult('test', 'Test', 'test prompt'),
    ]);

    $enhanced = $hook->enhanceSimulation($report);

    expect($enhanced)->toBe($report);
});
