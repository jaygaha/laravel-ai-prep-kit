<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\SimulationReport;
use JayGaha\AiPrepKit\Data\SimulationResult;
use JayGaha\AiPrepKit\Hooks\HookManager;
use JayGaha\AiPrepKit\Hooks\NeuronAiHook;
use JayGaha\AiPrepKit\Hooks\PrismHook;

test('HookManager returns empty when no hooks registered', function () {
    $manager = new HookManager;

    expect($manager->all())->toBe([])
        ->and($manager->available())->toBe([]);
});

test('HookManager enhanceSimulation passes through with no available hooks', function () {
    $manager = new HookManager;
    $manager->register(new PrismHook);
    $manager->register(new NeuronAiHook);

    $report = SimulationReport::fromResults([
        new SimulationResult('test', 'Test', 'test prompt'),
    ]);

    $enhanced = $manager->enhanceSimulation($report);

    // Should be unchanged since neither Prism nor NeuronAI are installed
    expect($enhanced->readinessEstimate)->toBe($report->readinessEstimate)
        ->and($enhanced->totalActions)->toBe($report->totalActions);
});

test('HookManager filters available hooks', function () {
    $manager = new HookManager;
    $manager->register(new PrismHook);
    $manager->register(new NeuronAiHook);

    // Neither Prism nor NeuronAI are installed in test environment
    expect($manager->all())->toHaveCount(2)
        ->and($manager->available())->toBe([]);
});

test('HookManager loads hooks from config', function () {
    $manager = new HookManager;
    $manager->loadFromConfig([
        'prism' => PrismHook::class,
        'neuron' => NeuronAiHook::class,
    ]);

    expect($manager->all())->toHaveCount(2)
        ->and($manager->all())->toHaveKey('prism')
        ->and($manager->all())->toHaveKey('neuron-ai');
});
