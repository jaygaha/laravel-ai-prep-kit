<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Contracts;

use JayGaha\AiPrepKit\Data\ClassInfo;
use JayGaha\AiPrepKit\Data\DetectorResult;

interface Detector
{
    /**
     * Unique key for this detector (e.g. 'queue', 'mail', 'auth').
     */
    public function key(): string;

    /**
     * Human-readable label for the output section.
     */
    public function label(): string;

    /**
     * Detect patterns in the project and return structured results.
     *
     * @param  array<ClassInfo>  $classInfos
     */
    public function detect(string $basePath, array $classInfos): DetectorResult;
}
