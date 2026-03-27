<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class UserController extends Controller
{
    public function index(): JsonResponse
    {
        $users = User::paginate(15);

        return response()->json(UserResource::collection($users));
    }

    public function show(int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        return response()->json(new UserResource($user));
    }
}
