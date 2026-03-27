<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Data;

class AuditReport
{
    /**
     * @param  array<AnalyzerResult>  $results
     * @param  array<string>  $allSuggestions
     */
    public function __construct(
        public readonly float $overallScore,
        public readonly string $classification,
        public readonly array $results,
        public readonly array $allSuggestions,
        public readonly string $generatedAt,
        public readonly string $basePath,
    ) {}

    /**
     * @param  array<AnalyzerResult>  $results
     */
    public static function fromResults(
        array $results,
        float $overallScore,
        string $classification,
        string $basePath,
    ): self {
        $allSuggestions = [];
        foreach ($results as $result) {
            foreach ($result->suggestions as $suggestion) {
                $allSuggestions[] = "[{$result->label}] {$suggestion}";
            }
        }

        return new self(
            overallScore: $overallScore,
            classification: $classification,
            results: $results,
            allSuggestions: $allSuggestions,
            generatedAt: now()->toIso8601String(),
            basePath: $basePath,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'overall_score' => $this->overallScore,
            'classification' => $this->classification,
            'generated_at' => $this->generatedAt,
            'base_path' => $this->basePath,
            'analyzers' => array_map(fn (AnalyzerResult $r) => [
                'key' => $r->key,
                'label' => $r->label,
                'score' => $r->score,
                'details' => $r->details,
                'suggestions' => $r->suggestions,
            ], $this->results),
            'all_suggestions' => $this->allSuggestions,
        ];
    }
}
