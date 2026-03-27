<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Data;

class FixerResult
{
    /**
     * @param  array<string>  $changes
     * @param  array<string>  $errors
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly bool $success,
        public readonly int $filesChanged = 0,
        public readonly array $changes = [],
        public readonly array $errors = [],
        public readonly bool $skipped = false,
        public readonly ?string $skipReason = null,
    ) {}
}
