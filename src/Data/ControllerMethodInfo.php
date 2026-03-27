<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Data;

class ControllerMethodInfo
{
    /**
     * @param  array<ValidationRuleInfo>  $inferredRules
     */
    public function __construct(
        public readonly string $methodName,
        public readonly int $lineNumber,
        public readonly int $lineCount,
        public readonly bool $usesRawRequest,
        public readonly bool $hasFormRequest,
        public readonly int $complexityScore,
        public readonly int $eloquentCallCount,
        public readonly int $validationCallCount,
        public readonly array $inferredRules = [],
        public readonly bool $isInvokable = false,
    ) {}

    public function isBloated(int $lineThreshold = 20, int $complexityThreshold = 5): bool
    {
        return $this->lineCount > $lineThreshold || $this->complexityScore > $complexityThreshold;
    }

    public function needsFormRequest(): bool
    {
        return $this->usesRawRequest && ($this->validationCallCount > 0 || ! empty($this->inferredRules));
    }
}
