<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\ClassInfo;
use JayGaha\AiPrepKit\Guidelines\ProjectScanner;
use JayGaha\AiPrepKit\Rules\PatternEnforcer;
use JayGaha\AiPrepKit\Rules\UseGatesForAuthRule;
use JayGaha\AiPrepKit\Rules\UseHorizonForQueuesRule;
use JayGaha\AiPrepKit\Rules\UseMailablesForMailRule;

test('PatternEnforcer aggregates results from all rules', function () {
    $enforcer = new PatternEnforcer;
    $enforcer->addRule(new UseHorizonForQueuesRule);
    $enforcer->addRule(new UseMailablesForMailRule);
    $enforcer->addRule(new UseGatesForAuthRule);

    $scanner = new ProjectScanner;
    $classInfo = $scanner->analyzeFile(__DIR__.'/../../Fixtures/Rules/DirectMailUsageController.php');

    $results = $enforcer->enforce(sys_get_temp_dir(), [$classInfo]);

    expect($results)->toHaveCount(3);

    $mailResult = collect($results)->firstWhere('key', 'use_mailables_for_mail');
    expect($mailResult)->not->toBeNull()
        ->and($mailResult->passed())->toBeFalse();
});

test('PatternEnforcer respects config toggles', function () {
    config()->set('ai-prep-kit.rules.use_mailables_for_mail', false);

    $enforcer = new PatternEnforcer;
    $enforcer->addRule(new UseMailablesForMailRule);

    $scanner = new ProjectScanner;
    $classInfo = $scanner->analyzeFile(__DIR__.'/../../Fixtures/Rules/DirectMailUsageController.php');

    $results = $enforcer->enforce(sys_get_temp_dir(), [$classInfo]);

    expect($results)->toBeEmpty();
});

test('PatternEnforcer fix mode generates scaffolds', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir, 0755, true);

    $enforcer = new PatternEnforcer;
    $enforcer->addRule(new UseGatesForAuthRule);

    $classInfos = [
        new ClassInfo(
            filePath: '/app/Models/Article.php',
            className: 'Article',
            namespace: 'App\\Models',
            parentClass: 'Model',
        ),
    ];

    $result = $enforcer->fix($tmpDir, $classInfos, false);

    expect($result->success)->toBeTrue()
        ->and($result->filesChanged)->toBeGreaterThanOrEqual(1);

    exec("rm -rf {$tmpDir}");
});

test('PatternEnforcer fix dry-run creates no files', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir, 0755, true);

    $enforcer = new PatternEnforcer;
    $enforcer->addRule(new UseGatesForAuthRule);

    $classInfos = [
        new ClassInfo(
            filePath: '/app/Models/Article.php',
            className: 'Article',
            namespace: 'App\\Models',
            parentClass: 'Model',
        ),
    ];

    $result = $enforcer->fix($tmpDir, $classInfos, true);

    expect($result->success)->toBeTrue()
        ->and($result->filesChanged)->toBe(0);

    exec("rm -rf {$tmpDir}");
});

test('PatternEnforcer reports non-fixable violations as manual changes', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir.'/app/Http/Controllers', 0755, true);

    copy(
        __DIR__.'/../../Fixtures/Rules/InlineAuthController.php',
        $tmpDir.'/app/Http/Controllers/InlineAuthController.php',
    );

    $enforcer = new PatternEnforcer;
    $enforcer->addRule(new UseGatesForAuthRule);

    $scanner = new ProjectScanner;
    $classInfo = $scanner->analyzeFile($tmpDir.'/app/Http/Controllers/InlineAuthController.php');

    $result = $enforcer->fix($tmpDir, [$classInfo], false);

    $manualChanges = collect($result->changes)->filter(fn ($c) => str_starts_with($c, '[manual]'));
    expect($manualChanges)->not->toBeEmpty();

    exec("rm -rf {$tmpDir}");
});
