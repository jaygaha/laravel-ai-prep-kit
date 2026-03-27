<?php

declare(strict_types=1);

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;

class ProperQueueJob implements ShouldQueue
{
    public function handle(): void
    {
        // This job properly implements ShouldQueue
    }
}
