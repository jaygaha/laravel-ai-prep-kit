<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Data;

class RefactorSuggestion
{
    public function __construct(
        public readonly string $controllerClass,
        public readonly string $methodName,
        public readonly string $suggestedClassName,
        public readonly string $type,
        public readonly string $reason,
    ) {}
}
