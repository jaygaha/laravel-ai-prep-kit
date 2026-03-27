<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Data;

class PredictedAction
{
    /**
     * @param  'create_file'|'modify_file'|'add_method'|'add_route'  $type
     * @param  'high'|'medium'|'low'  $confidence
     */
    public function __construct(
        public readonly string $type,
        public readonly string $description,
        public readonly ?string $filePath = null,
        public readonly string $confidence = 'medium',
    ) {}
}
