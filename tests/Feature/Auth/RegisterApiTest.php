<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('user can register via api', function () {
    $userData = [
        'name' => 'Test User',
        'email' => 'newuser@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ];

    $response = $this->postJson('/api/register', $userData);

    $response->assertStatus(201) // 201 Created
        ->assertJsonStructure([
            'user' => ['id', 'name', 'email'],
            'token'
        ])
        ->assertJson([
            'user' => [
                'name' => 'Test User',
                'email' => 'newuser@example.com',
            ],
        ]);

    $this->assertDatabaseHas('users', [
        'email' => 'newuser@example.com',
    ]);

    expect($response->json('token'))->not->toBeEmpty();
    $this->assertAuthenticated();
});

test('registration requires name, email and password', function () {
    $response = $this->postJson('/api/register', []);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['name', 'email', 'password']);
});

test('registration requires a valid email', function () {
    $response = $this->postJson('/api/register', [
        'name' => 'Test User',
        'email' => 'not-an-email',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['email']);
});

test('registration requires unique email', function () {
    User::factory()->create(['email' => 'existing@example.com']);

    $response = $this->postJson('/api/register', [
        'name' => 'Test User',
        'email' => 'existing@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['email']);
});

test('registration requires password confirmation', function () {
    $response = $this->postJson('/api/register', [
        'name' => 'Test User',
        'email' => 'new@example.com',
        'password' => 'password123',
        'password_confirmation' => 'wrong-confirmation',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['password']);
});

test('registration password must be at least 8 characters', function () {
    $response = $this->postJson('/api/register', [
        'name' => 'Test User',
        'email' => 'new@example.com',
        'password' => 'short',
        'password_confirmation' => 'short',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['password']);
});

test('register endpoint requires guest middleware', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user, 'sanctum')
        ->postJson('/api/register', [
            'name' => 'New User',
            'email' => 'another@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

    // Має бути редирект або статус 302/403, оскільки залогінений юзер не може реєструватися
    $response->assertStatus(302);
});

test('register response does not expose sensitive data', function () {
    $userData = [
        'name' => 'Secure User',
        'email' => 'secure@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ];

    $response = $this->postJson('/api/register', $userData);
    $responseData = $response->json();

    expect($responseData['user'])->not->toHaveKey('password');
    expect($responseData['user'])->not->toHaveKey('remember_token');
});