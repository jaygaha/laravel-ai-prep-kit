<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Plugins\Builtin;

use JayGaha\AiPrepKit\Plugins\AbstractPlugin;
use JayGaha\AiPrepKit\Plugins\Builtin\Filament\FilamentPatternDetector;
use JayGaha\AiPrepKit\Simulation\Scenarios\FilamentResourceScenario;

class FilamentPlugin extends AbstractPlugin
{
    public function key(): string
    {
        return 'filament';
    }

    public function label(): string
    {
        return 'Filament Admin Panel';
    }

    public function detectors(): array
    {
        return [
            new FilamentPatternDetector,
        ];
    }

    public function scenarios(): array
    {
        return [
            new FilamentResourceScenario,
        ];
    }
}
