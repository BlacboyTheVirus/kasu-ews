<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

uses(RefreshDatabase::class);

beforeEach(function () {
    RateLimiter::clear('test@example.com|127.0.0.1');
});

afterEach(function () {
    RateLimiter::clear('test@example.com|127.0.0.1');
});

// Registration Tests
test('user can register with valid data', function () {
    $userData = [
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ];

    $response = $this->postJson('/api/auth/register', $userData);

    $response
        ->assertStatus(201)
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'user' => [
                    'id',
                    'name',
                    'email',
                    'email_verified_at',
                    'created_at',
                    'updated_at',
                ],
                'token',
                'token_type',
            ],
            'errors',
            'meta',
        ])
        ->assertJson([
            'success' => true,
            'message' => 'User registered successfully',
            'data' => [
                'user' => [
                    'name' => 'John Doe',
                    'email' => 'john@example.com',
                ],
                'token_type' => 'Bearer',
            ],
        ]);

    $this->assertDatabaseHas('users', [
        'name' => 'John Doe',
        'email' => 'john@example.com',
    ]);

    $this->assertDatabaseHas('personal_access_tokens', [
        'tokenable_type' => User::class,
    ]);
});

test('registration requires all fields', function () {
    $response = $this->postJson('/api/auth/register', []);

    $response
        ->assertStatus(422)
        ->assertJsonValidationErrors(['name', 'email', 'password']);
});

test('registration requires valid email', function () {
    $userData = [
        'name' => 'John Doe',
        'email' => 'invalid-email',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ];

    $response = $this->postJson('/api/auth/register', $userData);

    $response
        ->assertStatus(422)
        ->assertJsonValidationErrors(['email']);
});

test('registration requires unique email', function () {
    User::factory()->create(['email' => 'john@example.com']);

    $userData = [
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ];

    $response = $this->postJson('/api/auth/register', $userData);

    $response
        ->assertStatus(422)
        ->assertJsonValidationErrors(['email']);
});

test('registration requires password confirmation', function () {
    $userData = [
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'password' => 'password123',
        'password_confirmation' => 'differentpassword',
    ];

    $response = $this->postJson('/api/auth/register', $userData);

    $response
        ->assertStatus(422)
        ->assertJsonValidationErrors(['password']);
});

test('registration requires minimum password length', function () {
    $userData = [
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'password' => '123',
        'password_confirmation' => '123',
    ];

    $response = $this->postJson('/api/auth/register', $userData);

    $response
        ->assertStatus(422)
        ->assertJsonValidationErrors(['password']);
});

// Login Tests
test('user can login with valid credentials', function () {
    $user = User::factory()->create([
        'email' => 'john@example.com',
        'password' => Hash::make('password123'),
    ]);

    $loginData = [
        'email' => 'john@example.com',
        'password' => 'password123',
    ];

    $response = $this->postJson('/api/auth/login', $loginData);

    $response
        ->assertStatus(200)
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'user' => [
                    'id',
                    'name',
                    'email',
                    'email_verified_at',
                    'created_at',
                    'updated_at',
                ],
                'token',
                'token_type',
            ],
            'errors',
            'meta',
        ])
        ->assertJson([
            'success' => true,
            'message' => 'Login successful',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'email' => 'john@example.com',
                ],
                'token_type' => 'Bearer',
            ],
        ]);

    $this->assertDatabaseHas('personal_access_tokens', [
        'tokenable_type' => User::class,
        'tokenable_id' => $user->id,
    ]);
});

test('login fails with invalid credentials', function () {
    User::factory()->create([
        'email' => 'john@example.com',
        'password' => Hash::make('password123'),
    ]);

    $loginData = [
        'email' => 'john@example.com',
        'password' => 'wrongpassword',
    ];

    $response = $this->postJson('/api/auth/login', $loginData);

    $response
        ->assertStatus(422)
        ->assertJsonValidationErrors(['email']);
});

test('login requires email and password', function () {
    $response = $this->postJson('/api/auth/login', []);

    $response
        ->assertStatus(422)
        ->assertJsonValidationErrors(['email', 'password']);
});

test('login revokes existing tokens', function () {
    $user = User::factory()->create([
        'email' => 'john@example.com',
        'password' => Hash::make('password123'),
    ]);

    // Create existing token
    $oldToken = $user->createToken('old-token')->plainTextToken;

    $loginData = [
        'email' => 'john@example.com',
        'password' => 'password123',
    ];

    $response = $this->postJson('/api/auth/login', $loginData);

    $response->assertStatus(200);

    // Old token should be revoked
    $this->assertDatabaseMissing('personal_access_tokens', [
        'tokenable_id' => $user->id,
        'name' => 'old-token',
    ]);

    // New token should exist
    $this->assertDatabaseHas('personal_access_tokens', [
        'tokenable_id' => $user->id,
        'name' => 'auth-token',
    ]);
});

// Logout Tests
test('authenticated user can logout', function () {
    $user = User::factory()->create();
    $token = $user->createToken('auth-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => 'Bearer '.$token,
    ])->postJson('/api/auth/logout');

    $response
        ->assertStatus(200)
        ->assertJson([
            'success' => true,
            'message' => 'Logout successful',
            'data' => null,
        ]);

    // Token should be revoked
    $this->assertDatabaseMissing('personal_access_tokens', [
        'tokenable_id' => $user->id,
    ]);
});

test('logout requires authentication', function () {
    $response = $this->postJson('/api/auth/logout');

    $response->assertStatus(401);
});

// Me endpoint tests
test('authenticated user can get profile', function () {
    $user = User::factory()->create();
    $token = $user->createToken('auth-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => 'Bearer '.$token,
    ])->getJson('/api/auth/me');

    $response
        ->assertStatus(200)
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'id',
                'name',
                'email',
                'email_verified_at',
                'created_at',
                'updated_at',
            ],
            'errors',
            'meta',
        ])
        ->assertJson([
            'success' => true,
            'message' => 'User profile retrieved successfully',
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ]);
});

test('me endpoint requires authentication', function () {
    $response = $this->getJson('/api/auth/me');

    $response->assertStatus(401);
});

// Token refresh tests
test('authenticated user can refresh token', function () {
    $user = User::factory()->create();
    $token = $user->createToken('auth-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => 'Bearer '.$token,
    ])->postJson('/api/auth/refresh');

    $response
        ->assertStatus(200)
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'user' => [
                    'id',
                    'name',
                    'email',
                ],
                'token',
                'token_type',
            ],
            'errors',
            'meta',
        ])
        ->assertJson([
            'success' => true,
            'message' => 'Token refreshed successfully',
            'data' => [
                'token_type' => 'Bearer',
            ],
        ]);

    // Should have a new token
    $this->assertDatabaseHas('personal_access_tokens', [
        'tokenable_id' => $user->id,
        'name' => 'auth-token',
    ]);
});

test('refresh token requires authentication', function () {
    $response = $this->postJson('/api/auth/refresh');

    $response->assertStatus(401);
});

// Revoke all tokens tests
test('authenticated user can revoke all tokens', function () {
    $user = User::factory()->create();
    $token1 = $user->createToken('token1')->plainTextToken;
    $token2 = $user->createToken('token2')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => 'Bearer '.$token1,
    ])->postJson('/api/auth/revoke-all');

    $response
        ->assertStatus(200)
        ->assertJson([
            'success' => true,
            'message' => 'All tokens revoked successfully',
            'data' => null,
        ]);

    // All tokens should be revoked
    $this->assertDatabaseMissing('personal_access_tokens', [
        'tokenable_id' => $user->id,
    ]);
});

test('revoke all tokens requires authentication', function () {
    $response = $this->postJson('/api/auth/revoke-all');

    $response->assertStatus(401);
});

// Rate limiting tests
test('registration is rate limited', function () {
    // Attempt to register multiple times quickly
    $userData = [
        'name' => 'John Doe',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ];

    // First 5 should succeed or fail normally
    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/auth/register', array_merge($userData, ['email' => "john{$i}@example.com"]));
    }

    // 6th attempt should be rate limited
    $response = $this->postJson('/api/auth/register', array_merge($userData, ['email' => 'john6@example.com']));
    $response->assertStatus(429);
});

test('login is rate limited', function () {
    $user = User::factory()->create([
        'email' => 'john@example.com',
        'password' => Hash::make('password123'),
    ]);

    $loginData = [
        'email' => 'john@example.com',
        'password' => 'wrongpassword', // Intentionally wrong to trigger rate limiting
    ];

    // Make multiple failed login attempts
    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/auth/login', $loginData);
    }

    // 6th attempt should be rate limited
    $response = $this->postJson('/api/auth/login', $loginData);
    $response->assertStatus(429);
});
