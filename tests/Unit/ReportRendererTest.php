<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\AnalyzerResult;
use JayGaha\AiPrepKit\Data\AuditReport;
use JayGaha\AiPrepKit\Reports\HtmlRenderer;
use JayGaha\AiPrepKit\Reports\JsonRenderer;

function createTestReport(): AuditReport
{
    return AuditReport::fromResults(
        results: [
            new AnalyzerResult(
                key: 'typing',
                label: 'Type Coverage',
                score: 75.0,
                details: ['total_methods' => 20, 'typed_return_methods' => 15],
                suggestions: ['Add return type to Foo::bar()'],
            ),
            new AnalyzerResult(
                key: 'pint',
                label: 'Pint Adherence',
                score: 90.0,
                details: ['total_files' => 10, 'files_with_issues' => 1],
            ),
        ],
        overallScore: 82.5,
        classification: 'pass',
        basePath: '/tmp/test-project',
    );
}

test('json renderer produces valid JSON file', function () {
    $renderer = new JsonRenderer;
    $report = createTestReport();
    $outputDir = sys_get_temp_dir().'/ai-prep-test-'.uniqid();

    $filePath = $renderer->render($report, $outputDir);

    expect(file_exists($filePath))->toBeTrue()
        ->and(str_ends_with($filePath, '.json'))->toBeTrue();

    $data = json_decode(file_get_contents($filePath), true);
    expect($data)->toBeArray()
        ->and($data['overall_score'])->toBe(82.5)
        ->and($data['classification'])->toBe('pass')
        ->and($data['analyzers'])->toHaveCount(2);

    // Cleanup
    unlink($filePath);
    rmdir($outputDir);
});

test('html renderer produces HTML file with score', function () {
    $renderer = new HtmlRenderer;
    $report = createTestReport();
    $outputDir = sys_get_temp_dir().'/ai-prep-test-'.uniqid();

    $filePath = $renderer->render($report, $outputDir);

    expect(file_exists($filePath))->toBeTrue()
        ->and(str_ends_with($filePath, '.html'))->toBeTrue();

    $html = file_get_contents($filePath);
    expect($html)->toContain('82.5')
        ->and($html)->toContain('Type Coverage')
        ->and($html)->toContain('Pint Adherence')
        ->and($html)->toContain('pass');

    // Cleanup
    unlink($filePath);
    rmdir($outputDir);
});

test('audit report toArray contains all fields', function () {
    $report = createTestReport();
    $data = $report->toArray();

    expect($data)->toHaveKeys([
        'overall_score',
        'classification',
        'generated_at',
        'base_path',
        'analyzers',
        'all_suggestions',
    ])
        ->and($data['analyzers'])->toHaveCount(2)
        ->and($data['all_suggestions'])->toContain('[Type Coverage] Add return type to Foo::bar()');
});
