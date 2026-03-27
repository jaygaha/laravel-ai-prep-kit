<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Contracts;

use JayGaha\AiPrepKit\Data\ClassInfo;
use JayGaha\AiPrepKit\Data\FixerResult;
use JayGaha\AiPrepKit\Data\RuleResult;
use JayGaha\AiPrepKit\Data\RuleViolation;

interface Rule
{
    public function key(): string;

    public function label(): string;

    /**
     * Evaluate the rule against scanned classes.
     *
     * @param  array<ClassInfo>  $classInfos
     */
    public function evaluate(string $basePath, array $classInfos): RuleResult;

    public function canAutoFix(): bool;

    /**
     * Auto-fix violations by generating scaffold files.
     *
     * @param  array<RuleViolation>  $violations
     */
    public function fix(string $basePath, array $violations, bool $dryRun): FixerResult;
}
