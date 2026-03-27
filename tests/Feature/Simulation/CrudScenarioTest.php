<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\ClassInfo;
use JayGaha\AiPrepKit\Data\ControllerInspection;
use JayGaha\AiPrepKit\Data\ControllerMethodInfo;
use JayGaha\AiPrepKit\Data\SimulationPrompt;
use JayGaha\AiPrepKit\Simulation\Scenarios\CrudScenario;

test('CrudScenario predicts actions for existing controller', function () {
    $scenario = new CrudScenario;
    $prompt = new SimulationPrompt(
        scenarioKey: 'crud',
        description: 'Add CRUD to OrderController',
        parameters: ['controller' => 'OrderController'],
    );

    $classInfos = [
        new ClassInfo(
            filePath: '/app/Http/Controllers/OrderController.php',
            className: 'OrderController',
            namespace: 'App\Http\Controllers',
        ),
        new ClassInfo(
            filePath: '/app/Models/Order.php',
            className: 'Order',
            namespace: 'App\Models',
        ),
    ];

    $result = $scenario->simulate('/tmp', $prompt, $classInfos, [], [], ['app/Http/Controllers', 'app/Models', 'app/Http/Requests']);

    expect($result->scenarioKey)->toBe('crud')
        ->and($result->predictedActions)->not->toBeEmpty();

    // Should predict modifying existing controller
    $types = array_map(fn ($a) => $a->type, $result->predictedActions);
    expect($types)->toContain('modify_file');
});

test('CrudScenario predicts creating controller when missing', function () {
    $scenario = new CrudScenario;
    $prompt = new SimulationPrompt(
        scenarioKey: 'crud',
        description: 'Add CRUD to ProductController',
        parameters: ['controller' => 'ProductController'],
    );

    $result = $scenario->simulate('/tmp', $prompt, [], [], [], ['app/Http/Controllers']);

    $types = array_map(fn ($a) => $a->type, $result->predictedActions);
    expect($types)->toContain('create_file');
});

test('CrudScenario detects bloated controller obstacle', function () {
    $scenario = new CrudScenario;
    $prompt = new SimulationPrompt(
        scenarioKey: 'crud',
        description: 'Add CRUD to OrderController',
        parameters: ['controller' => 'OrderController'],
    );

    $classInfos = [
        new ClassInfo(
            filePath: '/app/Http/Controllers/OrderController.php',
            className: 'OrderController',
            namespace: 'App\Http\Controllers',
        ),
    ];

    $inspections = [
        new ControllerInspection(
            filePath: '/app/Http/Controllers/OrderController.php',
            className: 'OrderController',
            namespace: 'App\Http\Controllers',
            methods: [
                new ControllerMethodInfo(
                    methodName: 'store',
                    lineNumber: 10,
                    lineCount: 50,
                    usesRawRequest: true,
                    hasFormRequest: false,
                    complexityScore: 8,
                    eloquentCallCount: 5,
                    validationCallCount: 1,
                ),
            ],
        ),
    ];

    $result = $scenario->simulate('/tmp', $prompt, $classInfos, $inspections, [], ['app/Http/Controllers']);

    expect($result->predictedObstacles)->not->toBeEmpty();

    $descriptions = array_map(fn ($o) => $o->description, $result->predictedObstacles);
    $hasBlatedWarning = false;
    foreach ($descriptions as $desc) {
        if (str_contains($desc, 'bloated') || str_contains($desc, 'raw Request')) {
            $hasBlatedWarning = true;
        }
    }
    expect($hasBlatedWarning)->toBeTrue();
});

test('CrudScenario warns when no FormRequests directory exists', function () {
    $scenario = new CrudScenario;
    $prompt = new SimulationPrompt(
        scenarioKey: 'crud',
        description: 'Add CRUD to OrderController',
        parameters: ['controller' => 'OrderController'],
    );

    $result = $scenario->simulate('/tmp', $prompt, [], [], [], ['app/Http/Controllers']);

    $descriptions = array_map(fn ($o) => $o->description, $result->predictedObstacles);
    $hasRequestWarning = false;
    foreach ($descriptions as $desc) {
        if (str_contains($desc, 'Requests')) {
            $hasRequestWarning = true;
        }
    }
    expect($hasRequestWarning)->toBeTrue();
});

test('CrudScenario auto-discovers prompts from controllers', function () {
    $scenario = new CrudScenario;
    $classInfos = [
        new ClassInfo(
            filePath: '/app/Http/Controllers/OrderController.php',
            className: 'OrderController',
            namespace: 'App\Http\Controllers',
        ),
        new ClassInfo(
            filePath: '/app/Models/Order.php',
            className: 'Order',
            namespace: 'App\Models',
        ),
    ];

    $prompts = $scenario->builtInPrompts($classInfos);

    expect($prompts)->toHaveCount(1)
        ->and($prompts[0]->scenarioKey)->toBe('crud')
        ->and($prompts[0]->parameters['controller'])->toBe('OrderController');
});
