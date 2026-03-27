<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Guidelines\Detectors;

use JayGaha\AiPrepKit\Contracts\Detector;
use JayGaha\AiPrepKit\Data\ClassInfo;
use JayGaha\AiPrepKit\Data\DetectedPattern;
use JayGaha\AiPrepKit\Data\DetectorResult;

class QueuePatternDetector implements Detector
{
    public function key(): string
    {
        return 'queue';
    }

    public function label(): string
    {
        return 'Queue Handling';
    }

    /**
     * @param  array<ClassInfo>  $classInfos
     */
    public function detect(string $basePath, array $classInfos): DetectorResult
    {
        $patterns = [];
        $guidelines = [];

        // Detect ShouldQueue implementations
        $queueJobs = array_filter(
            $classInfos,
            fn (ClassInfo $c) => in_array('ShouldQueue', $c->interfaces, true),
        );

        if (! empty($queueJobs)) {
            $patterns[] = new DetectedPattern(
                name: 'Queueable Jobs',
                description: 'Classes implementing ShouldQueue for asynchronous processing.',
                examples: array_map(fn (ClassInfo $c) => $c->fqcn() ?? $c->filePath, array_slice($queueJobs, 0, 5)),
            );
            $guidelines[] = 'All background jobs must implement the ShouldQueue interface.';
        }

        // Detect dispatch() facade usage
        $dispatchUsers = array_filter(
            $classInfos,
            fn (ClassInfo $c) => in_array('Bus', $c->facadeCalls, true) || in_array('Queue', $c->facadeCalls, true),
        );

        if (! empty($dispatchUsers)) {
            $guidelines[] = 'Use dispatch() helper or Bus facade to dispatch jobs.';
        }

        // Detect Horizon
        $composerPath = rtrim($basePath, '/').'/composer.json';
        $hasHorizon = false;
        if (file_exists($composerPath)) {
            $content = (string) file_get_contents($composerPath);
            $hasHorizon = str_contains($content, 'laravel/horizon');
        }

        if ($hasHorizon) {
            $patterns[] = new DetectedPattern(
                name: 'Laravel Horizon',
                description: 'Horizon is installed for queue monitoring and management.',
            );
            $guidelines[] = 'Laravel Horizon is the queue dashboard — configure job tags and balance strategies in config/horizon.php.';
        }

        if (empty($patterns)) {
            $guidelines[] = 'No queue patterns detected. When adding jobs, implement ShouldQueue interface.';
        }

        return new DetectorResult(
            key: $this->key(),
            label: $this->label(),
            patterns: $patterns,
            guidelines: $guidelines,
        );
    }
}
