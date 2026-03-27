<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\ClassInfo;
use JayGaha\AiPrepKit\Data\SimulationPrompt;
use JayGaha\AiPrepKit\Simulation\Scenarios\ApiEndpointScenario;

test('ApiEndpointScenario predicts actions with existing Resources', function () {
    $scenario = new ApiEndpointScenario;
    $prompt = new SimulationPrompt(
        scenarioKey: 'api_endpoint',
        description: 'Add API endpoint for User',
        parameters: ['resource' => 'User'],
    );

    $classInfos = [
        new ClassInfo(
            filePath: '/app/Http/Resources/UserResource.php',
            className: 'UserResource',
            namespace: 'App\Http\Resources',
        ),
    ];

    $result = $scenario->simulate('/tmp', $prompt, $classInfos, [], [], ['app/Http/Resources', 'app/Http/Requests', 'app/Http/Controllers']);

    expect($result->predictedActions)->not->toBeEmpty();

    // Should predict creating Resource with high confidence
    $hasResource = false;
    foreach ($result->predictedActions as $action) {
        if (str_contains($action->description, 'Resource') && $action->confidence === 'high') {
            $hasResource = true;
        }
    }
    expect($hasResource)->toBeTrue();
});

test('ApiEndpointScenario warns when no Resources directory exists', function () {
    $scenario = new ApiEndpointScenario;
    $prompt = new SimulationPrompt(
        scenarioKey: 'api_endpoint',
        description: 'Add API endpoint for Product',
        parameters: ['resource' => 'Product'],
    );

    $result = $scenario->simulate('/tmp', $prompt, [], [], [], ['app/Http/Controllers']);

    $hasResourceWarning = false;
    foreach ($result->predictedObstacles as $obstacle) {
        if (str_contains($obstacle->description, 'Resources')) {
            $hasResourceWarning = true;
        }
    }
    expect($hasResourceWarning)->toBeTrue();
});

test('ApiEndpointScenario detects API versioning', function () {
    $scenario = new ApiEndpointScenario;
    $prompt = new SimulationPrompt(
        scenarioKey: 'api_endpoint',
        description: 'Add API endpoint for Order',
        parameters: ['resource' => 'Order'],
    );

    $classInfos = [
        new ClassInfo(
            filePath: '/app/Http/Controllers/Api/V1/UserController.php',
            className: 'UserController',
            namespace: 'App\Http\Controllers\Api\V1',
        ),
    ];

    $result = $scenario->simulate('/tmp', $prompt, $classInfos, [], [], ['app/Http/Controllers']);

    $hasVersioningSuggestion = false;
    foreach ($result->suggestions as $suggestion) {
        if (str_contains($suggestion, 'versioning')) {
            $hasVersioningSuggestion = true;
        }
    }
    expect($hasVersioningSuggestion)->toBeTrue();
});
