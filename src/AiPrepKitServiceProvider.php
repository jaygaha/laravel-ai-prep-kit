<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit;

use Illuminate\Support\ServiceProvider;
use JayGaha\AiPrepKit\Commands\AiPrepCommand;
use JayGaha\AiPrepKit\Macros\EloquentBuilderMacros;

class AiPrepKitServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/ai-prep-kit.php',
            'ai-prep-kit',
        );
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                AiPrepCommand::class,
            ]);

            $this->publishes([
                __DIR__.'/../config/ai-prep-kit.php' => config_path('ai-prep-kit.php'),
            ], 'ai-prep-kit-config');

            $this->publishes([
                __DIR__.'/../.github/workflows/ai-prep-check.yml' => base_path('.github/workflows/ai-prep-check.yml'),
            ], 'ai-prep-kit-workflow');

            $this->publishes(
                collect([
                    'ai-model.stub',
                    'ai-controller.stub',
                    'ai-job.stub',
                    'ai-notification.stub',
                    'ai-mailable.stub',
                    'ai-policy.stub',
                    'ai-event.stub',
                    'ai-listener.stub',
                    'ai-middleware.stub',
                ])->mapWithKeys(fn (string $stub) => [
                    __DIR__.'/../stubs/'.$stub => base_path("stubs/$stub"),
                ])->all(),
                'ai-prep-kit-stubs',
            );
        }

        /** @var bool $macrosEnabled */
        $macrosEnabled = config('ai-prep-kit.macros.enabled', false);

        if ($macrosEnabled) {
            EloquentBuilderMacros::register();
        }
    }
}
