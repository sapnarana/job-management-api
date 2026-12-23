<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\JobResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\Job;

class JobController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string',
            'employment_type' => 'nullable|in:full-time,part-time,contract,internship',
            'status' => 'nullable|string',
            'salary_min' => 'nullable|numeric|min:0',
            'salary_max' => 'nullable|numeric|min:0',
            'sort' => 'nullable|in:oldest,salary_high,salary_low',
        ]);
        $jobs = Job::where('user_id', $request->user()->id)
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->whereLike('title', "%{$search}%")
                        ->orWhereLike('company_name', "%{$search}%")
                        ->orWhereLike('location', "%{$search}%");
                });
            })
            ->when($request->employment_type, function ($query, $type) {
                $query->where('employment_type', $type);
            })
            ->when($request->status, function ($query, $status) {
                $query->where('status', $status);
            })
            ->when($request->filled('salary_min'), function ($query) use ($request) {
                $query->where('salary_max', '>=', $request->salary_min);
            })
            ->when($request->filled('salary_max'), function ($query) use ($request) {
                $query->where('salary_min', '<=', $request->salary_max);
            })
            ->when($request->sort, function ($query, $sort) {
                match ($sort) {
                    'oldest' => $query->orderBy('created_at', 'asc'),
                    'salary_high' => $query->orderBy('salary_max', 'desc'),
                    'salary_low' => $query->orderBy('salary_min', 'asc'),
                    default => $query->latest(),
                };
            })
            ->paginate(10);
    
        return JobResource::collection($jobs);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'company_name' => 'required|string|max:255',
            'location' => 'required|string|max:255',
            'description' => 'required|string',
            'employment_type' => 'required|in:full-time,part-time,contract,internship',
            'salary_min' => 'nullable|numeric|min:0',
            'salary_max' => 'nullable|numeric|min:0',
        ]);

        $job = Job::create([
            ...$validated,
            'user_id' => $request->user()->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Job created successfully.',
            'data' => new JobResource($job),
        ], 201);
    }
 
    public function show(Request $request, Job $job): JsonResponse
    {
        if ($job->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized.',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => new JobResource($job),
        ]);
    }
    public function update(Request $request, Job $job): JsonResponse
    {
        if ($job->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access.',
            ], 403);
        }

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'company_name' => 'sometimes|required|string|max:255',
            'location' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|required|string',
            'employment_type' => 'sometimes|required|in:full-time,part-time,contract,internship',
            'salary_min' => 'sometimes|nullable|numeric|min:0',
            'salary_max' => 'sometimes|nullable|numeric|min:0',
        ]);

        $job->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Job updated successfully.',
            'data' => new JobResource($job),
        ]);
    }
    public function destroy(Request $request, Job $job): JsonResponse
    {
        if ($job->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access.',
            ], 403);
        }
    
        $job->delete();
    
        return response()->json([
            'success' => true,
            'message' => 'Job deleted successfully.',
        ]);
    }

    

}
