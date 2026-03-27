<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Data;

class ValidationRuleInfo
{
    public function __construct(
        public readonly string $field,
        public readonly string $rules,
        public readonly string $source,
    ) {}
}
