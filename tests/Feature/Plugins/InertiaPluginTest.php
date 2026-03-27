<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\ClassInfo;
use JayGaha\AiPrepKit\Plugins\Builtin\Inertia\InertiaPatternDetector;
use JayGaha\AiPrepKit\Plugins\Builtin\InertiaPlugin;

test('InertiaPlugin has correct key and label', function () {
    $plugin = new InertiaPlugin;

    expect($plugin->key())->toBe('inertia')
        ->and($plugin->label())->toBe('Inertia.js SPA');
});

test('InertiaPlugin contributes a detector and a scenario', function () {
    $plugin = new InertiaPlugin;

    expect($plugin->detectors())->toHaveCount(1)
        ->and($plugin->scenarios())->toHaveCount(1)
        ->and($plugin->analyzers())->toBe([])
        ->and($plugin->fixers())->toBe([])
        ->and($plugin->rules())->toBe([]);
});

test('InertiaPatternDetector detects Inertia facade usage', function () {
    $detector = new InertiaPatternDetector;

    $classInfos = [
        new ClassInfo(
            filePath: 'app/Http/Controllers/PageController.php',
            className: 'PageController',
            namespace: 'App\\Http\\Controllers',
            facadeCalls: ['Inertia'],
        ),
    ];

    $result = $detector->detect(sys_get_temp_dir(), $classInfos);

    expect($result->key)->toBe('inertia')
        ->and($result->label)->toBe('Inertia.js')
        ->and($result->patterns)->toHaveCount(1)
        ->and($result->patterns[0]->name)->toBe('Inertia Responses');
});

test('InertiaPatternDetector returns empty patterns when no Inertia usage', function () {
    $detector = new InertiaPatternDetector;

    $classInfos = [
        new ClassInfo(
            filePath: 'app/Http/Controllers/ApiController.php',
            className: 'ApiController',
            namespace: 'App\\Http\\Controllers',
        ),
    ];

    $result = $detector->detect(sys_get_temp_dir(), $classInfos);

    expect($result->patterns)->toBe([])
        ->and($result->guidelines)->not->toBe([]);
});

test('InertiaPatternDetector detects HandleInertiaRequests middleware', function () {
    $detector = new InertiaPatternDetector;

    $classInfos = [
        new ClassInfo(
            filePath: 'app/Http/Middleware/HandleInertiaRequests.php',
            className: 'HandleInertiaRequests',
            namespace: 'App\\Http\\Middleware',
        ),
    ];

    $result = $detector->detect(sys_get_temp_dir(), $classInfos);

    expect($result->patterns)->toHaveCount(1)
        ->and($result->patterns[0]->name)->toBe('Inertia Middleware');
});
