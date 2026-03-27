<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Fixers\RectorFixer;

test('RectorFixer returns skipped when not installed', function () {
    $fixer = new RectorFixer;

    // Use a path where rector binary won't exist
    $result = $fixer->fix('/nonexistent/path', dryRun: false);

    expect($result->skipped)->toBeTrue()
        ->and($result->success)->toBeTrue()
        ->and($result->skipReason)->toContain('Rector is not installed');
});
