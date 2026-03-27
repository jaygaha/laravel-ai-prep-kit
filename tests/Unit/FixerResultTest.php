<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\FixerResult;

test('FixerResult can be constructed with defaults', function () {
    $result = new FixerResult(
        key: 'pint',
        label: 'Pint Code Style',
        success: true,
    );

    expect($result->key)->toBe('pint')
        ->and($result->label)->toBe('Pint Code Style')
        ->and($result->success)->toBeTrue()
        ->and($result->filesChanged)->toBe(0)
        ->and($result->changes)->toBe([])
        ->and($result->errors)->toBe([])
        ->and($result->skipped)->toBeFalse()
        ->and($result->skipReason)->toBeNull();
});

test('FixerResult can be constructed with all properties', function () {
    $result = new FixerResult(
        key: 'rector',
        label: 'Rector',
        success: true,
        filesChanged: 5,
        changes: ['Fixed file A', 'Fixed file B'],
        errors: ['Warning in file C'],
        skipped: false,
    );

    expect($result->filesChanged)->toBe(5)
        ->and($result->changes)->toHaveCount(2)
        ->and($result->errors)->toHaveCount(1);
});

test('FixerResult can represent a skipped fixer', function () {
    $result = new FixerResult(
        key: 'rector',
        label: 'Rector',
        success: true,
        skipped: true,
        skipReason: 'Rector is not installed.',
    );

    expect($result->skipped)->toBeTrue()
        ->and($result->skipReason)->toBe('Rector is not installed.');
});
