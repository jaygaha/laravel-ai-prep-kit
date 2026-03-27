<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Tests;

use JayGaha\AiPrepKit\AiPrepKitServiceProvider;
use Orchestra\Testbench\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            AiPrepKitServiceProvider::class,
        ];
    }
}
