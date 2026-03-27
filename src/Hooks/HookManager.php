<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Hooks;

use JayGaha\AiPrepKit\Contracts\AiToolHook;
use JayGaha\AiPrepKit\Data\SimulationReport;

class HookManager
{
    /**
     * @var array<string, AiToolHook>
     */
    protected array $hooks = [];

    /**
     * Load hooks from config array.
     *
     * @param  array<string, string>  $hookClasses
     */
    public function loadFromConfig(array $hookClasses): void
    {
        foreach ($hookClasses as $key => $class) {
            if (! class_exists($class)) {
                continue;
            }

            $instance = new $class;

            if (! $instance instanceof AiToolHook) {
                continue;
            }

            $this->register($instance);
        }
    }

    public function register(AiToolHook $hook): void
    {
        $this->hooks[$hook->key()] = $hook;
    }

    /**
     * @return array<string, AiToolHook>
     */
    public function all(): array
    {
        return $this->hooks;
    }

    /**
     * @return array<string, AiToolHook>
     */
    public function available(): array
    {
        return array_filter($this->hooks, fn (AiToolHook $hook) => $hook->isAvailable());
    }

    public function enhanceSimulation(SimulationReport $report): SimulationReport
    {
        foreach ($this->available() as $hook) {
            $report = $hook->enhanceSimulation($report);
        }

        return $report;
    }
}
