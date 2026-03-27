<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\FixerResult;
use JayGaha\AiPrepKit\Data\FixReport;

test('FixReport::fromResults aggregates successful results', function () {
    $results = [
        new FixerResult(key: 'pint', label: 'Pint', success: true, filesChanged: 3, changes: ['Fixed A', 'Fixed B', 'Fixed C']),
        new FixerResult(key: 'larastan', label: 'Larastan', success: true, filesChanged: 0, changes: ['No errors']),
    ];

    $report = FixReport::fromResults($results);

    expect($report->fixersRun)->toBe(2)
        ->and($report->fixersSkipped)->toBe(0)
        ->and($report->fixersFailed)->toBe(0)
        ->and($report->totalFilesChanged)->toBe(3)
        ->and($report->allChanges)->toHaveCount(4)
        ->and($report->allErrors)->toBeEmpty()
        ->and($report->generatedAt)->not->toBeEmpty();
});

test('FixReport::fromResults handles skipped fixers', function () {
    $results = [
        new FixerResult(key: 'pint', label: 'Pint', success: true, filesChanged: 2, changes: ['Fixed A', 'Fixed B']),
        new FixerResult(key: 'rector', label: 'Rector', success: true, skipped: true, skipReason: 'Not installed'),
    ];

    $report = FixReport::fromResults($results);

    expect($report->fixersRun)->toBe(1)
        ->and($report->fixersSkipped)->toBe(1)
        ->and($report->totalFilesChanged)->toBe(2);
});

test('FixReport::fromResults handles failed fixers', function () {
    $results = [
        new FixerResult(key: 'pint', label: 'Pint', success: false, errors: ['Binary not found']),
        new FixerResult(key: 'larastan', label: 'Larastan', success: true, filesChanged: 0),
    ];

    $report = FixReport::fromResults($results);

    expect($report->fixersRun)->toBe(2)
        ->and($report->fixersFailed)->toBe(1)
        ->and($report->allErrors)->toHaveCount(1)
        ->and($report->allErrors[0])->toContain('[Pint]');
});

test('FixReport::fromResults handles mixed results', function () {
    $results = [
        new FixerResult(key: 'pint', label: 'Pint', success: true, filesChanged: 5, changes: ['Fixed 5 files']),
        new FixerResult(key: 'larastan', label: 'Larastan', success: false, errors: ['Analysis failed']),
        new FixerResult(key: 'rector', label: 'Rector', success: true, skipped: true, skipReason: 'Not installed'),
        new FixerResult(key: 'test_generator', label: 'Tests', success: true, filesChanged: 3, changes: ['Created 3 tests']),
    ];

    $report = FixReport::fromResults($results);

    expect($report->fixersRun)->toBe(3)
        ->and($report->fixersSkipped)->toBe(1)
        ->and($report->fixersFailed)->toBe(1)
        ->and($report->totalFilesChanged)->toBe(8)
        ->and($report->allChanges)->toHaveCount(2)
        ->and($report->allErrors)->toHaveCount(1);
});
