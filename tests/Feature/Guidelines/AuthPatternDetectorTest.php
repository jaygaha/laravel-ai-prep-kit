<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\ClassInfo;
use JayGaha\AiPrepKit\Guidelines\Detectors\AuthPatternDetector;

test('AuthPatternDetector detects Policy classes', function () {
    $detector = new AuthPatternDetector;
    $classInfos = [
        new ClassInfo(
            filePath: '/app/Policies/PostPolicy.php',
            className: 'PostPolicy',
            namespace: 'App\Policies',
        ),
    ];

    $result = $detector->detect(__DIR__, $classInfos);

    expect($result->key)->toBe('auth')
        ->and($result->patterns)->not->toBeEmpty()
        ->and($result->patterns[0]->name)->toBe('Policy Classes');
});

test('AuthPatternDetector detects Gate usage', function () {
    $detector = new AuthPatternDetector;
    $classInfos = [
        new ClassInfo(
            filePath: '/app/Providers/AuthServiceProvider.php',
            className: 'AuthServiceProvider',
            namespace: 'App\Providers',
            facadeCalls: ['Gate'],
        ),
    ];

    $result = $detector->detect(__DIR__, $classInfos);

    $gatePattern = collect($result->patterns)->firstWhere('name', 'Gate Definitions');

    expect($gatePattern)->not->toBeNull();
});

test('AuthPatternDetector detects Sanctum from composer.json', function () {
    $detector = new AuthPatternDetector;

    $result = $detector->detect(__DIR__.'/../../Fixtures/Guidelines', []);

    $sanctumPattern = collect($result->patterns)->firstWhere('name', 'Laravel Sanctum');

    expect($sanctumPattern)->not->toBeNull();
});

test('AuthPatternDetector returns guidelines when no patterns found', function () {
    $detector = new AuthPatternDetector;

    $result = $detector->detect(sys_get_temp_dir(), []);

    expect($result->guidelines)->toContain('No authorization patterns detected. Use Policies for model authorization and Gates for ability checks.');
});
