<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Data;

class GitGuardResult
{
    public function __construct(
        public readonly bool $safe,
        public readonly bool $blocked = false,
        public readonly ?string $warning = null,
    ) {}
}
