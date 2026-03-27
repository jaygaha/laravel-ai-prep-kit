<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StorePostRequest;
use Illuminate\Http\JsonResponse;

class SimpleController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([]);
    }

    public function store(StorePostRequest $request): JsonResponse
    {
        return response()->json(['created' => true]);
    }
}
