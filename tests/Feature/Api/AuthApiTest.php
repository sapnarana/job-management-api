<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('user can register successfully', function () {
    $response = $this->postJson('/api/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('success', true)
        ->assertJsonPath('message', 'User registered successfully.')
        ->assertJsonPath('user.email', 'test@example.com');

    $this->assertDatabaseHas('users', [
        'email' => 'test@example.com',
    ]);

    expect($response->json('token'))->not->toBeEmpty();
});
test('user cannot register with an existing email', function () {
    \App\Models\User::factory()->create([
        'email' => 'test@example.com',
    ]);

    $response = $this->postJson('/api/register', [
        'name' => 'Another User',
        'email' => 'test@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['email']);
});
test('user can login successfully', function () {
    $user = \App\Models\User::factory()->create([
        'email' => 'login@example.com',
        'password' => bcrypt('password123'),
    ]);

    $response = $this->postJson('/api/login', [
        'email' => 'login@example.com',
        'password' => 'password123',
    ]);

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('message', 'Login successful.')
        ->assertJsonPath('user.email', 'login@example.com');

    expect($response->json('token'))->not->toBeEmpty();
});
test('user cannot login with incorrect password', function () {
    $user = \App\Models\User::factory()->create([
        'email' => 'login@example.com',
        'password' => bcrypt('password123'),
    ]);

    $response = $this->postJson('/api/login', [
        'email' => 'login@example.com',
        'password' => 'wrongpassword',
    ]);

    $response->assertStatus(401)
        ->assertJson([
            'success' => false,
            'message' => 'Invalid email or password.',
        ]);
});
test('user can logout successfully', function () {
    $user = \App\Models\User::factory()->create();

    $token = $user->createToken('auth_token');

    $response = $this->withToken($token->plainTextToken)
        ->postJson('/api/logout');

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'message' => 'Logged out successfully.',
        ]);

    $this->assertDatabaseMissing('personal_access_tokens', [
        'id' => $token->accessToken->id,
    ]);
});

test('registration requires a confirmed password of at least 8 characters', function () {
    $response = $this->postJson('/api/register', [
        'name' => 'Test User',
        'email' => 'weak@example.com',
        'password' => '123',
        'password_confirmation' => '456',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['password']);
});
test('user cannot register with an invalid email', function () {
    $response = $this->postJson('/api/register', [
        'name' => 'Test User',
        'email' => 'invalid-email',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['email']);
});
test('login requires email and password', function () {
    $response = $this->postJson('/api/login', []);

    $response->assertStatus(422)
        ->assertJsonValidationErrors([
            'email',
            'password',
        ]);
});
test('unauthenticated user cannot logout', function () {
    $response = $this->postJson('/api/logout');

    $response->assertStatus(401)
        ->assertJson([
            'message' => 'Unauthenticated.',
        ]);
});
test('revoked token cannot access protected routes', function () {
    $user = \App\Models\User::factory()->create();

    $token = $user->createToken('auth_token');

    $this->withToken($token->plainTextToken)
        ->postJson('/api/logout')
        ->assertStatus(200);
        
    \Illuminate\Support\Facades\Auth::forgetGuards();

    $response = $this->withToken($token->plainTextToken)
        ->getJson('/api/jobs');

    $response->assertStatus(401);
});