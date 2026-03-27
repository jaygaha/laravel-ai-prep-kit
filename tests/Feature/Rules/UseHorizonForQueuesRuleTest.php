<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\RuleViolation;
use JayGaha\AiPrepKit\Guidelines\ProjectScanner;
use JayGaha\AiPrepKit\Rules\UseHorizonForQueuesRule;

test('UseHorizonForQueuesRule detects Job without ShouldQueue', function () {
    $rule = new UseHorizonForQueuesRule;
    $scanner = new ProjectScanner;

    $classInfo = $scanner->analyzeFile(__DIR__.'/../../Fixtures/Rules/BareQueueJob.php');

    $result = $rule->evaluate(sys_get_temp_dir(), [$classInfo]);

    expect($result->passed())->toBeFalse()
        ->and($result->violations)->not->toBeEmpty();

    $jobViolation = collect($result->violations)->first(fn ($v) => str_contains($v->message, 'does not implement ShouldQueue'));
    expect($jobViolation)->not->toBeNull()
        ->and($jobViolation->severity)->toBe('error')
        ->and($jobViolation->autoFixable)->toBeTrue();
});

test('UseHorizonForQueuesRule detects direct Queue::push() calls', function () {
    $rule = new UseHorizonForQueuesRule;
    $scanner = new ProjectScanner;

    $classInfo = $scanner->analyzeFile(__DIR__.'/../../Fixtures/Rules/DirectQueuePushService.php');

    $result = $rule->evaluate(sys_get_temp_dir(), [$classInfo]);

    expect($result->passed())->toBeFalse();

    $pushViolation = collect($result->violations)->first(fn ($v) => str_contains($v->message, 'Queue::push()'));
    expect($pushViolation)->not->toBeNull()
        ->and($pushViolation->severity)->toBe('warning');
});

test('UseHorizonForQueuesRule passes for proper ShouldQueue job', function () {
    $rule = new UseHorizonForQueuesRule;
    $scanner = new ProjectScanner;

    $classInfo = $scanner->analyzeFile(__DIR__.'/../../Fixtures/Rules/ProperQueueJob.php');

    $result = $rule->evaluate(sys_get_temp_dir(), [$classInfo]);

    // No job violations (might have Horizon info if queue usage detected)
    $jobViolation = collect($result->violations)->first(fn ($v) => str_contains($v->message, 'does not implement ShouldQueue'));
    expect($jobViolation)->toBeNull();
});

test('UseHorizonForQueuesRule auto-fix generates Job stub', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir, 0755, true);

    $rule = new UseHorizonForQueuesRule;

    $violations = [
        new RuleViolation(
            ruleKey: 'use_horizon_for_queues',
            filePath: '/app/Services/QueueService.php',
            className: 'QueueService',
            line: 10,
            message: 'Direct Queue::push() call found in QueueService.',
            severity: 'warning',
            autoFixable: true,
        ),
    ];

    $result = $rule->fix($tmpDir, $violations, false);

    expect($result->success)->toBeTrue()
        ->and($result->filesChanged)->toBe(1)
        ->and(file_exists($tmpDir.'/app/Jobs/QueueServiceJob.php'))->toBeTrue();

    $content = file_get_contents($tmpDir.'/app/Jobs/QueueServiceJob.php');
    expect($content)->toContain('implements ShouldQueue')
        ->and($content)->toContain('declare(strict_types=1)');

    exec("rm -rf {$tmpDir}");
});

test('UseHorizonForQueuesRule dry-run does not create files', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir, 0755, true);

    $rule = new UseHorizonForQueuesRule;

    $violations = [
        new RuleViolation(
            ruleKey: 'use_horizon_for_queues',
            filePath: '/app/Services/QueueService.php',
            className: 'QueueService',
            line: 10,
            message: 'Direct Queue::push() call found in QueueService.',
            severity: 'warning',
            autoFixable: true,
        ),
    ];

    $result = $rule->fix($tmpDir, $violations, true);

    expect($result->success)->toBeTrue()
        ->and($result->filesChanged)->toBe(0)
        ->and(file_exists($tmpDir.'/app/Jobs/QueueServiceJob.php'))->toBeFalse();

    exec("rm -rf {$tmpDir}");
});
