<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CompanyRequest;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CompanyController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        $companies = $request->user('api')->companies();

        if (! empty($filters['search'])) {
            $search = '%'.$filters['search'].'%';

            $companies->where(function ($query) use ($search) {
                $query->where('nama', 'like', $search)
                    ->orWhere('lokasi', 'like', $search);
            });
        }

        return response()->json(
            $companies
                ->orderByDesc('id')
                ->paginate((int) ($filters['per_page'] ?? 10))
                ->appends($filters)
        );
    }

    public function store(CompanyRequest $request): JsonResponse
    {
        $company = $request->user('api')
            ->companies()
            ->create($request->validated());

        return response()->json([
            'message' => 'Company created successfully.',
            'data' => $company->fresh(),
        ], 201);
    }

    public function show(
        Request $request,
        string $company
    ): JsonResponse {
        $company = $request->user('api')
            ->companies()
            ->findOrFail($company);

        return response()->json([
            'data' => $company,
        ]);
    }

    public function update(
        CompanyRequest $request,
        string $company
    ): JsonResponse {
        $company = $request->user('api')
            ->companies()
            ->findOrFail($company);

        $company->update(
            $request->validated() + [
                'website' => null,
                'lokasi' => null,
            ]
        );

        return response()->json([
            'message' => 'Company updated successfully.',
            'data' => $company->fresh(),
        ]);
    }

    public function destroy(
        Request $request,
        string $company
    ): Response {
        $company = $request->user('api')
            ->companies()
            ->findOrFail($company);

        if ($company->applications()->exists()) {
            abort(
                409,
                'Company cannot be deleted because it has applications.'
            );
        }

        try {
            $company->delete();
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
                    'Company cannot be deleted because it has applications.'
                );
            }

            throw $exception;
        }

        return response()->noContent();
    }
}
