<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\ClassInfo;
use JayGaha\AiPrepKit\Data\SimulationPrompt;
use JayGaha\AiPrepKit\Simulation\Scenarios\TestScenario;

test('TestScenario detects Pest framework from composer.json', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir);
    mkdir($tmpDir.'/tests');
    file_put_contents($tmpDir.'/composer.json', json_encode([
        'require-dev' => ['pestphp/pest' => '^3.0'],
    ]));

    $scenario = new TestScenario;
    $prompt = new SimulationPrompt(
        scenarioKey: 'test',
        description: 'Write tests for OrderController',
        parameters: ['class' => 'OrderController'],
    );

    $classInfos = [
        new ClassInfo(
            filePath: $tmpDir.'/app/Http/Controllers/OrderController.php',
            className: 'OrderController',
            namespace: 'App\Http\Controllers',
        ),
    ];

    $result = $scenario->simulate($tmpDir, $prompt, $classInfos, [], [], []);

    $hasPestSuggestion = false;
    foreach ($result->suggestions as $suggestion) {
        if (str_contains($suggestion, 'Pest')) {
            $hasPestSuggestion = true;
        }
    }
    expect($hasPestSuggestion)->toBeTrue();

    // Cleanup
    @unlink($tmpDir.'/composer.json');
    @rmdir($tmpDir.'/tests');
    @rmdir($tmpDir);
});

test('TestScenario flags missing target class as error', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir);
    file_put_contents($tmpDir.'/composer.json', '{}');

    $scenario = new TestScenario;
    $prompt = new SimulationPrompt(
        scenarioKey: 'test',
        description: 'Write tests for NonExistentClass',
        parameters: ['class' => 'NonExistentClass'],
    );

    $result = $scenario->simulate($tmpDir, $prompt, [], [], [], []);

    $hasError = false;
    foreach ($result->predictedObstacles as $obstacle) {
        if ($obstacle->severity === 'error' && str_contains($obstacle->description, 'not found')) {
            $hasError = true;
        }
    }
    expect($hasError)->toBeTrue();

    // Cleanup
    @unlink($tmpDir.'/composer.json');
    @rmdir($tmpDir);
});

test('TestScenario warns when no existing tests found', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir);
    file_put_contents($tmpDir.'/composer.json', '{}');

    $scenario = new TestScenario;
    $prompt = new SimulationPrompt(
        scenarioKey: 'test',
        description: 'Write tests for OrderController',
        parameters: ['class' => 'OrderController'],
    );

    $classInfos = [
        new ClassInfo(
            filePath: '/app/Http/Controllers/OrderController.php',
            className: 'OrderController',
            namespace: 'App\Http\Controllers',
        ),
    ];

    $result = $scenario->simulate($tmpDir, $prompt, $classInfos, [], [], []);

    $hasWarning = false;
    foreach ($result->predictedObstacles as $obstacle) {
        if ($obstacle->severity === 'warning' && str_contains($obstacle->description, 'No existing tests')) {
            $hasWarning = true;
        }
    }
    expect($hasWarning)->toBeTrue();

    // Cleanup
    @unlink($tmpDir.'/composer.json');
    @rmdir($tmpDir);
});
