<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Data;

class DetectorResult
{
    /**
     * @param  array<DetectedPattern>  $patterns
     * @param  array<string>  $guidelines
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly array $patterns = [],
        public readonly array $guidelines = [],
    ) {}
}
