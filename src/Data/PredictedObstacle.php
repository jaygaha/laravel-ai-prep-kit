<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Data;

class PredictedObstacle
{
    /**
     * @param  'error'|'warning'|'info'  $severity
     */
    public function __construct(
        public readonly string $severity,
        public readonly string $description,
        public readonly ?string $suggestion = null,
    ) {}
}
