<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ImportController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'file' => 'required|file',
            'format' => 'required|string|in:csv,xlsx',
        ]);

        return response()->json(['imported' => true]);
    }
}
