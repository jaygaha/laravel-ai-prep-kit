<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Plugins;

use JayGaha\AiPrepKit\Contracts\Plugin;

abstract class AbstractPlugin implements Plugin
{
    public function boot(): void
    {
        // No-op by default
    }

    public function analyzers(): array
    {
        return [];
    }

    public function fixers(): array
    {
        return [];
    }

    public function rules(): array
    {
        return [];
    }

    public function detectors(): array
    {
        return [];
    }

    public function scenarios(): array
    {
        return [];
    }
}
