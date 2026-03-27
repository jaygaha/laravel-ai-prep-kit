<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\RuleViolation;

test('RuleViolation can be constructed with all properties', function () {
    $violation = new RuleViolation(
        ruleKey: 'use_mailables_for_mail',
        filePath: '/app/Http/Controllers/MailController.php',
        className: 'MailController',
        line: 15,
        message: 'Direct Mail::raw() call found.',
        severity: 'error',
        suggestion: 'Use a Mailable class instead.',
        autoFixable: true,
    );

    expect($violation->ruleKey)->toBe('use_mailables_for_mail')
        ->and($violation->filePath)->toBe('/app/Http/Controllers/MailController.php')
        ->and($violation->className)->toBe('MailController')
        ->and($violation->line)->toBe(15)
        ->and($violation->message)->toBe('Direct Mail::raw() call found.')
        ->and($violation->severity)->toBe('error')
        ->and($violation->suggestion)->toBe('Use a Mailable class instead.')
        ->and($violation->autoFixable)->toBeTrue();
});

test('RuleViolation defaults are correct', function () {
    $violation = new RuleViolation(
        ruleKey: 'test_rule',
        filePath: '/some/file.php',
        className: null,
        line: null,
        message: 'Some violation.',
        severity: 'warning',
    );

    expect($violation->className)->toBeNull()
        ->and($violation->line)->toBeNull()
        ->and($violation->suggestion)->toBeNull()
        ->and($violation->autoFixable)->toBeFalse();
});

test('RuleViolation supports all severity levels', function () {
    $error = new RuleViolation(
        ruleKey: 'r', filePath: '/f', className: null, line: null,
        message: 'error', severity: 'error',
    );
    $warning = new RuleViolation(
        ruleKey: 'r', filePath: '/f', className: null, line: null,
        message: 'warning', severity: 'warning',
    );
    $info = new RuleViolation(
        ruleKey: 'r', filePath: '/f', className: null, line: null,
        message: 'info', severity: 'info',
    );

    expect($error->severity)->toBe('error')
        ->and($warning->severity)->toBe('warning')
        ->and($info->severity)->toBe('info');
});
