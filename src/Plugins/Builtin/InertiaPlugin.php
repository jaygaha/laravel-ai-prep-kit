<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Plugins\Builtin;

use JayGaha\AiPrepKit\Plugins\AbstractPlugin;
use JayGaha\AiPrepKit\Plugins\Builtin\Inertia\InertiaPatternDetector;
use JayGaha\AiPrepKit\Simulation\Scenarios\InertiaPageScenario;

class InertiaPlugin extends AbstractPlugin
{
    public function key(): string
    {
        return 'inertia';
    }

    public function label(): string
    {
        return 'Inertia.js SPA';
    }

    public function detectors(): array
    {
        return [
            new InertiaPatternDetector,
        ];
    }

    public function scenarios(): array
    {
        return [
            new InertiaPageScenario,
        ];
    }
}
