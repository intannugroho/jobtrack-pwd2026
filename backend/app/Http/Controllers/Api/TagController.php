<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SyncApplicationTagsRequest;
use App\Http\Requests\TagRequest;
use App\Models\Tag;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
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

    public function update(Request $request, string $tag): JsonResponse
    {
        $model = Tag::findOrFail($tag);
        $data = $request->validate(['nama' => ['required', 'string', 'max:50', Rule::unique('tags', 'nama')->ignore($model->id)]]);
        try {
            $model->update($data);
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages(['nama' => ['Nama tag sudah digunakan.']]);
        }
        return response()->json(['data' => $model]);
    }

    public function destroy(string $tag): Response
    {
        $model = Tag::findOrFail($tag);
        abort_if($model->applications()->exists(), 409, 'Tag masih digunakan.');
        $model->delete();
        return response()->noContent();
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
