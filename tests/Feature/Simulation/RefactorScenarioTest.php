<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\ClassInfo;
use JayGaha\AiPrepKit\Data\ControllerInspection;
use JayGaha\AiPrepKit\Data\ControllerMethodInfo;
use JayGaha\AiPrepKit\Data\SimulationPrompt;
use JayGaha\AiPrepKit\Simulation\Scenarios\RefactorScenario;

test('RefactorScenario predicts extraction for bloated controller', function () {
    $scenario = new RefactorScenario;
    $prompt = new SimulationPrompt(
        scenarioKey: 'refactor',
        description: 'Refactor OrderController for better structure',
        parameters: ['class' => 'OrderController'],
    );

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

    $result = $scenario->simulate('/tmp', $prompt, [], $inspections, [], ['app/Actions']);

    $hasExtraction = false;
    foreach ($result->predictedActions as $action) {
        if ($action->type === 'create_file' && str_contains($action->description, 'Action')) {
            $hasExtraction = true;
        }
    }
    expect($hasExtraction)->toBeTrue();
});

test('RefactorScenario reports clean controller with no extractions needed', function () {
    $scenario = new RefactorScenario;
    $prompt = new SimulationPrompt(
        scenarioKey: 'refactor',
        description: 'Refactor CleanController for better structure',
        parameters: ['class' => 'CleanController'],
    );

    $inspections = [
        new ControllerInspection(
            filePath: '/app/Http/Controllers/CleanController.php',
            className: 'CleanController',
            namespace: 'App\Http\Controllers',
            methods: [
                new ControllerMethodInfo(
                    methodName: 'index',
                    lineNumber: 10,
                    lineCount: 5,
                    usesRawRequest: false,
                    hasFormRequest: true,
                    complexityScore: 1,
                    eloquentCallCount: 1,
                    validationCallCount: 0,
                ),
            ],
        ),
    ];

    $result = $scenario->simulate('/tmp', $prompt, [], $inspections, [], ['app/Actions']);

    // Clean controller should have modify_file but no create_file for extraction
    $createActions = array_filter(
        $result->predictedActions,
        fn ($a) => $a->type === 'create_file' && str_contains($a->description, 'Extract'),
    );
    expect($createActions)->toBeEmpty();
});

test('RefactorScenario detects mixed Action and Service patterns', function () {
    $scenario = new RefactorScenario;
    $prompt = new SimulationPrompt(
        scenarioKey: 'refactor',
        description: 'Refactor OrderController',
        parameters: ['class' => 'OrderController'],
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

    $result = $scenario->simulate('/tmp', $prompt, $classInfos, $inspections, [], ['app/Actions', 'app/Services']);

    $hasMixedPatternWarning = false;
    foreach ($result->predictedObstacles as $obstacle) {
        if (str_contains($obstacle->description, 'Actions and Services')) {
            $hasMixedPatternWarning = true;
        }
    }
    expect($hasMixedPatternWarning)->toBeTrue();
});
