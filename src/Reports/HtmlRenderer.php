<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Reports;

use JayGaha\AiPrepKit\Contracts\ReportRenderer;
use JayGaha\AiPrepKit\Data\AnalyzerResult;
use JayGaha\AiPrepKit\Data\AuditReport;

class HtmlRenderer implements ReportRenderer
{
    public function render(AuditReport $report, string $outputPath): string
    {
        $filePath = rtrim($outputPath, '/').'/'.$this->filename();
        $directory = dirname($filePath);

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $html = $this->buildHtml($report);
        file_put_contents($filePath, $html);

        return $filePath;
    }

    public function extension(): string
    {
        return 'html';
    }

    protected function filename(): string
    {
        return 'ai-prep-report.html';
    }

    protected function buildHtml(AuditReport $report): string
    {
        $scoreColor = match ($report->classification) {
            'pass' => '#22c55e',
            'warn' => '#f59e0b',
            default => '#ef4444',
        };

        $escapedScore = htmlspecialchars((string) $report->overallScore, ENT_QUOTES, 'UTF-8');
        $escapedClassification = htmlspecialchars($report->classification, ENT_QUOTES, 'UTF-8');
        $escapedGeneratedAt = htmlspecialchars($report->generatedAt, ENT_QUOTES, 'UTF-8');
        $escapedBasePath = htmlspecialchars($report->basePath, ENT_QUOTES, 'UTF-8');

        $analyzersHtml = implode("\n", array_map(
            $this->renderAnalyzerCard(...),
            $report->results,
        ));

        $suggestionsHtml = empty($report->allSuggestions)
            ? '<p>No suggestions — your codebase is AI-ready!</p>'
            : '<ul>'.implode('', array_map(
                fn (string $s) => '<li>'.htmlspecialchars($s, ENT_QUOTES, 'UTF-8').'</li>',
                array_slice($report->allSuggestions, 0, 30),
            )).'</ul>';

        return <<<HTML
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>AI Prep Kit - Readiness Report</title>
            <style>
                * { margin: 0; padding: 0; box-sizing: border-box; }
                body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f8fafc; color: #1e293b; padding: 2rem; }
                .container { max-width: 900px; margin: 0 auto; }
                h1 { font-size: 1.5rem; margin-bottom: 1.5rem; }
                .score-hero { text-align: center; padding: 2rem; background: white; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 2rem; }
                .score-number { font-size: 4rem; font-weight: 700; color: {$scoreColor}; }
                .score-label { font-size: 1rem; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em; }
                .classification { display: inline-block; padding: 0.25rem 0.75rem; border-radius: 999px; font-size: 0.875rem; font-weight: 600; background: {$scoreColor}20; color: {$scoreColor}; margin-top: 0.5rem; }
                .card { background: white; border-radius: 8px; padding: 1.5rem; margin-bottom: 1rem; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
                .card h3 { font-size: 1rem; margin-bottom: 0.5rem; }
                .card .score { font-size: 1.5rem; font-weight: 700; }
                .meter { height: 8px; background: #e2e8f0; border-radius: 4px; overflow: hidden; margin: 0.5rem 0; }
                .meter-fill { height: 100%; border-radius: 4px; transition: width 0.3s; }
                .suggestions { margin-top: 2rem; }
                .suggestions h2 { font-size: 1.25rem; margin-bottom: 1rem; }
                .suggestions ul { padding-left: 1.5rem; }
                .suggestions li { margin-bottom: 0.5rem; font-size: 0.875rem; color: #475569; }
                .meta { margin-top: 2rem; font-size: 0.75rem; color: #94a3b8; text-align: center; }
            </style>
        </head>
        <body>
            <div class="container">
                <h1>AI Prep Kit — Readiness Report</h1>
                <div class="score-hero">
                    <div class="score-label">Overall Readiness Score</div>
                    <div class="score-number">{$escapedScore}</div>
                    <div class="classification">{$escapedClassification}</div>
                </div>
                {$analyzersHtml}
                <div class="suggestions card">
                    <h2>Suggestions</h2>
                    {$suggestionsHtml}
                </div>
                <div class="meta">
                    Generated at {$escapedGeneratedAt} | Path: {$escapedBasePath}
                </div>
            </div>
        </body>
        </html>
        HTML;
    }

    protected function renderAnalyzerCard(AnalyzerResult $result): string
    {
        $color = match (true) {
            $result->score >= 80 => '#22c55e',
            $result->score >= 50 => '#f59e0b',
            default => '#ef4444',
        };

        $detailsHtml = '';
        foreach ($result->details as $key => $value) {
            $label = htmlspecialchars(ucwords(str_replace('_', ' ', $key)), ENT_QUOTES, 'UTF-8');
            $val = is_bool($value) ? ($value ? 'Yes' : 'No') : (is_array($value) ? htmlspecialchars((string) json_encode($value), ENT_QUOTES, 'UTF-8') : htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'));
            $detailsHtml .= "<span style='margin-right:1rem;font-size:0.875rem;color:#64748b;'>{$label}: <strong>{$val}</strong></span>";
        }

        return <<<HTML
        <div class="card">
            <h3>{$result->label}</h3>
            <div class="score" style="color:{$color}">{$result->score}/100</div>
            <div class="meter"><div class="meter-fill" style="width:{$result->score}%;background:{$color};"></div></div>
            <div>{$detailsHtml}</div>
        </div>
        HTML;
    }
}
