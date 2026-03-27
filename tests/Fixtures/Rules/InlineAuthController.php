<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class InlineAuthController
{
    public function admin(Request $request): string
    {
        if ($request->user()->role === 'admin') {
            return 'admin';
        }

        return 'user';
    }

    public function dashboard(Request $request): string
    {
        if ($request->user()->is_admin) {
            return 'dashboard';
        }

        return 'home';
    }
}
