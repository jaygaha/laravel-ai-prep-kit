<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Contracts;

use JayGaha\AiPrepKit\Data\FixerResult;

interface Fixer
{
    /**
     * Unique key for this fixer (e.g. 'pint', 'larastan', 'rector', 'test_generator').
     */
    public function key(): string;

    /**
     * Human-readable label for output.
     */
    public function label(): string;

    /**
     * Run the fixer and return a result.
     */
    public function fix(string $basePath, bool $dryRun): FixerResult;
}
