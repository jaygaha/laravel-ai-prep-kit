<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Mail;

class DirectMailUsageController
{
    public function sendRaw(): void
    {
        Mail::raw('Hello World', function ($message) {
            $message->to('user@example.com');
        });
    }

    public function sendWithClosure(): void
    {
        Mail::send('emails.welcome', [], function ($message) {
            $message->to('user@example.com');
        });
    }
}
