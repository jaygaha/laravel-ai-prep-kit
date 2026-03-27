<?php

declare(strict_types=1);
use JayGaha\AiPrepKit\Hooks\NeuronAiHook;
use JayGaha\AiPrepKit\Hooks\PrismHook;
use JayGaha\AiPrepKit\Plugins\Builtin\FilamentPlugin;
use JayGaha\AiPrepKit\Plugins\Builtin\InertiaPlugin;

use function Pest\Laravel\artisan;

test('ai:prep command requires at least one action flag', function () {
    artisan('ai:prep')
        ->assertFailed()
        ->expectsOutputToContain('Please specify at least one action');
});

test('ai:prep --publish-stubs runs successfully', function () {
    artisan('ai:prep', ['--publish-stubs' => true])
        ->assertSuccessful()
        ->expectsOutputToContain('stub');
});

test('ai:prep --audit runs successfully', function () {
    artisan('ai:prep', ['--audit' => true])
        ->assertSuccessful();
});

test('ai:prep --fix runs successfully', function () {
    config()->set('ai-prep-kit.git_safety', false);

    artisan('ai:prep', ['--fix' => true])
        ->assertSuccessful();
});

test('ai:prep --fix --dry-run runs in preview mode', function () {
    config()->set('ai-prep-kit.git_safety', false);

    artisan('ai:prep', ['--fix' => true, '--dry-run' => true])
        ->assertSuccessful();
});

test('ai:prep --fix --force skips git safety', function () {
    config()->set('ai-prep-kit.git_safety', true);

    artisan('ai:prep', ['--fix' => true, '--force' => true])
        ->assertSuccessful();
});

test('ai:prep --generate-guidelines runs successfully', function () {
    artisan('ai:prep', ['--generate-guidelines' => true])
        ->assertSuccessful()
        ->expectsOutputToContain('AGENTS.md');
});

test('ai:prep --simulate runs successfully', function () {
    artisan('ai:prep', ['--simulate' => true])
        ->assertSuccessful()
        ->expectsOutputToContain('Simulation report saved to');
});

test('ai:prep --audit runs with plugins loaded', function () {
    config()->set('ai-prep-kit.plugins', [
        'filament' => FilamentPlugin::class,
        'inertia' => InertiaPlugin::class,
    ]);

    artisan('ai:prep', ['--audit' => true])
        ->assertSuccessful();
});

test('ai:prep --simulate runs with hooks configured', function () {
    config()->set('ai-prep-kit.hooks', [
        'prism' => PrismHook::class,
        'neuron' => NeuronAiHook::class,
    ]);

    artisan('ai:prep', ['--simulate' => true])
        ->assertSuccessful()
        ->expectsOutputToContain('Simulation report saved to');
});
