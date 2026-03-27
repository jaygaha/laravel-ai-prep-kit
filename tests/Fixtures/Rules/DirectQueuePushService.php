<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Queue;

class DirectQueuePushService
{
    public function process(): void
    {
        Queue::push(function () {
            // Process something
        });
    }
}
