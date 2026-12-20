<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Models\JobApplication;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class JobApplicationController extends Controller
{
    public function store(Request $request, Job $job): JsonResponse
    {
        $validated = $request->validate([
            'cover_letter' => ['nullable', 'string'],
        ]);
        $alreadyApplied = $request->user()
            ->jobApplications()
            ->where('job_id', $job->id)
            ->exists();

        if ($alreadyApplied) {
            return response()->json([
                'message' => 'You have already applied for this job.',
            ], 409);
        }

        $application = $request->user()
            ->jobApplications()
            ->create([
                'job_id' => $job->id,
                'cover_letter' => $validated['cover_letter'] ?? null,
            ]);
        

        return response()->json([
            'message' => 'Job application submitted successfully.',
            'data' => $application,
        ], 201);
    }
    public function index(Request $request): JsonResponse
    {
        $applications = $request->user()
            ->jobApplications()
            ->with('job')
            ->latest()
            ->get();
    
        return response()->json([
            'data' => $applications,
        ]);
    }
    public function updateStatus(Request $request, JobApplication $jobApplication): JsonResponse
{
    $validated = $request->validate([
        'status' => [
            'required',
            'string',
            'in:pending,reviewed,shortlisted,rejected,accepted',
        ],
    ]);

    $jobApplication->update([
        'status' => $validated['status'],
    ]);

    return response()->json([
        'message' => 'Application status updated successfully.',
        'data' => $jobApplication,
    ]);
}
}