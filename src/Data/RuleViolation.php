<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Data;

class RuleViolation
{
    public function __construct(
        public readonly string $ruleKey,
        public readonly string $filePath,
        public readonly ?string $className,
        public readonly ?int $line,
        public readonly string $message,
        public readonly string $severity,
        public readonly ?string $suggestion = null,
        public readonly bool $autoFixable = false,
    ) {}
}
