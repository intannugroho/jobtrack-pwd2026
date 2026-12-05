<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = User::create([
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'password_hash' => $validated['password'],
        ]);

        return response()->json([
            'message' => 'Registration successful.',
            'user' => $user->only([
                'id',
                'nama',
                'email',
                'role',
            ]),
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $guard = Auth::guard('api');

        $token = $guard->attempt($request->validated());

        if (! $token) {
            return response()->json([
                'message' => 'Invalid email or password.',
            ], 401);
        }

        return response()->json([
            'message' => 'Login successful.',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => $guard->factory()->getTTL() * 60,
            'user' => $guard->user()->only([
                'id',
                'nama',
                'email',
                'role',
            ]),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $request->user('api')->only([
                'id',
                'nama',
                'email',
                'role',
            ]),
        ]);
    }

    public function logout(): JsonResponse
    {
        Auth::guard('api')->logout();

        return response()->json([
            'message' => 'Logout successful.',
        ]);
    }
}
