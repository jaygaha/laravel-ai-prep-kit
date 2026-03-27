<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Mail\WelcomeMail;
use Illuminate\Support\Facades\Mail;

class ProperMailableUsage
{
    public function sendWelcome(): void
    {
        Mail::to('user@example.com')->send(new WelcomeMail);
    }
}
