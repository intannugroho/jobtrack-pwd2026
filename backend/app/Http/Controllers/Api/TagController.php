<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SyncApplicationTagsRequest;
use App\Http\Requests\TagRequest;
use App\Models\Tag;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TagController extends Controller
{
    public function index(): JsonResponse
    {
        $tags = Tag::query()
            ->orderBy('nama')
            ->orderBy('id')
            ->get();

        return response()->json([
            'data' => $tags,
        ]);
    }

    public function store(TagRequest $request): JsonResponse
    {
        try {
            $tag = Tag::create($request->validated());
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'nama' => ['The tag name has already been taken.'],
            ]);
        }

        return response()->json([
            'message' => 'Tag created successfully.',
            'data' => $tag,
        ], 201);
    }

    public function sync(
        SyncApplicationTagsRequest $request,
        string $application
    ): JsonResponse {
        $application = $request->user('api')
            ->applications()
            ->findOrFail($application);

        $validated = $request->validated();

        DB::transaction(function () use ($application, $validated) {
            $application->tags()->sync(
                $validated['tag_ids']
            );
        });

        return response()->json([
            'message' => 'Application tags updated successfully.',
            'data' => $application->fresh()->load([
                'company',
                'tags',
            ]),
        ]);
    }
}
