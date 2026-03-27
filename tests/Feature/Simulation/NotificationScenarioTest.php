<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\ClassInfo;
use JayGaha\AiPrepKit\Data\RuleResult;
use JayGaha\AiPrepKit\Data\RuleViolation;
use JayGaha\AiPrepKit\Data\SimulationPrompt;
use JayGaha\AiPrepKit\Simulation\Scenarios\NotificationScenario;

test('NotificationScenario predicts actions with existing Mailables', function () {
    $scenario = new NotificationScenario;
    $prompt = new SimulationPrompt(
        scenarioKey: 'notification',
        description: 'Add email notification when order is placed',
    );

    $classInfos = [
        new ClassInfo(
            filePath: '/app/Mail/WelcomeMail.php',
            className: 'WelcomeMail',
            namespace: 'App\Mail',
            parentClass: 'Illuminate\Mail\Mailable',
        ),
    ];

    $result = $scenario->simulate('/tmp', $prompt, $classInfos, [], [], ['app/Mail', 'app/Events', 'app/Listeners']);

    expect($result->predictedActions)->not->toBeEmpty();

    // Should predict event + listener with high confidence
    $descriptions = array_map(fn ($a) => $a->description, $result->predictedActions);
    $hasEvent = false;
    foreach ($descriptions as $desc) {
        if (str_contains($desc, 'Event')) {
            $hasEvent = true;
        }
    }
    expect($hasEvent)->toBeTrue();
});

test('NotificationScenario warns when no Mail directory exists', function () {
    $scenario = new NotificationScenario;
    $prompt = new SimulationPrompt(
        scenarioKey: 'notification',
        description: 'Add email notification',
    );

    $result = $scenario->simulate('/tmp', $prompt, [], [], [], []);

    $descriptions = array_map(fn ($o) => $o->description, $result->predictedObstacles);
    $hasMailWarning = false;
    foreach ($descriptions as $desc) {
        if (str_contains($desc, 'app/Mail')) {
            $hasMailWarning = true;
        }
    }
    expect($hasMailWarning)->toBeTrue();
});

test('NotificationScenario detects Mail::raw violations', function () {
    $scenario = new NotificationScenario;
    $prompt = new SimulationPrompt(
        scenarioKey: 'notification',
        description: 'Add email notification',
    );

    $ruleResults = [
        new RuleResult(
            key: 'use_mailables_for_mail',
            label: 'Use Mailables for Mail',
            violations: [
                new RuleViolation(
                    ruleKey: 'use_mailables_for_mail',
                    filePath: '/app/Controllers/OrderController.php',
                    className: 'OrderController',
                    line: 48,
                    message: 'Uses Mail::raw()',
                    severity: 'error',
                ),
            ],
        ),
    ];

    $result = $scenario->simulate('/tmp', $prompt, [], [], $ruleResults, []);

    $hasErrorObstacle = false;
    foreach ($result->predictedObstacles as $obstacle) {
        if ($obstacle->severity === 'error' && str_contains($obstacle->description, 'Mail::raw')) {
            $hasErrorObstacle = true;
        }
    }
    expect($hasErrorObstacle)->toBeTrue();
});

test('NotificationScenario auto-discovers prompts from controllers', function () {
    $scenario = new NotificationScenario;
    $classInfos = [
        new ClassInfo(
            filePath: '/app/Http/Controllers/OrderController.php',
            className: 'OrderController',
            namespace: 'App\Http\Controllers',
        ),
    ];

    $prompts = $scenario->builtInPrompts($classInfos);

    expect($prompts)->toHaveCount(1)
        ->and($prompts[0]->scenarioKey)->toBe('notification');
});
