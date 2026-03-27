<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Contracts\PromptScenario;
use JayGaha\AiPrepKit\Data\SimulationPrompt;
use JayGaha\AiPrepKit\Data\SimulationResult;
use JayGaha\AiPrepKit\Guidelines\ProjectScanner;
use JayGaha\AiPrepKit\Refactors\ControllerInspector;
use JayGaha\AiPrepKit\Rules\PatternEnforcer;
use JayGaha\AiPrepKit\Simulation\Scenarios\CrudScenario;
use JayGaha\AiPrepKit\Simulation\Scenarios\NotificationScenario;
use JayGaha\AiPrepKit\Simulation\SimulationEngine;

test('SimulationEngine runs all scenarios with custom prompt', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir);
    mkdir($tmpDir.'/app');
    file_put_contents($tmpDir.'/composer.json', json_encode([
        'require' => ['php' => '^8.3', 'laravel/framework' => '^11.0'],
    ]));

    $engine = new SimulationEngine(
        new ProjectScanner,
        new ControllerInspector,
        new PatternEnforcer,
    );
    $engine->addScenario(new CrudScenario);

    $prompts = [
        new SimulationPrompt(
            scenarioKey: 'crud',
            description: 'Add CRUD to OrderController',
            parameters: ['controller' => 'OrderController'],
        ),
    ];

    $report = $engine->simulate($tmpDir, $prompts);

    expect($report->results)->toHaveCount(1)
        ->and($report->results[0]->scenarioKey)->toBe('crud')
        ->and($report->totalActions)->toBeGreaterThan(0);

    // Cleanup
    @unlink($tmpDir.'/composer.json');
    @rmdir($tmpDir.'/app');
    @rmdir($tmpDir);
});

test('SimulationEngine respects config toggles', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir);
    mkdir($tmpDir.'/app');
    file_put_contents($tmpDir.'/composer.json', '{}');

    config()->set('ai-prep-kit.simulation.scenarios.crud', false);

    $engine = new SimulationEngine(
        new ProjectScanner,
        new ControllerInspector,
        new PatternEnforcer,
    );
    $engine->addScenario(new CrudScenario);

    $prompts = [
        new SimulationPrompt(
            scenarioKey: 'crud',
            description: 'Add CRUD to OrderController',
            parameters: ['controller' => 'OrderController'],
        ),
    ];

    $report = $engine->simulate($tmpDir, $prompts);

    expect($report->results)->toBeEmpty();

    // Cleanup
    @unlink($tmpDir.'/composer.json');
    @rmdir($tmpDir.'/app');
    @rmdir($tmpDir);
});

test('SimulationEngine calls onScenarioComplete callback', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir);
    mkdir($tmpDir.'/app');
    file_put_contents($tmpDir.'/composer.json', '{}');

    $engine = new SimulationEngine(
        new ProjectScanner,
        new ControllerInspector,
        new PatternEnforcer,
    );
    $engine->addScenario(new CrudScenario);

    $prompts = [
        new SimulationPrompt(
            scenarioKey: 'crud',
            description: 'Add CRUD to OrderController',
            parameters: ['controller' => 'OrderController'],
        ),
    ];

    $callbackCalled = false;
    $engine->simulate($tmpDir, $prompts, function (PromptScenario $scenario, SimulationResult $result) use (&$callbackCalled): void {
        $callbackCalled = true;
        expect($scenario)->toBeInstanceOf(CrudScenario::class)
            ->and($result)->toBeInstanceOf(SimulationResult::class);
    });

    expect($callbackCalled)->toBeTrue();

    // Cleanup
    @unlink($tmpDir.'/composer.json');
    @rmdir($tmpDir.'/app');
    @rmdir($tmpDir);
});

test('SimulationEngine auto-discovers prompts when none provided', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir);
    mkdir($tmpDir.'/app');
    mkdir($tmpDir.'/app/Http');
    mkdir($tmpDir.'/app/Http/Controllers');

    // Create a controller fixture
    file_put_contents($tmpDir.'/app/Http/Controllers/OrderController.php', <<<'PHP'
    <?php
    namespace App\Http\Controllers;
    class OrderController {
        public function index() { return view('orders.index'); }
    }
    PHP);

    file_put_contents($tmpDir.'/composer.json', json_encode([
        'require' => ['php' => '^8.3', 'laravel/framework' => '^11.0'],
    ]));

    $engine = new SimulationEngine(
        new ProjectScanner,
        new ControllerInspector,
        new PatternEnforcer,
    );
    $engine->addScenario(new CrudScenario);
    $engine->addScenario(new NotificationScenario);

    // Empty prompts = auto-discover
    $report = $engine->simulate($tmpDir);

    // Should discover prompts from the existing controller
    expect($report->results)->not->toBeEmpty();

    // Cleanup
    @unlink($tmpDir.'/app/Http/Controllers/OrderController.php');
    @rmdir($tmpDir.'/app/Http/Controllers');
    @rmdir($tmpDir.'/app/Http');
    @rmdir($tmpDir.'/app');
    @unlink($tmpDir.'/composer.json');
    @rmdir($tmpDir);
});
