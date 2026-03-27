<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Analyzers;

use JayGaha\AiPrepKit\Contracts\Analyzer;
use JayGaha\AiPrepKit\Data\AnalyzerResult;
use JayGaha\AiPrepKit\Data\RuleResult;
use JayGaha\AiPrepKit\Data\RuleViolation;
use JayGaha\AiPrepKit\Guidelines\ProjectScanner;
use JayGaha\AiPrepKit\Rules\PatternEnforcer;

class PatternEnforcerAnalyzer implements Analyzer
{
    public function __construct(
        private readonly ProjectScanner $scanner,
        private readonly PatternEnforcer $enforcer,
    ) {}

    public function key(): string
    {
        return 'pattern_enforcement';
    }

    public function label(): string
    {
        return 'Pattern Enforcement';
    }

    public function analyze(string $basePath): AnalyzerResult
    {
        /** @var array<string> $paths */
        $paths = config('ai-prep-kit.paths', ['app']);

        /** @var array<string> $exclude */
        $exclude = config('ai-prep-kit.exclude', []);

        $classInfos = $this->scanner->scan($basePath, $paths, $exclude);
        $ruleResults = $this->enforcer->enforce($basePath, $classInfos);

        $score = $this->calculateScore($ruleResults);
        $details = $this->buildDetails($ruleResults);
        $suggestions = $this->buildSuggestions($ruleResults);

        return new AnalyzerResult(
            key: $this->key(),
            label: $this->label(),
            score: $score,
            details: $details,
            suggestions: $suggestions,
        );
    }

    /**
     * Score = max(0, 100 - errors*10 - warnings*5 - infos*2)
     *
     * @param  array<RuleResult>  $ruleResults
     */
    private function calculateScore(array $ruleResults): float
    {
        $penalty = 0;

        foreach ($ruleResults as $ruleResult) {
            foreach ($ruleResult->violations as $violation) {
                $penalty += match ($violation->severity) {
                    'error' => 10,
                    'warning' => 5,
                    'info' => 2,
                    default => 0,
                };
            }
        }

        return (float) max(0, 100 - $penalty);
    }

    /**
     * @param  array<RuleResult>  $ruleResults
     * @return array<string, mixed>
     */
    private function buildDetails(array $ruleResults): array
    {
        $details = [];

        foreach ($ruleResults as $ruleResult) {
            $errors = count(array_filter(
                $ruleResult->violations,
                fn (RuleViolation $v) => $v->severity === 'error',
            ));
            $warnings = count(array_filter(
                $ruleResult->violations,
                fn (RuleViolation $v) => $v->severity === 'warning',
            ));
            $infos = count(array_filter(
                $ruleResult->violations,
                fn (RuleViolation $v) => $v->severity === 'info',
            ));

            $details[$ruleResult->key] = [
                'passed' => $ruleResult->passed(),
                'errors' => $errors,
                'warnings' => $warnings,
                'infos' => $infos,
                'total' => count($ruleResult->violations),
            ];
        }

        return $details;
    }

    /**
     * @param  array<RuleResult>  $ruleResults
     * @return array<string>
     */
    private function buildSuggestions(array $ruleResults): array
    {
        $suggestions = [];

        foreach ($ruleResults as $ruleResult) {
            foreach ($ruleResult->violations as $violation) {
                if ($violation->suggestion !== null) {
                    $suggestions[] = $violation->suggestion;
                }
            }
        }

        return array_slice(array_unique($suggestions), 0, 10);
    }
}
