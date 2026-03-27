<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Fixers\LarastanFixer;

test('LarastanFixer returns failure when binary not found', function () {
    $fixer = new class extends LarastanFixer
    {
        protected function findPhpstanBinary(string $basePath): ?string
        {
            return null;
        }
    };

    $result = $fixer->fix(sys_get_temp_dir(), dryRun: false);

    expect($result->success)->toBeFalse()
        ->and($result->errors)->not->toBeEmpty()
        ->and($result->errors[0])->toContain('PHPStan/Larastan binary not found');
});

test('LarastanFixer runs analysis on package codebase', function () {
    $fixer = new LarastanFixer;
    $basePath = dirname(__DIR__, 3);

    $result = $fixer->fix($basePath, dryRun: false);

    expect($result->key)->toBe('larastan')
        ->and($result->label)->toBe('Larastan Static Analysis')
        ->and($result->filesChanged)->toBe(0);
});

test('LarastanFixer dry-run behaves same as normal run', function () {
    $fixer = new LarastanFixer;
    $basePath = dirname(__DIR__, 3);

    $result = $fixer->fix($basePath, dryRun: true);

    // Larastan is read-only, so dry-run is identical
    expect($result->key)->toBe('larastan')
        ->and($result->filesChanged)->toBe(0);
});
