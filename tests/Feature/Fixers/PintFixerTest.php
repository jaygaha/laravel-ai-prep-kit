<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Fixers\PintFixer;

test('PintFixer returns failure when binary not found', function () {
    $fixer = new class extends PintFixer
    {
        protected function findPintBinary(string $basePath): ?string
        {
            return null;
        }
    };

    $result = $fixer->fix(sys_get_temp_dir(), dryRun: false);

    expect($result->success)->toBeFalse()
        ->and($result->errors)->not->toBeEmpty()
        ->and($result->errors[0])->toContain('Pint binary not found');
});

test('PintFixer runs in dry-run mode', function () {
    $fixer = new PintFixer;
    $basePath = dirname(__DIR__, 3);

    $result = $fixer->fix($basePath, dryRun: true);

    expect($result->key)->toBe('pint')
        ->and($result->label)->toBe('Pint Code Style')
        ->and($result->success)->toBeTrue();
});

test('PintFixer runs actual fix', function () {
    $fixer = new PintFixer;
    $basePath = dirname(__DIR__, 3);

    $result = $fixer->fix($basePath, dryRun: false);

    expect($result->key)->toBe('pint')
        ->and($result->success)->toBeTrue();
});
