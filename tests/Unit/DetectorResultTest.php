<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\DetectedPattern;
use JayGaha\AiPrepKit\Data\DetectorResult;

test('DetectorResult can be constructed with defaults', function () {
    $result = new DetectorResult(
        key: 'queue',
        label: 'Queue Handling',
    );

    expect($result->key)->toBe('queue')
        ->and($result->label)->toBe('Queue Handling')
        ->and($result->patterns)->toBe([])
        ->and($result->guidelines)->toBe([]);
});

test('DetectorResult can be constructed with patterns and guidelines', function () {
    $pattern = new DetectedPattern(
        name: 'Queueable Jobs',
        description: 'Jobs implementing ShouldQueue.',
        examples: ['App\Jobs\SendEmail'],
    );

    $result = new DetectorResult(
        key: 'queue',
        label: 'Queue Handling',
        patterns: [$pattern],
        guidelines: ['Use ShouldQueue on all jobs.'],
    );

    expect($result->patterns)->toHaveCount(1)
        ->and($result->patterns[0]->name)->toBe('Queueable Jobs')
        ->and($result->patterns[0]->examples)->toBe(['App\Jobs\SendEmail'])
        ->and($result->guidelines)->toHaveCount(1)
        ->and($result->guidelines[0])->toBe('Use ShouldQueue on all jobs.');
});

test('DetectedPattern can be constructed with defaults', function () {
    $pattern = new DetectedPattern(
        name: 'Test',
        description: 'A test pattern.',
    );

    expect($pattern->name)->toBe('Test')
        ->and($pattern->description)->toBe('A test pattern.')
        ->and($pattern->examples)->toBe([]);
});
