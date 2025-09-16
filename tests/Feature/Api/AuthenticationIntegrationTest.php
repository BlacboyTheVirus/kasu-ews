<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('user can register, login, and access protected routes', function () {
    // 1. Register a new user
    $userData = [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ];

    $registerResponse = $this->postJson('/api/auth/register', $userData);

    $registerResponse
        ->assertStatus(201)
        ->assertJsonStructure([
            'data' => [
                'user',
                'token',
                'token_type',
            ],
        ]);

    $token = $registerResponse->json('data.token');

    // 2. Verify user can access their profile
    $profileResponse = $this->withHeaders([
        'Authorization' => 'Bearer '.$token,
    ])->getJson('/api/auth/me');

    $profileResponse
        ->assertStatus(200)
        ->assertJson([
            'data' => [
                'email' => 'test@example.com',
                'name' => 'Test User',
            ],
        ]);

    // 3. Verify user can access protected dataset routes
    $datasetsResponse = $this->withHeaders([
        'Authorization' => 'Bearer '.$token,
    ])->getJson('/api/datasets');

    $datasetsResponse
        ->assertStatus(200)
        ->assertJsonStructure([
            'success',
            'message',
            'data',
            'errors',
            'meta',
        ]);

    // 4. Verify user can access the existing /user endpoint
    $userResponse = $this->withHeaders([
        'Authorization' => 'Bearer '.$token,
    ])->getJson('/api/user');

    $userResponse
        ->assertStatus(200)
        ->assertJson([
            'email' => 'test@example.com',
            'name' => 'Test User',
        ]);
});

test('user cannot access protected routes without authentication', function () {
    // Try to access protected routes without authentication
    $responses = [
        $this->getJson('/api/datasets'),
        $this->getJson('/api/user'),
        $this->getJson('/api/auth/me'),
        $this->postJson('/api/auth/logout'),
    ];

    foreach ($responses as $response) {
        $response->assertStatus(401);
    }
});

test('user cannot access protected routes with invalid token', function () {
    $invalidToken = 'invalid-token-here';

    $responses = [
        $this->withHeaders(['Authorization' => 'Bearer '.$invalidToken])->getJson('/api/datasets'),
        $this->withHeaders(['Authorization' => 'Bearer '.$invalidToken])->getJson('/api/user'),
        $this->withHeaders(['Authorization' => 'Bearer '.$invalidToken])->getJson('/api/auth/me'),
    ];

    foreach ($responses as $response) {
        $response->assertStatus(401);
    }
});

test('user can logout and then cannot access protected routes', function () {
    // Register and login user
    $user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => Hash::make('password123'),
    ]);

    $loginResponse = $this->postJson('/api/auth/login', [
        'email' => 'test@example.com',
        'password' => 'password123',
    ]);

    $token = $loginResponse->json('data.token');

    // Verify user can access protected route
    $this->withHeaders(['Authorization' => 'Bearer '.$token])
        ->getJson('/api/datasets')
        ->assertStatus(200);

    // Logout user
    $logoutResponse = $this->withHeaders(['Authorization' => 'Bearer '.$token])
        ->postJson('/api/auth/logout');

    $logoutResponse->assertStatus(200);

    // Verify token is no longer in database
    $this->assertDatabaseMissing('personal_access_tokens', [
        'tokenable_id' => $user->id,
    ]);

    // Verify user cannot access protected routes after logout
    $this->withHeaders(['Authorization' => 'Bearer '.$token])
        ->getJson('/api/datasets')
        ->assertStatus(401);
});

test('multiple users can have separate sessions', function () {
    // Create two users with specific emails
    $user1 = User::factory()->create([
        'name' => 'User One',
        'email' => 'user1@example.com',
        'password' => Hash::make('password123'),
    ]);
    $user2 = User::factory()->create([
        'name' => 'User Two',
        'email' => 'user2@example.com',
        'password' => Hash::make('password123'),
    ]);

    // Both users login
    $login1 = $this->postJson('/api/auth/login', [
        'email' => 'user1@example.com',
        'password' => 'password123',
    ]);

    $login2 = $this->postJson('/api/auth/login', [
        'email' => 'user2@example.com',
        'password' => 'password123',
    ]);

    $token1 = $login1->json('data.token');
    $token2 = $login2->json('data.token');

    // Both users can access their profiles
    $profile1 = $this->withHeaders(['Authorization' => 'Bearer '.$token1])
        ->getJson('/api/auth/me');

    $profile2 = $this->withHeaders(['Authorization' => 'Bearer '.$token2])
        ->getJson('/api/auth/me');

    $profile1->assertStatus(200)
        ->assertJson([
            'data' => [
                'email' => 'user1@example.com',
                'name' => 'User One',
            ],
        ]);

    $profile2->assertStatus(200)
        ->assertJson([
            'data' => [
                'email' => 'user2@example.com',
                'name' => 'User Two',
            ],
        ]);

    // User1 logs out - should not affect User2
    $this->withHeaders(['Authorization' => 'Bearer '.$token1])
        ->postJson('/api/auth/logout')
        ->assertStatus(200);

    // User1 cannot access anymore
    $this->withHeaders(['Authorization' => 'Bearer '.$token1])
        ->getJson('/api/auth/me')
        ->assertStatus(401);

    // User2 can still access
    $this->withHeaders(['Authorization' => 'Bearer '.$token2])
        ->getJson('/api/auth/me')
        ->assertStatus(200)
        ->assertJson([
            'data' => [
                'email' => 'user2@example.com',
            ],
        ]);
});
