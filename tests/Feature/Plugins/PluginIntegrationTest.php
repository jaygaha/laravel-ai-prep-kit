<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Contracts\Analyzer;
use JayGaha\AiPrepKit\Contracts\Detector;
use JayGaha\AiPrepKit\Contracts\PromptScenario;
use JayGaha\AiPrepKit\Data\AnalyzerResult;
use JayGaha\AiPrepKit\Data\DetectorResult;
use JayGaha\AiPrepKit\Data\SimulationPrompt;
use JayGaha\AiPrepKit\Data\SimulationResult;
use JayGaha\AiPrepKit\Plugins\AbstractPlugin;
use JayGaha\AiPrepKit\Plugins\Builtin\FilamentPlugin;
use JayGaha\AiPrepKit\Plugins\Builtin\InertiaPlugin;
use JayGaha\AiPrepKit\Plugins\PluginManager;

test('PluginManager aggregates components from multiple plugins', function () {
    $manager = new PluginManager;
    $manager->register(new FilamentPlugin);
    $manager->register(new InertiaPlugin);

    expect($manager->all())->toHaveCount(2)
        ->and($manager->allDetectors())->toHaveCount(2)
        ->and($manager->allScenarios())->toHaveCount(2)
        ->and($manager->allAnalyzers())->toBe([])
        ->and($manager->allFixers())->toBe([])
        ->and($manager->allRules())->toBe([]);
});

test('mock plugin contributes analyzer, detector, and scenario to pipelines', function () {
    $analyzer = new class implements Analyzer
    {
        public function key(): string
        {
            return 'mock_analyzer';
        }

        public function label(): string
        {
            return 'Mock Analyzer';
        }

        public function analyze(string $basePath): AnalyzerResult
        {
            return new AnalyzerResult('mock_analyzer', 'Mock Analyzer', 85);
        }
    };

    $detector = new class implements Detector
    {
        public function key(): string
        {
            return 'mock_detector';
        }

        public function label(): string
        {
            return 'Mock Detector';
        }

        public function detect(string $basePath, array $classInfos): DetectorResult
        {
            return new DetectorResult('mock_detector', 'Mock Detector');
        }
    };

    $scenario = new class implements PromptScenario
    {
        public function key(): string
        {
            return 'mock_scenario';
        }

        public function label(): string
        {
            return 'Mock Scenario';
        }

        public function simulate(string $basePath, SimulationPrompt $prompt, array $classInfos, array $inspections, array $ruleResults, array $directories): SimulationResult
        {
            return new SimulationResult('mock_scenario', 'Mock Scenario', 'test prompt');
        }

        public function builtInPrompts(array $classInfos): array
        {
            return [];
        }
    };

    $plugin = new class($analyzer, $detector, $scenario) extends AbstractPlugin
    {
        public function __construct(
            private readonly Analyzer $analyzer,
            private readonly Detector $detector,
            private readonly PromptScenario $scenario,
        ) {}

        public function key(): string
        {
            return 'mock';
        }

        public function label(): string
        {
            return 'Mock Plugin';
        }

        public function analyzers(): array
        {
            return [$this->analyzer];
        }

        public function detectors(): array
        {
            return [$this->detector];
        }

        public function scenarios(): array
        {
            return [$this->scenario];
        }
    };

    $manager = new PluginManager;
    $manager->register($plugin);

    expect($manager->allAnalyzers())->toHaveCount(1)
        ->and($manager->allAnalyzers()[0]->key())->toBe('mock_analyzer')
        ->and($manager->allDetectors())->toHaveCount(1)
        ->and($manager->allDetectors()[0]->key())->toBe('mock_detector')
        ->and($manager->allScenarios())->toHaveCount(1)
        ->and($manager->allScenarios()[0]->key())->toBe('mock_scenario');
});

test('plugin boot is called during registration', function () {
    $booted = false;

    $plugin = new class($booted) extends AbstractPlugin
    {
        private bool $ref;

        public function __construct(bool &$booted)
        {
            $this->ref = &$booted;
        }

        public function key(): string
        {
            return 'bootable';
        }

        public function label(): string
        {
            return 'Bootable Plugin';
        }

        public function boot(): void
        {
            $this->ref = true;
        }
    };

    $manager = new PluginManager;
    $manager->register($plugin);

    expect($booted)->toBeTrue();
});

test('PluginManager loads built-in plugins from config', function () {
    config()->set('ai-prep-kit.plugins', [
        'filament' => FilamentPlugin::class,
        'inertia' => InertiaPlugin::class,
    ]);

    $manager = new PluginManager;

    /** @var array<string, class-string> $plugins */
    $plugins = config('ai-prep-kit.plugins', []);
    $manager->loadFromConfig($plugins);

    expect($manager->all())->toHaveCount(2)
        ->and($manager->allDetectors())->toHaveCount(2)
        ->and($manager->allScenarios())->toHaveCount(2);
});
