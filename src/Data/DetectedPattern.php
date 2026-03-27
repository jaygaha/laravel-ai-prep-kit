<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Data;

class DetectedPattern
{
    /**
     * @param  array<string>  $examples
     */
    public function __construct(
        public readonly string $name,
        public readonly string $description,
        public readonly array $examples = [],
    ) {}
}
