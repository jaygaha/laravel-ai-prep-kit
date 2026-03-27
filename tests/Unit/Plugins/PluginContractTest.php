<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Plugins\AbstractPlugin;

test('AbstractPlugin returns empty arrays by default', function () {
    $plugin = new class extends AbstractPlugin
    {
        public function key(): string
        {
            return 'test';
        }

        public function label(): string
        {
            return 'Test Plugin';
        }
    };

    expect($plugin->key())->toBe('test')
        ->and($plugin->label())->toBe('Test Plugin')
        ->and($plugin->analyzers())->toBe([])
        ->and($plugin->fixers())->toBe([])
        ->and($plugin->rules())->toBe([])
        ->and($plugin->detectors())->toBe([])
        ->and($plugin->scenarios())->toBe([]);
});

test('AbstractPlugin boot is a no-op by default', function () {
    $plugin = new class extends AbstractPlugin
    {
        public function key(): string
        {
            return 'noop';
        }

        public function label(): string
        {
            return 'No-Op Plugin';
        }
    };

    // Should not throw
    $plugin->boot();

    expect(true)->toBeTrue();
});

test('AbstractPlugin can be extended to override specific methods', function () {
    $plugin = new class extends AbstractPlugin
    {
        public function key(): string
        {
            return 'custom';
        }

        public function label(): string
        {
            return 'Custom Plugin';
        }

        public function analyzers(): array
        {
            return ['analyzer_placeholder'];
        }
    };

    expect($plugin->analyzers())->toHaveCount(1)
        ->and($plugin->fixers())->toBe([])
        ->and($plugin->detectors())->toBe([]);
});
