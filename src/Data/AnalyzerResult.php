<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Data;

class AnalyzerResult
{
    /**
     * @param  array<string, mixed>  $details
     * @param  array<string>  $suggestions
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly float $score,
        public readonly array $details = [],
        public readonly array $suggestions = [],
    ) {}
}
