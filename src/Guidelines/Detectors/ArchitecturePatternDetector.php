<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Guidelines\Detectors;

use JayGaha\AiPrepKit\Contracts\Detector;
use JayGaha\AiPrepKit\Data\ClassInfo;
use JayGaha\AiPrepKit\Data\DetectedPattern;
use JayGaha\AiPrepKit\Data\DetectorResult;

class ArchitecturePatternDetector implements Detector
{
    public function key(): string
    {
        return 'architecture';
    }

    public function label(): string
    {
        return 'Architecture & Conventions';
    }

    /**
     * @param  array<ClassInfo>  $classInfos
     */
    public function detect(string $basePath, array $classInfos): DetectorResult
    {
        $patterns = [];
        $guidelines = [];

        // Detect Services directory
        $services = array_filter(
            $classInfos,
            fn (ClassInfo $c) => str_contains($c->filePath, '/Services/'),
        );

        if (! empty($services)) {
            $patterns[] = new DetectedPattern(
                name: 'Service Classes',
                description: 'Dedicated service classes for business logic.',
                examples: array_map(fn (ClassInfo $c) => $c->fqcn() ?? $c->filePath, array_slice($services, 0, 5)),
            );
            $guidelines[] = 'Place business logic in Service classes under app/Services/ — keep controllers thin.';
        }

        // Detect Actions directory
        $actions = array_filter(
            $classInfos,
            fn (ClassInfo $c) => str_contains($c->filePath, '/Actions/'),
        );

        if (! empty($actions)) {
            $patterns[] = new DetectedPattern(
                name: 'Action Classes',
                description: 'Single-responsibility action classes.',
                examples: array_map(fn (ClassInfo $c) => $c->fqcn() ?? $c->filePath, array_slice($actions, 0, 5)),
            );
            $guidelines[] = 'Use Action classes for single-responsibility operations — one public method per action.';
        }

        // Detect FormRequest usage
        $formRequests = array_filter(
            $classInfos,
            fn (ClassInfo $c) => $c->parentClass === 'FormRequest',
        );

        if (! empty($formRequests)) {
            $patterns[] = new DetectedPattern(
                name: 'Form Requests',
                description: 'FormRequest classes for validation and authorization.',
                examples: array_map(fn (ClassInfo $c) => $c->fqcn() ?? $c->filePath, array_slice($formRequests, 0, 5)),
            );
            $guidelines[] = 'Use FormRequest classes for validation — define rules() and authorize() methods.';
        }

        // Detect API Resources
        $resources = array_filter(
            $classInfos,
            fn (ClassInfo $c) => $c->parentClass === 'JsonResource' || $c->parentClass === 'ResourceCollection',
        );

        if (! empty($resources)) {
            $patterns[] = new DetectedPattern(
                name: 'API Resources',
                description: 'Eloquent API Resource classes for response transformation.',
                examples: array_map(fn (ClassInfo $c) => $c->fqcn() ?? $c->filePath, array_slice($resources, 0, 5)),
            );
            $guidelines[] = 'Use API Resource classes to transform Eloquent models for JSON responses.';
        }

        // Detect Controllers
        $controllers = array_filter(
            $classInfos,
            fn (ClassInfo $c) => $c->parentClass === 'Controller'
                || str_ends_with($c->className ?? '', 'Controller'),
        );

        if (! empty($controllers)) {
            $patterns[] = new DetectedPattern(
                name: 'Controllers',
                description: 'HTTP controllers extending the base Controller.',
                examples: array_map(fn (ClassInfo $c) => $c->fqcn() ?? $c->filePath, array_slice($controllers, 0, 5)),
            );
        }

        // Detect Models
        $models = array_filter(
            $classInfos,
            fn (ClassInfo $c) => $c->parentClass === 'Model' || $c->parentClass === 'Authenticatable',
        );

        if (! empty($models)) {
            $modelTraits = [];
            foreach ($models as $model) {
                foreach ($model->traits as $trait) {
                    if (! in_array($trait, $modelTraits, true)) {
                        $modelTraits[] = $trait;
                    }
                }
            }

            $patterns[] = new DetectedPattern(
                name: 'Eloquent Models',
                description: 'Eloquent model classes'.(! empty($modelTraits) ? ' using traits: '.implode(', ', $modelTraits) : '').'.',
                examples: array_map(fn (ClassInfo $c) => $c->fqcn() ?? $c->filePath, array_slice($models, 0, 5)),
            );
            $guidelines[] = 'Eloquent models are in app/Models/ — use fillable/guarded, casts, and relationship methods.';
        }

        // Detect Repositories
        $repositories = array_filter(
            $classInfos,
            fn (ClassInfo $c) => str_contains($c->filePath, '/Repositories/'),
        );

        if (! empty($repositories)) {
            $patterns[] = new DetectedPattern(
                name: 'Repository Classes',
                description: 'Repository pattern for data access abstraction.',
                examples: array_map(fn (ClassInfo $c) => $c->fqcn() ?? $c->filePath, array_slice($repositories, 0, 5)),
            );
            $guidelines[] = 'Use Repository classes for complex database queries — keep Eloquent queries out of controllers.';
        }

        return new DetectorResult(
            key: $this->key(),
            label: $this->label(),
            patterns: $patterns,
            guidelines: $guidelines,
        );
    }
}
