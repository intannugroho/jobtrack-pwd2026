<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\InterviewRequest;
use App\Models\Application;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class InterviewController extends Controller
{
    private function ownedApplication(
        Request $request,
        string $application
    ): Application {
        return $request->user('api')
            ->applications()
            ->findOrFail($application);
    }

    public function index(
        Request $request,
        string $application
    ): JsonResponse {
        $application = $this->ownedApplication(
            $request,
            $application
        );

        $interviews = $application->interviews()
            ->orderBy('jadwal')
            ->orderBy('id')
            ->get();

        return response()->json([
            'data' => $interviews,
        ]);
    }

    public function store(
        InterviewRequest $request,
        string $application
    ): JsonResponse {
        $application = $this->ownedApplication(
            $request,
            $application
        );

        $interview = $application->interviews()
            ->create($request->validated());

        return response()->json([
            'message' => 'Interview created successfully.',
            'data' => $interview->fresh(),
        ], 201);
    }

    public function update(
        InterviewRequest $request,
        string $application,
        string $interview
    ): JsonResponse {
        $application = $this->ownedApplication(
            $request,
            $application
        );

        $interview = $application->interviews()
            ->findOrFail($interview);

        $interview->update($request->validated());

        return response()->json([
            'message' => 'Interview updated successfully.',
            'data' => $interview->fresh(),
        ]);
    }

    public function destroy(
        Request $request,
        string $application,
        string $interview
    ): Response {
        $application = $this->ownedApplication(
            $request,
            $application
        );

        $interview = $application->interviews()
            ->findOrFail($interview);

        $interview->delete();

        return response()->noContent();
    }
}
