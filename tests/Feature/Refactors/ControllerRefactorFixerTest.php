<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Fixers\ControllerRefactorFixer;
use JayGaha\AiPrepKit\Refactors\ControllerInspector;

test('ControllerRefactorFixer runs full pipeline', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir, 0755, true);
    mkdir($tmpDir.'/app/Http/Controllers', 0755, true);

    copy(__DIR__.'/../../Fixtures/Refactors/RawRequestController.php', $tmpDir.'/app/Http/Controllers/UserController.php');

    $fixer = new ControllerRefactorFixer(new ControllerInspector);
    $result = $fixer->fix($tmpDir, false);

    expect($result->success)->toBeTrue()
        ->and($result->key)->toBe('controller_refactor')
        ->and($result->filesChanged)->toBeGreaterThanOrEqual(1);

    // Should have created at least one FormRequest
    expect(is_dir($tmpDir.'/app/Http/Requests'))->toBeTrue();

    exec("rm -rf {$tmpDir}");
});

test('ControllerRefactorFixer dry-run creates no files', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir, 0755, true);
    mkdir($tmpDir.'/app/Http/Controllers', 0755, true);

    copy(__DIR__.'/../../Fixtures/Refactors/RawRequestController.php', $tmpDir.'/app/Http/Controllers/UserController.php');

    $fixer = new ControllerRefactorFixer(new ControllerInspector);
    $result = $fixer->fix($tmpDir, true);

    expect($result->success)->toBeTrue()
        ->and($result->filesChanged)->toBe(0);

    // No FormRequest dir should exist
    expect(is_dir($tmpDir.'/app/Http/Requests'))->toBeFalse();

    exec("rm -rf {$tmpDir}");
});

test('ControllerRefactorFixer reports no changes for clean controller', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir, 0755, true);
    mkdir($tmpDir.'/app/Http/Controllers', 0755, true);

    copy(__DIR__.'/../../Fixtures/Refactors/SimpleController.php', $tmpDir.'/app/Http/Controllers/SimpleController.php');

    $fixer = new ControllerRefactorFixer(new ControllerInspector);
    $result = $fixer->fix($tmpDir, false);

    expect($result->success)->toBeTrue()
        ->and($result->filesChanged)->toBe(0);

    exec("rm -rf {$tmpDir}");
});

test('ControllerRefactorFixer handles empty controller directory', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir, 0755, true);

    $fixer = new ControllerRefactorFixer(new ControllerInspector);
    $result = $fixer->fix($tmpDir, false);

    expect($result->success)->toBeTrue()
        ->and($result->changes)->toContain('No controllers found to analyze.');

    exec("rm -rf {$tmpDir}");
});

test('ControllerRefactorFixer generates FormRequests and Actions for bloated controller', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir, 0755, true);
    mkdir($tmpDir.'/app/Http/Controllers', 0755, true);

    copy(__DIR__.'/../../Fixtures/Refactors/BloatedController.php', $tmpDir.'/app/Http/Controllers/OrderController.php');

    $fixer = new ControllerRefactorFixer(new ControllerInspector);
    $result = $fixer->fix($tmpDir, false);

    expect($result->success)->toBeTrue()
        ->and($result->filesChanged)->toBeGreaterThanOrEqual(2);

    // Should have FormRequests
    expect(is_dir($tmpDir.'/app/Http/Requests'))->toBeTrue();

    exec("rm -rf {$tmpDir}");
});
