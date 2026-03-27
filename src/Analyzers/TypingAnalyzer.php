<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Analyzers;

use JayGaha\AiPrepKit\Contracts\Analyzer;
use JayGaha\AiPrepKit\Data\AnalyzerResult;
use JayGaha\AiPrepKit\Data\FileAnalysis;

class TypingAnalyzer implements Analyzer
{
    public function __construct(
        private readonly CodeScanner $scanner,
    ) {}

    public function key(): string
    {
        return 'typing';
    }

    public function label(): string
    {
        return 'Type Coverage';
    }

    public function analyze(string $basePath): AnalyzerResult
    {
        /** @var array<string> $paths */
        $paths = config('ai-prep-kit.paths', ['app']);
        /** @var array<string> $exclude */
        $exclude = config('ai-prep-kit.exclude', []);

        $files = $this->scanner->scan($basePath, $paths, $exclude);

        return $this->calculateScore($files);
    }

    /**
     * @param  array<FileAnalysis>  $files
     */
    public function calculateScore(array $files): AnalyzerResult
    {
        $totalMethods = 0;
        $typedReturnMethods = 0;
        $typedParamMethods = 0;
        $suggestions = [];

        foreach ($files as $file) {
            $totalMethods += $file->totalMethods();
            $typedReturnMethods += $file->typedReturnMethods();
            $typedParamMethods += $file->fullyTypedParameterMethods();

            foreach ($file->methods as $method) {
                if (! $method->hasReturnType) {
                    $className = $file->className ?? basename($file->filePath);
                    $suggestions[] = "Add return type to {$className}::{$method->name}() (line {$method->lineNumber})";
                }

                if (! $method->allParametersTyped && $method->parameterCount > 0) {
                    $className = $file->className ?? basename($file->filePath);
                    $untyped = $method->parameterCount - $method->typedParameterCount;
                    $suggestions[] = "Add type hints to {$untyped} parameter(s) in {$className}::{$method->name}() (line {$method->lineNumber})";
                }
            }
        }

        if ($totalMethods === 0) {
            return new AnalyzerResult(
                key: $this->key(),
                label: $this->label(),
                score: 100.0,
                details: [
                    'total_methods' => 0,
                    'return_type_coverage' => 100.0,
                    'parameter_type_coverage' => 100.0,
                    'files_scanned' => count($files),
                ],
            );
        }

        $returnCoverage = ($typedReturnMethods / $totalMethods) * 100;
        $paramCoverage = ($typedParamMethods / $totalMethods) * 100;

        // Weighted: 60% return types, 40% parameter types
        $score = ($returnCoverage * 0.6) + ($paramCoverage * 0.4);

        return new AnalyzerResult(
            key: $this->key(),
            label: $this->label(),
            score: round($score, 2),
            details: [
                'total_methods' => $totalMethods,
                'typed_return_methods' => $typedReturnMethods,
                'typed_param_methods' => $typedParamMethods,
                'return_type_coverage' => round($returnCoverage, 2),
                'parameter_type_coverage' => round($paramCoverage, 2),
                'files_scanned' => count($files),
            ],
            suggestions: array_slice($suggestions, 0, 20), // Cap at 20
        );
    }
}
