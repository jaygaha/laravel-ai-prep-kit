<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Support\GitGuard;
use Symfony\Component\Process\Process;

test('GitGuard reports safe for non-git directory', function () {
    $guard = new GitGuard;
    $tempDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tempDir, 0755, true);

    try {
        $result = $guard->ensureSafeToFix($tempDir);

        expect($result->safe)->toBeTrue()
            ->and($result->blocked)->toBeFalse()
            ->and($result->warning)->toContain('Not a git repository');
    } finally {
        rmdir($tempDir);
    }
});

test('GitGuard reports safe when git safety is disabled', function () {
    config()->set('ai-prep-kit.git_safety', false);

    $guard = new GitGuard;
    $result = $guard->ensureSafeToFix('/some/path');

    expect($result->safe)->toBeTrue()
        ->and($result->blocked)->toBeFalse()
        ->and($result->warning)->toBeNull();
});

test('GitGuard blocks dirty repo without force', function () {
    $guard = new GitGuard;
    $tempDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tempDir, 0755, true);

    try {
        // Initialize a git repo and make it dirty
        (new Process(['git', 'init'], $tempDir))->run();
        (new Process(['git', 'config', 'user.email', 'test@test.com'], $tempDir))->run();
        (new Process(['git', 'config', 'user.name', 'Test'], $tempDir))->run();
        file_put_contents($tempDir.'/test.txt', 'hello');

        config()->set('ai-prep-kit.git_safety', true);

        $result = $guard->ensureSafeToFix($tempDir);

        expect($result->safe)->toBeFalse()
            ->and($result->blocked)->toBeTrue()
            ->and($result->warning)->toContain('uncommitted changes');
    } finally {
        // Cleanup
        (new Process(['rm', '-rf', $tempDir]))->run();
    }
});

test('GitGuard allows dirty repo with force', function () {
    $guard = new GitGuard;
    $tempDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tempDir, 0755, true);

    try {
        (new Process(['git', 'init'], $tempDir))->run();
        (new Process(['git', 'config', 'user.email', 'test@test.com'], $tempDir))->run();
        (new Process(['git', 'config', 'user.name', 'Test'], $tempDir))->run();
        file_put_contents($tempDir.'/test.txt', 'hello');

        config()->set('ai-prep-kit.git_safety', true);

        $result = $guard->ensureSafeToFix($tempDir, force: true);

        expect($result->safe)->toBeTrue()
            ->and($result->blocked)->toBeFalse();
    } finally {
        (new Process(['rm', '-rf', $tempDir]))->run();
    }
});

test('GitGuard reports safe for clean git repo', function () {
    $guard = new GitGuard;
    $tempDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tempDir, 0755, true);

    try {
        (new Process(['git', 'init'], $tempDir))->run();
        (new Process(['git', 'config', 'user.email', 'test@test.com'], $tempDir))->run();
        (new Process(['git', 'config', 'user.name', 'Test'], $tempDir))->run();
        file_put_contents($tempDir.'/test.txt', 'hello');
        (new Process(['git', 'add', '.'], $tempDir))->run();
        (new Process(['git', 'commit', '-m', 'initial'], $tempDir))->run();

        config()->set('ai-prep-kit.git_safety', true);

        $result = $guard->ensureSafeToFix($tempDir);

        expect($result->safe)->toBeTrue()
            ->and($result->blocked)->toBeFalse()
            ->and($result->warning)->toBeNull();
    } finally {
        (new Process(['rm', '-rf', $tempDir]))->run();
    }
});
