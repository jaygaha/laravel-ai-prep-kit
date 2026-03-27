<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Data;

class RuleResult
{
    /**
     * @param  array<RuleViolation>  $violations
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly array $violations = [],
    ) {}

    public function passed(): bool
    {
        return empty($this->violations);
    }
}
