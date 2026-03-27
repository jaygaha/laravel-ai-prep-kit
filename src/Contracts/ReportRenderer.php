<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Contracts;

use JayGaha\AiPrepKit\Data\AuditReport;

interface ReportRenderer
{
    /**
     * Render the audit report and return the output path or content.
     */
    public function render(AuditReport $report, string $outputPath): string;

    /**
     * The file extension this renderer produces.
     */
    public function extension(): string;
}
