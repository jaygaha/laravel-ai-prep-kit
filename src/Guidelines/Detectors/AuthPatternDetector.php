<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Guidelines\Detectors;

use JayGaha\AiPrepKit\Contracts\Detector;
use JayGaha\AiPrepKit\Data\ClassInfo;
use JayGaha\AiPrepKit\Data\DetectedPattern;
use JayGaha\AiPrepKit\Data\DetectorResult;

class AuthPatternDetector implements Detector
{
    public function key(): string
    {
        return 'auth';
    }

    public function label(): string
    {
        return 'Authorization & Authentication';
    }

    /**
     * @param  array<ClassInfo>  $classInfos
     */
    public function detect(string $basePath, array $classInfos): DetectorResult
    {
        $patterns = [];
        $guidelines = [];

        // Detect Policy classes
        $policies = array_filter(
            $classInfos,
            fn (ClassInfo $c) => str_contains($c->filePath, 'Policies')
                || str_ends_with($c->className ?? '', 'Policy'),
        );

        if (! empty($policies)) {
            $patterns[] = new DetectedPattern(
                name: 'Policy Classes',
                description: 'Laravel Policy classes for model-based authorization.',
                examples: array_map(fn (ClassInfo $c) => $c->fqcn() ?? $c->filePath, array_slice($policies, 0, 5)),
            );
            $guidelines[] = 'Use Policy classes for model-based authorization — register them in AuthServiceProvider.';
        }

        // Detect Gate facade usage
        $gateUsers = array_filter(
            $classInfos,
            fn (ClassInfo $c) => in_array('Gate', $c->facadeCalls, true),
        );

        if (! empty($gateUsers)) {
            $patterns[] = new DetectedPattern(
                name: 'Gate Definitions',
                description: 'Gate facade used for ability-based authorization.',
                examples: array_map(fn (ClassInfo $c) => $c->fqcn() ?? $c->filePath, array_slice($gateUsers, 0, 5)),
            );
            $guidelines[] = 'Gates are used for authorization — define abilities in AuthServiceProvider or policy classes.';
        }

        // Detect Sanctum or Passport
        $composerPath = rtrim($basePath, '/').'/composer.json';
        if (file_exists($composerPath)) {
            $content = (string) file_get_contents($composerPath);

            if (str_contains($content, 'laravel/sanctum')) {
                $patterns[] = new DetectedPattern(
                    name: 'Laravel Sanctum',
                    description: 'Sanctum provides lightweight API token authentication.',
                );
                $guidelines[] = 'Laravel Sanctum is the API authentication package — use HasApiTokens trait on User model.';
            }

            if (str_contains($content, 'laravel/passport')) {
                $patterns[] = new DetectedPattern(
                    name: 'Laravel Passport',
                    description: 'Passport provides full OAuth2 server implementation.',
                );
                $guidelines[] = 'Laravel Passport is the OAuth2 authentication package — use HasApiTokens trait on User model.';
            }
        }

        if (empty($patterns)) {
            $guidelines[] = 'No authorization patterns detected. Use Policies for model authorization and Gates for ability checks.';
        }

        return new DetectorResult(
            key: $this->key(),
            label: $this->label(),
            patterns: $patterns,
            guidelines: $guidelines,
        );
    }
}
