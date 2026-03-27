<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Data;

class MethodAnalysis
{
    public function __construct(
        public readonly string $name,
        public readonly bool $hasReturnType,
        public readonly int $parameterCount,
        public readonly int $typedParameterCount,
        public readonly bool $allParametersTyped,
        public readonly int $lineNumber,
    ) {}
}
