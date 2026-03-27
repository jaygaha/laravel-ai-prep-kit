<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Reports;

use JayGaha\AiPrepKit\Contracts\ReportRenderer;
use JayGaha\AiPrepKit\Data\AuditReport;

class JsonRenderer implements ReportRenderer
{
    public function render(AuditReport $report, string $outputPath): string
    {
        $filePath = rtrim($outputPath, '/').'/'.$this->filename();
        $directory = dirname($filePath);

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $json = json_encode($report->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        file_put_contents($filePath, $json);

        return $filePath;
    }

    public function extension(): string
    {
        return 'json';
    }

    protected function filename(): string
    {
        return 'ai-prep-report.json';
    }
}
