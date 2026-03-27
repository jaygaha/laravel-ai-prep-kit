<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Plugins\Builtin\Inertia;

use JayGaha\AiPrepKit\Contracts\Detector;
use JayGaha\AiPrepKit\Data\ClassInfo;
use JayGaha\AiPrepKit\Data\DetectedPattern;
use JayGaha\AiPrepKit\Data\DetectorResult;

class InertiaPatternDetector implements Detector
{
    public function key(): string
    {
        return 'inertia';
    }

    public function label(): string
    {
        return 'Inertia.js';
    }

    /**
     * @param  array<ClassInfo>  $classInfos
     */
    public function detect(string $basePath, array $classInfos): DetectorResult
    {
        $patterns = [];
        $guidelines = [];

        // Detect Inertia::render() usage via facade calls
        $inertiaUsers = array_filter(
            $classInfos,
            fn (ClassInfo $c) => in_array('Inertia', $c->facadeCalls, true),
        );

        if (! empty($inertiaUsers)) {
            $patterns[] = new DetectedPattern(
                name: 'Inertia Responses',
                description: 'Controllers returning Inertia page responses.',
                examples: array_map(
                    fn (ClassInfo $c) => $c->fqcn() ?? $c->filePath,
                    array_slice($inertiaUsers, 0, 5),
                ),
            );
            $guidelines[] = 'Use Inertia::render() to return page components from controllers.';
            $guidelines[] = 'Pass typed props to Inertia pages — avoid passing raw Eloquent models.';
        }

        // Check if Inertia middleware is used
        $inertiaMiddleware = array_filter(
            $classInfos,
            fn (ClassInfo $c) => $c->className !== null
                && str_contains($c->className, 'HandleInertiaRequests'),
        );

        if (! empty($inertiaMiddleware)) {
            $patterns[] = new DetectedPattern(
                name: 'Inertia Middleware',
                description: 'HandleInertiaRequests middleware for shared data.',
                examples: array_map(
                    fn (ClassInfo $c) => $c->fqcn() ?? $c->filePath,
                    array_slice($inertiaMiddleware, 0, 3),
                ),
            );
            $guidelines[] = 'Share global data via HandleInertiaRequests middleware, not individual controllers.';
        }

        // Check composer.json for Inertia
        $composerPath = rtrim($basePath, '/').'/composer.json';
        if (file_exists($composerPath)) {
            $content = (string) file_get_contents($composerPath);
            if (str_contains($content, 'inertiajs/inertia-laravel')) {
                $guidelines[] = 'Inertia.js is installed — use page components in resources/js/Pages/.';

                if (str_contains($content, 'vue')) {
                    $guidelines[] = 'Vue.js is the frontend framework — page components use .vue files.';
                } elseif (str_contains($content, 'react') || str_contains($content, '@inertiajs/react')) {
                    $guidelines[] = 'React is the frontend framework — page components use .tsx/.jsx files.';
                }
            }
        }

        if (empty($patterns)) {
            $guidelines[] = 'No Inertia.js patterns detected. When adding SPA-like pages, consider Inertia.js.';
        }

        return new DetectorResult(
            key: $this->key(),
            label: $this->label(),
            patterns: $patterns,
            guidelines: $guidelines,
        );
    }
}
