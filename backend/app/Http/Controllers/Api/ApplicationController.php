<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApplicationRequest;
use App\Models\Application;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class ApplicationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => [
                'nullable',
                'string',
                Rule::in(Application::STATUSES),
            ],
            'company_id' => [
                'nullable',
                'integer',
                'min:1',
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

        $applications = $request->user('api')
            ->applications()
            ->with(['company', 'tags']);

        if (filled($filters['search'] ?? null)) {
            $search = '%'.$filters['search'].'%';

            $applications->where(function ($query) use ($search) {
                $query->where('posisi', 'like', $search)
                    ->orWhere('sumber', 'like', $search)
                    ->orWhereHas('company', function ($company) use ($search) {
                        $company->where('nama', 'like', $search);
                    });
            });
        }

        if (filled($filters['status'] ?? null)) {
            $applications->where(
                'status',
                $filters['status']
            );
        }

        if (filled($filters['company_id'] ?? null)) {
            $applications->where(
                'company_id',
                $filters['company_id']
            );
        }

        return response()->json(
            $applications
                ->orderByDesc('id')
                ->paginate((int) ($filters['per_page'] ?? 10))
                ->appends($filters)
        );
    }

    public function store(
        ApplicationRequest $request
    ): JsonResponse {
        $application = $request->user('api')
            ->applications()
            ->create($request->validated());

        return response()->json([
            'message' => 'Application created successfully.',
            'data' => $application->fresh()->load(['company', 'tags']),
        ], 201);
    }

    public function show(
        Request $request,
        string $application
    ): JsonResponse {
        $application = $request->user('api')
            ->applications()
            ->with(['company', 'tags'])
            ->findOrFail($application);

        return response()->json([
            'data' => $application,
        ]);
    }

    public function update(
        ApplicationRequest $request,
        string $application
    ): JsonResponse {
        $application = $request->user('api')
            ->applications()
            ->findOrFail($application);

        $application->update(
            $request->validated() + [
                'tanggal_apply' => null,
            ]
        );

        return response()->json([
            'message' => 'Application updated successfully.',
            'data' => $application->fresh()->load(['company', 'tags']),
        ]);
    }

    public function destroy(
        Request $request,
        string $application
    ): Response {
        $application = $request->user('api')
            ->applications()
            ->findOrFail($application);

        $application->delete();

        return response()->noContent();
    }

    public function updateStatus(
        Request $request,
        string $application
    ): JsonResponse {
        $application = $request->user('api')
            ->applications()
            ->findOrFail($application);

        $validated = $request->validate([
            'status' => [
                'bail',
                'required',
                'string',
                Rule::in(Application::STATUSES),
            ],
            'user_id' => ['prohibited'],
            'company_id' => ['prohibited'],
        ]);

        $application->update([
            'status' => $validated['status'],
        ]);

        return response()->json([
            'message' => 'Application status updated successfully.',
            'data' => $application->fresh()->load(['company', 'tags']),
        ]);
    }
}
