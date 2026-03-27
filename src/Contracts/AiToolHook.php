<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Contracts;

use JayGaha\AiPrepKit\Data\SimulationReport;

interface AiToolHook
{
    /**
     * Unique key for this hook (e.g. 'prism', 'neuron-ai').
     */
    public function key(): string;

    /**
     * Human-readable label.
     */
    public function label(): string;

    /**
     * Whether the underlying package is installed and available.
     */
    public function isAvailable(): bool;

    /**
     * Enhance a simulation report with AI-powered insights.
     */
    public function enhanceSimulation(SimulationReport $report): SimulationReport;
}
