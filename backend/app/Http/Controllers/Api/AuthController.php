<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user('api');
        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower(trim($request->input('email')))]);
        }
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
        ]);
        $user->update($data);
        return response()->json(['user' => $user->only(['id', 'nama', 'email', 'role'])]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $user = $request->user('api');
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed', 'different:current_password'],
        ]);
        if (strlen($data['password']) > 72) {
            throw ValidationException::withMessages(['password' => ['Password maksimal 72 byte.']]);
        }
        if (! Hash::check($data['current_password'], $user->password_hash)) {
            throw ValidationException::withMessages(['current_password' => ['Password lama salah.']]);
        }
        $user->update(['password_hash' => $data['password']]);
        Auth::guard('api')->logout();
        return response()->json(['message' => 'Password berhasil diubah. Silakan masuk kembali.']);
    }

    public function logout(): JsonResponse
    {
        Auth::guard('api')->logout();

        return response()->json([
            'message' => 'Logout successful.',
        ]);
    }
}
