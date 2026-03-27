<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Contracts\Analyzer;
use JayGaha\AiPrepKit\Data\AnalyzerResult;
use JayGaha\AiPrepKit\Plugins\AbstractPlugin;
use JayGaha\AiPrepKit\Plugins\Builtin\FilamentPlugin;
use JayGaha\AiPrepKit\Plugins\PluginManager;

test('PluginManager loads plugins from config', function () {
    $manager = new PluginManager;
    $manager->loadFromConfig([
        'filament' => FilamentPlugin::class,
    ]);

    expect($manager->all())->toHaveCount(1)
        ->and($manager->all())->toHaveKey('filament');
});

test('PluginManager register adds a plugin', function () {
    $manager = new PluginManager;

    $plugin = new class extends AbstractPlugin
    {
        public function key(): string
        {
            return 'manual';
        }

        public function label(): string
        {
            return 'Manual Plugin';
        }
    };

    $manager->register($plugin);

    expect($manager->all())->toHaveCount(1)
        ->and($manager->all())->toHaveKey('manual');
});

test('PluginManager aggregates analyzers from all plugins', function () {
    $manager = new PluginManager;

    $analyzer = new class implements Analyzer
    {
        public function key(): string
        {
            return 'test_analyzer';
        }

        public function label(): string
        {
            return 'Test';
        }

        public function analyze(string $basePath): AnalyzerResult
        {
            return new AnalyzerResult('test_analyzer', 'Test', 100);
        }
    };

    $plugin = new class($analyzer) extends AbstractPlugin
    {
        public function __construct(private readonly Analyzer $analyzer) {}

        public function key(): string
        {
            return 'with_analyzer';
        }

        public function label(): string
        {
            return 'Plugin With Analyzer';
        }

        public function analyzers(): array
        {
            return [$this->analyzer];
        }
    };

    $manager->register($plugin);

    expect($manager->allAnalyzers())->toHaveCount(1)
        ->and($manager->allAnalyzers()[0]->key())->toBe('test_analyzer');
});

test('PluginManager returns empty arrays when no plugins', function () {
    $manager = new PluginManager;

    expect($manager->all())->toBe([])
        ->and($manager->allAnalyzers())->toBe([])
        ->and($manager->allFixers())->toBe([])
        ->and($manager->allRules())->toBe([])
        ->and($manager->allDetectors())->toBe([])
        ->and($manager->allScenarios())->toBe([]);
});

test('PluginManager skips invalid class names', function () {
    $manager = new PluginManager;
    $manager->loadFromConfig([
        'invalid' => 'NonExistent\\Plugin\\Class',
    ]);

    expect($manager->all())->toBe([]);
});

test('PluginManager skips classes that do not implement Plugin', function () {
    $manager = new PluginManager;
    $manager->loadFromConfig([
        'stdclass' => stdClass::class,
    ]);

    expect($manager->all())->toBe([]);
});
