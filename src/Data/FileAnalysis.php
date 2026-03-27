<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Data;

class FileAnalysis
{
    /**
     * @param  array<MethodAnalysis>  $methods
     */
    public function __construct(
        public readonly string $filePath,
        public readonly ?string $className,
        public readonly ?string $namespace,
        public readonly array $methods = [],
    ) {}

    public function totalMethods(): int
    {
        return count($this->methods);
    }

    public function typedReturnMethods(): int
    {
        return count(array_filter($this->methods, fn (MethodAnalysis $m) => $m->hasReturnType));
    }

    public function fullyTypedParameterMethods(): int
    {
        return count(array_filter($this->methods, fn (MethodAnalysis $m) => $m->allParametersTyped));
    }
}
