<?php

namespace Tests\Feature\Api;

use Tests\TestCase;
use App\Models\User;
use App\Models\Job;
use App\Models\JobApplication;
use Laravel\Sanctum\Sanctum;
use Illuminate\Foundation\Testing\RefreshDatabase;

class JobApplicationApiTest extends TestCase
{
    use RefreshDatabase;
    public function test_authenticated_user_can_apply_for_a_job(): void
    {
        $user = User::factory()->create();

        $job = Job::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->postJson("/api/jobs/{$job->id}/applications");

        $response->assertStatus(201);

        $this->assertDatabaseHas('job_applications', [
            'user_id' => $user->id,
            'job_id' => $job->id,
        ]);
    }
    public function test_user_cannot_apply_for_the_same_job_twice(): void
    {
        $user = User::factory()->create();
        $job = Job::factory()->create();

        Sanctum::actingAs($user);

        $this->postJson("/api/jobs/{$job->id}/applications")
            ->assertStatus(201);

        $this->postJson("/api/jobs/{$job->id}/applications")
            ->assertStatus(409);

        $this->assertDatabaseCount('job_applications', 1);
    }
    public function test_admin_can_update_application_status(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $applicant = User::factory()->create();

        $job = Job::factory()->create();

        $application = JobApplication::factory()->create([
            'user_id' => $applicant->id,
            'job_id' => $job->id,
            'status' => 'pending',
        ]);

        Sanctum::actingAs($admin);

        $response = $this->patchJson(
            "/api/admin/applications/{$application->id}/status",
            ['status' => 'shortlisted']
        );

        $response->assertStatus(200);

        $this->assertDatabaseHas('job_applications', [
            'id' => $application->id,
            'status' => 'shortlisted',
        ]);
    }
    public function test_regular_user_cannot_update_application_status(): void
{
    $user = User::factory()->create([
        'role' => 'user',
    ]);

    $applicant = User::factory()->create();

    $job = Job::factory()->create();

    $application = JobApplication::factory()->create([
        'user_id' => $applicant->id,
        'job_id' => $job->id,
    ]);

    Sanctum::actingAs($user);

    $response = $this->patchJson(
        "/api/admin/applications/{$application->id}/status",
        ['status' => 'shortlisted']
    );

    $response->assertStatus(403);
}
public function test_admin_cannot_set_invalid_application_status(): void
{
    $admin = User::factory()->create([
        'role' => 'admin',
    ]);

    $applicant = User::factory()->create();

    $job = Job::factory()->create();

    $application = JobApplication::factory()->create([
        'user_id' => $applicant->id,
        'job_id' => $job->id,
        'status' => 'pending',
    ]);

    Sanctum::actingAs($admin);

    $response = $this->patchJson(
        "/api/admin/applications/{$application->id}/status",
        ['status' => 'invalid-status']
    );

    $response->assertStatus(422);
}

public function test_guest_cannot_update_application_status(): void
{
    $applicant = User::factory()->create();

    $job = Job::factory()->create();

    $application = JobApplication::factory()->create([
        'user_id' => $applicant->id,
        'job_id' => $job->id,
        'status' => 'pending',
    ]);

    $response = $this->patchJson(
        "/api/admin/applications/{$application->id}/status",
        ['status' => 'shortlisted']
    );

    $response->assertStatus(401);

    $this->assertDatabaseHas('job_applications', [
        'id' => $application->id,
        'status' => 'pending',
    ]);
}

public function test_admin_cannot_update_nonexistent_application(): void
{
    $admin = User::factory()->create([
        'role' => 'admin',
    ]);

    Sanctum::actingAs($admin);

    $response = $this->patchJson(
        '/api/admin/applications/99999/status',
        ['status' => 'shortlisted']
    );

    $response->assertStatus(404);
}


}