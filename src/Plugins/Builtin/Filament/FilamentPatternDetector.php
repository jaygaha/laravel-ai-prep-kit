<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Plugins\Builtin\Filament;

use JayGaha\AiPrepKit\Contracts\Detector;
use JayGaha\AiPrepKit\Data\ClassInfo;
use JayGaha\AiPrepKit\Data\DetectedPattern;
use JayGaha\AiPrepKit\Data\DetectorResult;

class FilamentPatternDetector implements Detector
{
    public function key(): string
    {
        return 'filament';
    }

    public function label(): string
    {
        return 'Filament Admin';
    }

    /**
     * @param  array<ClassInfo>  $classInfos
     */
    public function detect(string $basePath, array $classInfos): DetectorResult
    {
        $patterns = [];
        $guidelines = [];

        // Detect Filament Resource classes
        $resources = array_filter(
            $classInfos,
            fn (ClassInfo $c) => $c->parentClass !== null
                && str_contains($c->parentClass, 'Resource'),
        );

        // Filter to likely Filament resources (in Filament namespace or has form/table methods)
        $filamentResources = array_filter(
            $resources,
            fn (ClassInfo $c) => $c->namespace !== null
                && str_contains($c->namespace, 'Filament'),
        );

        if (! empty($filamentResources)) {
            $patterns[] = new DetectedPattern(
                name: 'Filament Resources',
                description: 'Filament admin resource classes for CRUD management.',
                examples: array_map(
                    fn (ClassInfo $c) => $c->fqcn() ?? $c->filePath,
                    array_slice($filamentResources, 0, 5),
                ),
            );
            $guidelines[] = 'Filament Resources use form() and table() static methods for schema definitions.';
            $guidelines[] = 'Place new Filament Resources in the app/Filament/Resources directory.';
        }

        // Detect Filament Pages
        $pages = array_filter(
            $classInfos,
            fn (ClassInfo $c) => $c->parentClass !== null
                && str_contains($c->parentClass, 'Page')
                && $c->namespace !== null
                && str_contains($c->namespace, 'Filament'),
        );

        if (! empty($pages)) {
            $patterns[] = new DetectedPattern(
                name: 'Filament Pages',
                description: 'Custom Filament pages for admin UI.',
                examples: array_map(
                    fn (ClassInfo $c) => $c->fqcn() ?? $c->filePath,
                    array_slice($pages, 0, 5),
                ),
            );
            $guidelines[] = 'Custom Filament pages should extend Filament\\Pages\\Page.';
        }

        // Detect Filament Widgets
        $widgets = array_filter(
            $classInfos,
            fn (ClassInfo $c) => $c->parentClass !== null
                && str_contains($c->parentClass, 'Widget')
                && $c->namespace !== null
                && str_contains($c->namespace, 'Filament'),
        );

        if (! empty($widgets)) {
            $patterns[] = new DetectedPattern(
                name: 'Filament Widgets',
                description: 'Dashboard and resource widgets.',
                examples: array_map(
                    fn (ClassInfo $c) => $c->fqcn() ?? $c->filePath,
                    array_slice($widgets, 0, 5),
                ),
            );
        }

        // Check composer.json for Filament
        $composerPath = rtrim($basePath, '/').'/composer.json';
        if (file_exists($composerPath)) {
            $content = (string) file_get_contents($composerPath);
            if (str_contains($content, 'filament/filament')) {
                $guidelines[] = 'Filament v3 is installed — use the Panel Builder pattern for admin interfaces.';
            }
        }

        if (empty($patterns)) {
            $guidelines[] = 'No Filament patterns detected. When adding admin panels, consider using Filament v3.';
        }

        return new DetectorResult(
            key: $this->key(),
            label: $this->label(),
            patterns: $patterns,
            guidelines: $guidelines,
        );
    }
}
