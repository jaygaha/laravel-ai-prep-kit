<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Contracts\Fixer;
use JayGaha\AiPrepKit\Data\FixerResult;
use JayGaha\AiPrepKit\FixPipeline;

test('FixPipeline runs all fixers and aggregates results', function () {
    $fixer1 = createMockFixer('fixer_a', 'Fixer A', new FixerResult(
        key: 'fixer_a',
        label: 'Fixer A',
        success: true,
        filesChanged: 3,
        changes: ['Changed 3 files'],
    ));

    $fixer2 = createMockFixer('fixer_b', 'Fixer B', new FixerResult(
        key: 'fixer_b',
        label: 'Fixer B',
        success: true,
        filesChanged: 1,
        changes: ['Changed 1 file'],
    ));

    $pipeline = new FixPipeline;
    $pipeline->addFixer($fixer1);
    $pipeline->addFixer($fixer2);

    $report = $pipeline->run('/tmp', dryRun: false);

    expect($report->fixersRun)->toBe(2)
        ->and($report->totalFilesChanged)->toBe(4)
        ->and($report->allChanges)->toHaveCount(2);
});

test('FixPipeline respects config toggles', function () {
    config()->set('ai-prep-kit.fixers.disabled_fixer', false);

    $fixer = createMockFixer('disabled_fixer', 'Disabled Fixer', new FixerResult(
        key: 'disabled_fixer',
        label: 'Disabled Fixer',
        success: true,
    ));

    $pipeline = new FixPipeline;
    $pipeline->addFixer($fixer);

    $report = $pipeline->run('/tmp', dryRun: false);

    expect($report->fixersRun)->toBe(0)
        ->and($report->fixersSkipped)->toBe(1)
        ->and($report->results[0]->skipped)->toBeTrue()
        ->and($report->results[0]->skipReason)->toContain('Disabled in configuration');
});

test('FixPipeline fires callback after each fixer', function () {
    $fixer = createMockFixer('callback_test', 'Callback Test', new FixerResult(
        key: 'callback_test',
        label: 'Callback Test',
        success: true,
    ));

    $pipeline = new FixPipeline;
    $pipeline->addFixer($fixer);

    $callbackFired = false;
    $pipeline->run('/tmp', dryRun: false, onFixerComplete: function () use (&$callbackFired) {
        $callbackFired = true;
    });

    expect($callbackFired)->toBeTrue();
});

test('FixPipeline passes dry-run flag to fixers', function () {
    $receivedDryRun = null;

    $fixer = new class($receivedDryRun) implements Fixer
    {
        public function __construct(private mixed &$receivedDryRun) {}

        public function key(): string
        {
            return 'dryrun_test';
        }

        public function label(): string
        {
            return 'Dry Run Test';
        }

        public function fix(string $basePath, bool $dryRun): FixerResult
        {
            $this->receivedDryRun = $dryRun;

            return new FixerResult(key: 'dryrun_test', label: 'Dry Run Test', success: true);
        }
    };

    $pipeline = new FixPipeline;
    $pipeline->addFixer($fixer);

    $pipeline->run('/tmp', dryRun: true);

    expect($receivedDryRun)->toBeTrue();
});

function createMockFixer(string $key, string $label, FixerResult $result): Fixer
{
    return new class($key, $label, $result) implements Fixer
    {
        public function __construct(
            private readonly string $fixerKey,
            private readonly string $fixerLabel,
            private readonly FixerResult $result,
        ) {}

        public function key(): string
        {
            return $this->fixerKey;
        }

        public function label(): string
        {
            return $this->fixerLabel;
        }

        public function fix(string $basePath, bool $dryRun): FixerResult
        {
            return $this->result;
        }
    };
}
