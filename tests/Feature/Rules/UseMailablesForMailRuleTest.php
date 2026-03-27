<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\RuleViolation;
use JayGaha\AiPrepKit\Guidelines\ProjectScanner;
use JayGaha\AiPrepKit\Rules\UseMailablesForMailRule;

test('UseMailablesForMailRule detects Mail::raw() usage', function () {
    $rule = new UseMailablesForMailRule;
    $scanner = new ProjectScanner;

    $classInfo = $scanner->analyzeFile(__DIR__.'/../../Fixtures/Rules/DirectMailUsageController.php');

    $result = $rule->evaluate(sys_get_temp_dir(), [$classInfo]);

    expect($result->passed())->toBeFalse();

    $rawViolation = collect($result->violations)->first(fn ($v) => str_contains($v->message, 'Mail::raw()'));
    expect($rawViolation)->not->toBeNull()
        ->and($rawViolation->severity)->toBe('error')
        ->and($rawViolation->autoFixable)->toBeTrue();
});

test('UseMailablesForMailRule detects Mail::send() usage', function () {
    $rule = new UseMailablesForMailRule;
    $scanner = new ProjectScanner;

    $classInfo = $scanner->analyzeFile(__DIR__.'/../../Fixtures/Rules/DirectMailUsageController.php');

    $result = $rule->evaluate(sys_get_temp_dir(), [$classInfo]);

    $sendViolation = collect($result->violations)->first(fn ($v) => str_contains($v->message, 'Mail::send()'));
    expect($sendViolation)->not->toBeNull();
});

test('UseMailablesForMailRule passes for proper Mailable usage', function () {
    $rule = new UseMailablesForMailRule;
    $scanner = new ProjectScanner;

    $classInfo = $scanner->analyzeFile(__DIR__.'/../../Fixtures/Rules/ProperMailableUsage.php');

    $result = $rule->evaluate(sys_get_temp_dir(), [$classInfo]);

    expect($result->passed())->toBeTrue();
});

test('UseMailablesForMailRule auto-fix generates Mailable scaffold', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir, 0755, true);

    $rule = new UseMailablesForMailRule;

    $violations = [
        new RuleViolation(
            ruleKey: 'use_mailables_for_mail',
            filePath: '/app/Http/Controllers/NotifyController.php',
            className: 'NotifyController',
            line: 10,
            message: 'Direct Mail::raw() call found in NotifyController.',
            severity: 'error',
            autoFixable: true,
        ),
    ];

    $result = $rule->fix($tmpDir, $violations, false);

    expect($result->success)->toBeTrue()
        ->and($result->filesChanged)->toBe(1)
        ->and(file_exists($tmpDir.'/app/Mail/NotifyMailable.php'))->toBeTrue();

    $content = file_get_contents($tmpDir.'/app/Mail/NotifyMailable.php');
    expect($content)->toContain('extends Mailable')
        ->and($content)->toContain('declare(strict_types=1)');

    exec("rm -rf {$tmpDir}");
});

test('UseMailablesForMailRule dry-run does not create files', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir, 0755, true);

    $rule = new UseMailablesForMailRule;

    $violations = [
        new RuleViolation(
            ruleKey: 'use_mailables_for_mail',
            filePath: '/app/Http/Controllers/NotifyController.php',
            className: 'NotifyController',
            line: 10,
            message: 'Direct Mail::raw() call found in NotifyController.',
            severity: 'error',
            autoFixable: true,
        ),
    ];

    $result = $rule->fix($tmpDir, $violations, true);

    expect($result->success)->toBeTrue()
        ->and($result->filesChanged)->toBe(0);

    exec("rm -rf {$tmpDir}");
});
