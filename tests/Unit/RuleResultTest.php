<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\RuleResult;
use JayGaha\AiPrepKit\Data\RuleViolation;

test('RuleResult can be constructed with defaults', function () {
    $result = new RuleResult(
        key: 'test_rule',
        label: 'Test Rule',
    );

    expect($result->key)->toBe('test_rule')
        ->and($result->label)->toBe('Test Rule')
        ->and($result->violations)->toBe([]);
});

test('RuleResult passed() returns true when no violations', function () {
    $result = new RuleResult(
        key: 'test_rule',
        label: 'Test Rule',
        violations: [],
    );

    expect($result->passed())->toBeTrue();
});

test('RuleResult passed() returns false when violations exist', function () {
    $result = new RuleResult(
        key: 'test_rule',
        label: 'Test Rule',
        violations: [
            new RuleViolation(
                ruleKey: 'test_rule',
                filePath: '/some/file.php',
                className: 'SomeClass',
                line: 10,
                message: 'Something is wrong.',
                severity: 'error',
            ),
        ],
    );

    expect($result->passed())->toBeFalse()
        ->and($result->violations)->toHaveCount(1);
});
