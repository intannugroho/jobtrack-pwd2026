<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminUserController extends Controller
{
    private const USER_FIELDS = [
        'id',
        'nama',
        'email',
        'role',
        'created_at',
        'updated_at',
    ];

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'role' => [
                'nullable',
                'string',
                Rule::in(['user', 'admin']),
            ],
            'per_page' => [
                'sometimes',
                'integer',
                'min:1',
                'max:100',
            ],
            'page' => [
                'sometimes',
                'integer',
                'min:1',
            ],
        ]);

        $users = User::query()
            ->select(self::USER_FIELDS);

        if (filled($filters['search'] ?? null)) {
            $search = '%'.$filters['search'].'%';

            $users->where(function ($query) use ($search) {
                $query->where('nama', 'like', $search)
                    ->orWhere('email', 'like', $search);
            });
        }

        if (filled($filters['role'] ?? null)) {
            $users->where('role', $filters['role']);
        }

        return response()->json(
            $users
                ->orderByDesc('id')
                ->paginate((int) ($filters['per_page'] ?? 10))
                ->appends($filters)
        );
    }

    public function show(string $user): JsonResponse
    {
        $target = User::query()
            ->select(self::USER_FIELDS)
            ->findOrFail($user);

        return response()->json([
            'data' => $target,
        ]);
    }

    public function update(
        Request $request,
        string $user
    ): JsonResponse {
        $actorId = $request->user('api')->id;

        if (is_string($request->input('email'))) {
            $request->merge([
                'email' => strtolower(
                    trim($request->input('email'))
                ),
            ]);
        }

        try {
            $target = DB::transaction(function () use (
                $request,
                $user,
                $actorId
            ) {
                $target = User::query()
                    ->lockForUpdate()
                    ->findOrFail($user);

                if (
                    $target->role === 'admin' &&
                    $target->id !== $actorId
                ) {
                    abort(
                        403,
                        'Another administrator cannot be modified.'
                    );
                }

                $validated = $request->validate([
                    'nama' => [
                        'required',
                        'string',
                        'max:100',
                    ],
                    'email' => [
                        'bail',
                        'required',
                        'string',
                        'email',
                        'max:150',
                        Rule::unique('users', 'email')
                            ->ignore($target),
                    ],
                    'role' => [
                        'required',
                        'string',
                        Rule::in(['user', 'admin']),
                    ],
                    'id' => ['prohibited'],
                    'password' => ['prohibited'],
                    'password_hash' => ['prohibited'],
                ]);

                if (
                    $target->id === $actorId &&
                    $validated['role'] !== $target->role
                ) {
                    abort(
                        409,
                        'You cannot change your own role.'
                    );
                }

                $target->nama = $validated['nama'];
                $target->email = $validated['email'];
                $target->role = $validated['role'];

                if ($target->isDirty('email')) {
                    $target->email_verified_at = null;
                }

                $target->save();

                return $target->fresh();
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'email' => ['The email has already been taken.'],
            ]);
        }

        return response()->json([
            'message' => 'User updated successfully.',
            'data' => $target->only(self::USER_FIELDS),
        ]);
    }

    public function destroy(
        Request $request,
        string $user
    ): Response {
        $actorId = $request->user('api')->id;

        try {
            DB::transaction(function () use ($user, $actorId) {
                $target = User::query()
                    ->lockForUpdate()
                    ->findOrFail($user);

                if ($target->id === $actorId) {
                    abort(
                        409,
                        'You cannot delete your own account.'
                    );
                }

                if ($target->role === 'admin') {
                    abort(
                        403,
                        'Another administrator cannot be deleted.'
                    );
                }

                if ($target->applications()->exists()) {
                    abort(
                        409,
                        'User cannot be deleted because they have applications.'
                    );
                }

                $target->delete();
            });
        } catch (QueryException $exception) {
            $driverCode = (int) ($exception->errorInfo[1] ?? 0);

            $foreignKeyViolation =
                $driverCode === 1451 ||
                (
                    $driverCode === 19 &&
                    str_contains(
                        $exception->getMessage(),
                        'FOREIGN KEY constraint failed'
                    )
                );

            if ($foreignKeyViolation) {
                abort(
                    409,
                    'User cannot be deleted because they have related records.'
                );
            }

            throw $exception;
        }

        return response()->noContent();
    }
}
