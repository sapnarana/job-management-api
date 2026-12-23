
<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('unauthenticated user cannot access jobs', function () {
    $response = $this->getJson('/api/jobs');

    $response->assertStatus(401);
});

use App\Models\User;
use App\Models\Job;

test('authenticated user can access jobs', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->getJson('/api/jobs');

    $response->assertStatus(200);
});

test('authenticated user can create a job', function () {
    $user = User::factory()->create();

    $jobData = [
        'title' => 'Senior PHP Developer',
        'company_name' => 'ABC Technologies',
        'location' => 'Remote',
        'description' => 'Laravel developer required.',
        'employment_type' => 'full-time',
        'salary_min' => 800000,
        'salary_max' => 1200000,
    ];

    $response = $this->actingAs($user)
        ->postJson('/api/jobs', $jobData);

    $response->assertStatus(201);

    $this->assertDatabaseHas('jobs', [
        'title' => 'Senior PHP Developer',
        'user_id' => $user->id,
    ]);
});
test('job creation requires mandatory fields', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->postJson('/api/jobs', [
            'title' => '',
            'company_name' => '',
        ]);

    $response->assertStatus(422);

    $response->assertJsonValidationErrors([
        'title',
        'company_name',
        'location',
        'description',
        'employment_type',
    ]);
});

test('authenticated user can view a job', function () {
    $user = User::factory()->create();

    $job = Job::factory()->create([
        'user_id' => $user->id,
    ]);

    $response = $this->actingAs($user)
        ->getJson('/api/jobs/' . $job->id);

    $response->assertStatus(200)
        ->assertJsonPath('data.id', $job->id);
});
test('authenticated user can update their job', function () {
    $user = User::factory()->create();

    $job = Job::factory()->create([
        'user_id' => $user->id,
    ]);

    $response = $this->actingAs($user)
        ->putJson('/api/jobs/' . $job->id, [
            'title' => 'Updated Laravel Developer',
            'salary_min' => 900000,
        ]);

    $response->assertStatus(200);

    $this->assertDatabaseHas('jobs', [
        'id' => $job->id,
        'title' => 'Updated Laravel Developer',
        'salary_min' => 900000,
    ]);
});
test('authenticated user can delete their job', function () {
    $user = User::factory()->create();

    $job = Job::factory()->create([
        'user_id' => $user->id,
    ]);

    $response = $this->actingAs($user)
        ->deleteJson('/api/jobs/' . $job->id);

    $response->assertStatus(200);

    $this->assertDatabaseMissing('jobs', [
        'id' => $job->id,
    ]);
});

test('user cannot access another users job', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $job = Job::factory()->create([
        'user_id' => $userA->id,
    ]);

    $response = $this->actingAs($userB)
        ->getJson('/api/jobs/' . $job->id);

    $response->assertStatus(403);

});
test('user can only see their own jobs', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    Job::factory()->create([
        'user_id' => $userA->id,
        'title' => 'User A Job',
    ]);

    Job::factory()->create([
        'user_id' => $userB->id,
        'title' => 'User B Job',
    ]);

    $response = $this->actingAs($userA)
        ->getJson('/api/jobs');

    $response->assertStatus(200)
        ->assertJsonCount(1, 'data')
        ->assertJsonFragment([
            'title' => 'User A Job',
        ])
        ->assertJsonMissing([
            'title' => 'User B Job',
        ]);
});

test('authenticated user can paginate jobs', function () {
    $user = \App\Models\User::factory()->create();

    \App\Models\Job::factory()
        ->count(12)
        ->create(['user_id' => $user->id]);

    $response = $this->actingAs($user, 'sanctum')
        ->getJson('/api/jobs?page=1');

    $response->assertOk()
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('meta.current_page', 1)
        ->assertJsonPath('meta.per_page', 10)
        ->assertJsonPath('meta.total', 12)
        ->assertJsonPath('meta.last_page', 2);
});
test('authenticated user can search jobs', function () {
    $user = User::factory()->create();

    Job::factory()->create([
        'user_id' => $user->id,
        'title' => 'Senior Laravel Developer',
        'company_name' => 'ABC Technologies',
        'location' => 'Remote India',
    ]);

    Job::factory()->create([
        'user_id' => $user->id,
        'title' => 'PHP Developer',
        'company_name' => 'XYZ Solutions',
        'location' => 'Delhi',
    ]);

    $response = $this->actingAs($user, 'sanctum')
        ->getJson('/api/jobs?search=Laravel');

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'Senior Laravel Developer');
});
test('user cannot search other users jobs', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    Job::factory()->create([
        'user_id' => $userB->id,
        'title' => 'Senior Laravel Developer',
        'company_name' => 'ABC Technologies',
        'location' => 'Remote India',
    ]);

    $response = $this->actingAs($userA, 'sanctum')
        ->getJson('/api/jobs?search=Laravel');

    $response->assertOk()
        ->assertJsonCount(0, 'data')
        ->assertJsonPath('meta.total', 0);
});
test('authenticated user can filter jobs by employment type and status', function () {
    $user = User::factory()->create();

    Job::factory()->create([
        'user_id' => $user->id,
        'employment_type' => 'full-time',
        'status' => 'draft',
    ]);

    Job::factory()->create([
        'user_id' => $user->id,
        'employment_type' => 'part-time',
        'status' => 'published',
    ]);

    $response = $this->actingAs($user, 'sanctum')
        ->getJson('/api/jobs?employment_type=full-time&status=draft');

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.employment_type', 'full-time')
        ->assertJsonPath('data.0.status', 'draft');
});
test('authenticated user can filter jobs by salary range', function () {
    $user = User::factory()->create();

    Job::factory()->create([
        'user_id' => $user->id,
        'salary_min' => 800000,
        'salary_max' => 1200000,
    ]);

    Job::factory()->create([
        'user_id' => $user->id,
        'salary_min' => 1500000,
        'salary_max' => 2000000,
    ]);

    $response = $this->actingAs($user, 'sanctum')
        ->getJson('/api/jobs?salary_min=1000000&salary_max=1300000');

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.salary_min', 800000);
});

test('authenticated user can sort jobs by highest salary', function () {
    $user = \App\Models\User::factory()->create();

    \App\Models\Job::factory()->create([
        'user_id' => $user->id,
        'salary_min' => 20000,
        'salary_max' => 30000,
    ]);

    \App\Models\Job::factory()->create([
        'user_id' => $user->id,
        'salary_min' => 50000,
        'salary_max' => 70000,
    ]);

    $response = $this->actingAs($user, 'sanctum')
        ->getJson('/api/jobs?sort=salary_high');

    $response->assertOk()
        ->assertJsonPath('data.0.salary_max', 70000)
        ->assertJsonPath('data.1.salary_max', 30000);
});
test('authenticated user cannot use invalid sorting option', function () {
    $user = \App\Models\User::factory()->create();

    $response = $this->actingAs($user, 'sanctum')
        ->getJson('/api/jobs?sort=invalid');

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['sort']);
});

test('authenticated user can sort jobs by oldest first', function () {
    $user = \App\Models\User::factory()->create();

    $oldJob = \App\Models\Job::factory()->create([
        'user_id' => $user->id,
        'created_at' => now()->subDays(5),
    ]);

    $newJob = \App\Models\Job::factory()->create([
        'user_id' => $user->id,
        'created_at' => now(),
    ]);

    $response = $this->actingAs($user, 'sanctum')
        ->getJson('/api/jobs?sort=oldest');

    $response->assertOk()
        ->assertJsonPath('data.0.id', $oldJob->id)
        ->assertJsonPath('data.1.id', $newJob->id);
});