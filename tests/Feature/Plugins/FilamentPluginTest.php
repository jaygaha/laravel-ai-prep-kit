<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\ClassInfo;
use JayGaha\AiPrepKit\Plugins\Builtin\Filament\FilamentPatternDetector;
use JayGaha\AiPrepKit\Plugins\Builtin\FilamentPlugin;

test('FilamentPlugin has correct key and label', function () {
    $plugin = new FilamentPlugin;

    expect($plugin->key())->toBe('filament')
        ->and($plugin->label())->toBe('Filament Admin Panel');
});

test('FilamentPlugin contributes a detector and a scenario', function () {
    $plugin = new FilamentPlugin;

    expect($plugin->detectors())->toHaveCount(1)
        ->and($plugin->scenarios())->toHaveCount(1)
        ->and($plugin->analyzers())->toBe([])
        ->and($plugin->fixers())->toBe([])
        ->and($plugin->rules())->toBe([]);
});

test('FilamentPatternDetector detects Filament Resource classes', function () {
    $detector = new FilamentPatternDetector;

    $classInfos = [
        new ClassInfo(
            filePath: 'app/Filament/Resources/PostResource.php',
            className: 'PostResource',
            namespace: 'App\\Filament\\Resources',
            parentClass: 'Resource',
        ),
    ];

    $result = $detector->detect(sys_get_temp_dir(), $classInfos);

    expect($result->key)->toBe('filament')
        ->and($result->label)->toBe('Filament Admin')
        ->and($result->patterns)->toHaveCount(1)
        ->and($result->patterns[0]->name)->toBe('Filament Resources');
});

test('FilamentPatternDetector returns empty patterns when no Filament classes', function () {
    $detector = new FilamentPatternDetector;

    $classInfos = [
        new ClassInfo(
            filePath: 'app/Http/Controllers/PostController.php',
            className: 'PostController',
            namespace: 'App\\Http\\Controllers',
        ),
    ];

    $result = $detector->detect(sys_get_temp_dir(), $classInfos);

    expect($result->patterns)->toBe([])
        ->and($result->guidelines)->not->toBe([]);
});

test('FilamentPatternDetector detects Filament pages and widgets', function () {
    $detector = new FilamentPatternDetector;

    $classInfos = [
        new ClassInfo(
            filePath: 'app/Filament/Pages/Dashboard.php',
            className: 'Dashboard',
            namespace: 'App\\Filament\\Pages',
            parentClass: 'Page',
        ),
        new ClassInfo(
            filePath: 'app/Filament/Widgets/StatsWidget.php',
            className: 'StatsWidget',
            namespace: 'App\\Filament\\Widgets',
            parentClass: 'Widget',
        ),
    ];

    $result = $detector->detect(sys_get_temp_dir(), $classInfos);

    expect($result->patterns)->toHaveCount(2);
});
