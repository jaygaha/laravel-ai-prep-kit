<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Data;

class ControllerInspection
{
    /**
     * @param  array<ControllerMethodInfo>  $methods
     */
    public function __construct(
        public readonly string $filePath,
        public readonly ?string $className,
        public readonly ?string $namespace,
        public readonly array $methods,
    ) {}

    /**
     * @return array<ControllerMethodInfo>
     */
    public function methodsNeedingFormRequest(): array
    {
        return array_values(array_filter(
            $this->methods,
            fn (ControllerMethodInfo $m) => $m->needsFormRequest(),
        ));
    }

    /**
     * @return array<ControllerMethodInfo>
     */
    public function bloatedMethods(int $lineThreshold = 20, int $complexityThreshold = 5): array
    {
        return array_values(array_filter(
            $this->methods,
            fn (ControllerMethodInfo $m) => $m->isBloated($lineThreshold, $complexityThreshold),
        ));
    }
}
