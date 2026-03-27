<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Contracts;

interface Plugin
{
    /**
     * Unique key for this plugin (e.g. 'filament', 'inertia').
     */
    public function key(): string;

    /**
     * Human-readable label.
     */
    public function label(): string;

    /**
     * Boot the plugin (called once after registration).
     */
    public function boot(): void;

    /**
     * @return array<Analyzer>
     */
    public function analyzers(): array;

    /**
     * @return array<Fixer>
     */
    public function fixers(): array;

    /**
     * @return array<Rule>
     */
    public function rules(): array;

    /**
     * @return array<Detector>
     */
    public function detectors(): array;

    /**
     * @return array<PromptScenario>
     */
    public function scenarios(): array;
}
