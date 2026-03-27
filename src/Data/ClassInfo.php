<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Data;

class ClassInfo
{
    /**
     * @param  array<string>  $interfaces
     * @param  array<string>  $traits
     * @param  array<string>  $facadeCalls
     */
    public function __construct(
        public readonly string $filePath,
        public readonly ?string $className,
        public readonly ?string $namespace,
        public readonly ?string $parentClass = null,
        public readonly array $interfaces = [],
        public readonly array $traits = [],
        public readonly array $facadeCalls = [],
    ) {}

    public function fqcn(): ?string
    {
        if ($this->className === null) {
            return null;
        }

        if ($this->namespace === null) {
            return $this->className;
        }

        return "{$this->namespace}\\{$this->className}";
    }
}
