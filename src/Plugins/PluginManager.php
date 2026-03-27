<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Plugins;

use JayGaha\AiPrepKit\Contracts\Analyzer;
use JayGaha\AiPrepKit\Contracts\Detector;
use JayGaha\AiPrepKit\Contracts\Fixer;
use JayGaha\AiPrepKit\Contracts\Plugin;
use JayGaha\AiPrepKit\Contracts\PromptScenario;
use JayGaha\AiPrepKit\Contracts\Rule;

class PluginManager
{
    /**
     * @var array<string, Plugin>
     */
    protected array $plugins = [];

    /**
     * Load plugins from config array.
     *
     * @param  array<string, string>  $pluginClasses
     */
    public function loadFromConfig(array $pluginClasses): void
    {
        foreach ($pluginClasses as $key => $class) {
            if (! class_exists($class)) {
                continue;
            }

            $instance = new $class;

            if (! $instance instanceof Plugin) {
                continue;
            }

            $this->register($instance);
        }
    }

    public function register(Plugin $plugin): void
    {
        $this->plugins[$plugin->key()] = $plugin;
        $plugin->boot();
    }

    /**
     * @return array<string, Plugin>
     */
    public function all(): array
    {
        return $this->plugins;
    }

    /**
     * @return array<Analyzer>
     */
    public function allAnalyzers(): array
    {
        $analyzers = [];
        foreach ($this->plugins as $plugin) {
            foreach ($plugin->analyzers() as $analyzer) {
                $analyzers[] = $analyzer;
            }
        }

        return $analyzers;
    }

    /**
     * @return array<Fixer>
     */
    public function allFixers(): array
    {
        $fixers = [];
        foreach ($this->plugins as $plugin) {
            foreach ($plugin->fixers() as $fixer) {
                $fixers[] = $fixer;
            }
        }

        return $fixers;
    }

    /**
     * @return array<Rule>
     */
    public function allRules(): array
    {
        $rules = [];
        foreach ($this->plugins as $plugin) {
            foreach ($plugin->rules() as $rule) {
                $rules[] = $rule;
            }
        }

        return $rules;
    }

    /**
     * @return array<Detector>
     */
    public function allDetectors(): array
    {
        $detectors = [];
        foreach ($this->plugins as $plugin) {
            foreach ($plugin->detectors() as $detector) {
                $detectors[] = $detector;
            }
        }

        return $detectors;
    }

    /**
     * @return array<PromptScenario>
     */
    public function allScenarios(): array
    {
        $scenarios = [];
        foreach ($this->plugins as $plugin) {
            foreach ($plugin->scenarios() as $scenario) {
                $scenarios[] = $scenario;
            }
        }

        return $scenarios;
    }
}
