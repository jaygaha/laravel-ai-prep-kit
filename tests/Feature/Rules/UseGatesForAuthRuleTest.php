<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\ClassInfo;
use JayGaha\AiPrepKit\Data\RuleViolation;
use JayGaha\AiPrepKit\Guidelines\ProjectScanner;
use JayGaha\AiPrepKit\Rules\UseGatesForAuthRule;

test('UseGatesForAuthRule detects inline auth checks', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir.'/app/Http/Controllers', 0755, true);

    copy(
        __DIR__.'/../../Fixtures/Rules/InlineAuthController.php',
        $tmpDir.'/app/Http/Controllers/InlineAuthController.php',
    );

    $rule = new UseGatesForAuthRule;
    $scanner = new ProjectScanner;

    $classInfo = $scanner->analyzeFile($tmpDir.'/app/Http/Controllers/InlineAuthController.php');

    $result = $rule->evaluate(sys_get_temp_dir(), [$classInfo]);

    $inlineViolations = collect($result->violations)->filter(fn ($v) => str_contains($v->message, 'Inline auth check'));
    expect($inlineViolations)->not->toBeEmpty()
        ->and($inlineViolations->first()->severity)->toBe('warning');

    exec("rm -rf {$tmpDir}");
});

test('UseGatesForAuthRule detects models without policies', function () {
    $rule = new UseGatesForAuthRule;

    $model = new ClassInfo(
        filePath: '/app/Models/Post.php',
        className: 'Post',
        namespace: 'App\\Models',
        parentClass: 'Model',
    );

    $result = $rule->evaluate(sys_get_temp_dir(), [$model]);

    $policyViolation = collect($result->violations)->first(fn ($v) => str_contains($v->message, 'no corresponding Policy'));
    expect($policyViolation)->not->toBeNull()
        ->and($policyViolation->severity)->toBe('info')
        ->and($policyViolation->autoFixable)->toBeTrue();
});

test('UseGatesForAuthRule passes when model has corresponding policy', function () {
    $rule = new UseGatesForAuthRule;

    $model = new ClassInfo(
        filePath: '/app/Models/Post.php',
        className: 'Post',
        namespace: 'App\\Models',
        parentClass: 'Model',
    );

    $policy = new ClassInfo(
        filePath: '/app/Policies/PostPolicy.php',
        className: 'PostPolicy',
        namespace: 'App\\Policies',
    );

    $result = $rule->evaluate(sys_get_temp_dir(), [$model, $policy]);

    $policyViolation = collect($result->violations)->first(fn ($v) => str_contains($v->message, 'no corresponding Policy'));
    expect($policyViolation)->toBeNull();
});

test('UseGatesForAuthRule auto-fix generates Policy scaffold', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir, 0755, true);

    $rule = new UseGatesForAuthRule;

    $violations = [
        new RuleViolation(
            ruleKey: 'use_gates_for_auth',
            filePath: '/app/Models/Order.php',
            className: 'Order',
            line: null,
            message: 'Model Order has no corresponding Policy class.',
            severity: 'info',
            autoFixable: true,
        ),
    ];

    $result = $rule->fix($tmpDir, $violations, false);

    expect($result->success)->toBeTrue()
        ->and($result->filesChanged)->toBe(1)
        ->and(file_exists($tmpDir.'/app/Policies/OrderPolicy.php'))->toBeTrue();

    $content = file_get_contents($tmpDir.'/app/Policies/OrderPolicy.php');
    expect($content)->toContain('OrderPolicy')
        ->and($content)->toContain('declare(strict_types=1)');

    exec("rm -rf {$tmpDir}");
});

test('UseGatesForAuthRule dry-run does not create files', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir, 0755, true);

    $rule = new UseGatesForAuthRule;

    $violations = [
        new RuleViolation(
            ruleKey: 'use_gates_for_auth',
            filePath: '/app/Models/Order.php',
            className: 'Order',
            line: null,
            message: 'Model Order has no corresponding Policy class.',
            severity: 'info',
            autoFixable: true,
        ),
    ];

    $result = $rule->fix($tmpDir, $violations, true);

    expect($result->success)->toBeTrue()
        ->and($result->filesChanged)->toBe(0);

    exec("rm -rf {$tmpDir}");
});
