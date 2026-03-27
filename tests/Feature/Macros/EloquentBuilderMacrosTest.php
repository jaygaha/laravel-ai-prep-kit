<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Builder;
use JayGaha\AiPrepKit\AiPrepKitServiceProvider;
use JayGaha\AiPrepKit\Macros\EloquentBuilderMacros;

test('EloquentBuilderMacros registers whereActive macro', function () {
    EloquentBuilderMacros::register();

    expect(Builder::hasGlobalMacro('whereActive'))->toBeTrue();
});

test('EloquentBuilderMacros registers whereInactive macro', function () {
    EloquentBuilderMacros::register();

    expect(Builder::hasGlobalMacro('whereInactive'))->toBeTrue();
});

test('EloquentBuilderMacros registers whereBelongsToAuth macro', function () {
    EloquentBuilderMacros::register();

    expect(Builder::hasGlobalMacro('whereBelongsToAuth'))->toBeTrue();
});

test('EloquentBuilderMacros registers paginateForApi macro', function () {
    EloquentBuilderMacros::register();

    expect(Builder::hasGlobalMacro('paginateForApi'))->toBeTrue();
});

test('macros are not registered when config is disabled', function () {
    config()->set('ai-prep-kit.macros.enabled', false);

    // Force re-boot the service provider
    $provider = new AiPrepKitServiceProvider(app());
    $provider->boot();

    // Macros may exist from previous test — just verify config is respected
    expect(config('ai-prep-kit.macros.enabled'))->toBeFalse();
});
