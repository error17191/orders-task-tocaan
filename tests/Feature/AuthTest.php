<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test user registration with valid data.
     */
    public function test_user_can_register_with_valid_data(): void
    {
        $userData = [
            'name' => 'Mohamed Younes',
            'email' => 'mohamed.younes@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $response = $this->postJson('/api/auth/register', $userData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'user' => [
                    'id',
                    'name',
                    'email',
                    'created_at',
                    'updated_at',
                ],
                'access_token',
                'token_type',
                'expires_in',
            ])
            ->assertJson([
                'message' => 'User successfully registered',
                'token_type' => 'bearer',
                'user' => [
                    'name' => 'Mohamed Younes',
                    'email' => 'mohamed.younes@example.com',
                ],
            ]);

        // Verify user was created in database
        $this->assertDatabaseHas('users', [
            'email' => 'mohamed.younes@example.com',
            'name' => 'Mohamed Younes',
        ]);

        // Verify password is hashed
        $user = User::where('email', 'mohamed.younes@example.com')->first();
        $this->assertTrue(Hash::check('password123', $user->password));
    }

    /**
     * Test registration fails with duplicate email.
     */
    public function test_user_registration_fails_with_duplicate_email(): void
    {
        User::factory()->create(['email' => 'mohamed.younes@example.com']);

        $userData = [
            'name' => 'Ahmed Ali',
            'email' => 'mohamed.younes@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $response = $this->postJson('/api/auth/register', $userData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    /**
     * Test registration fails with missing required fields.
     */
    public function test_user_registration_fails_with_missing_fields(): void
    {
        $response = $this->postJson('/api/auth/register', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    /**
     * Test registration fails with invalid email format.
     */
    public function test_user_registration_fails_with_invalid_email(): void
    {
        $userData = [
            'name' => 'Mohamed Younes',
            'email' => 'invalid-email',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $response = $this->postJson('/api/auth/register', $userData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    /**
     * Test registration fails when password confirmation doesn't match.
     */
    public function test_user_registration_fails_with_password_mismatch(): void
    {
        $userData = [
            'name' => 'Mohamed Younes',
            'email' => 'mohamed.younes@example.com',
            'password' => 'password123',
            'password_confirmation' => 'differentpassword',
        ];

        $response = $this->postJson('/api/auth/register', $userData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    /**
     * Test registration fails with short password.
     */
    public function test_user_registration_fails_with_short_password(): void
    {
        $userData = [
            'name' => 'Mohamed Younes',
            'email' => 'mohamed.younes@example.com',
            'password' => 'short',
            'password_confirmation' => 'short',
        ];

        $response = $this->postJson('/api/auth/register', $userData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    /**
     * Test user can login with valid credentials.
     */
    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'mohamed.younes@example.com',
            'password' => Hash::make('password123'),
        ]);

        $credentials = [
            'email' => 'mohamed.younes@example.com',
            'password' => 'password123',
        ];

        $response = $this->postJson('/api/auth/login', $credentials);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'access_token',
                'token_type',
                'expires_in',
                'user' => [
                    'id',
                    'name',
                    'email',
                    'created_at',
                    'updated_at',
                ],
            ])
            ->assertJson([
                'token_type' => 'bearer',
                'user' => [
                    'id' => $user->id,
                    'email' => 'mohamed.younes@example.com',
                ],
            ]);

        // Verify token is valid
        $this->assertNotEmpty($response->json('access_token'));
    }

    /**
     * Test login fails with invalid email.
     */
    public function test_user_login_fails_with_invalid_email(): void
    {
        $credentials = [
            'email' => 'nonexistent@example.com',
            'password' => 'password123',
        ];

        $response = $this->postJson('/api/auth/login', $credentials);

        $response->assertStatus(401)
            ->assertJson([
                'message' => 'Invalid email or password',
            ]);
    }

    /**
     * Test login fails with invalid password.
     */
    public function test_user_login_fails_with_invalid_password(): void
    {
        $user = User::factory()->create([
            'email' => 'mohamed.younes@example.com',
            'password' => Hash::make('password123'),
        ]);

        $credentials = [
            'email' => 'mohamed.younes@example.com',
            'password' => 'wrongpassword',
        ];

        $response = $this->postJson('/api/auth/login', $credentials);

        $response->assertStatus(401)
            ->assertJson([
                'message' => 'Invalid email or password',
            ]);
    }

    /**
     * Test login fails with missing credentials.
     */
    public function test_user_login_fails_with_missing_credentials(): void
    {
        $response = $this->postJson('/api/auth/login', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);
    }

    /**
     * Test login fails with invalid email format.
     */
    public function test_user_login_fails_with_invalid_email_format(): void
    {
        $credentials = [
            'email' => 'invalid-email',
            'password' => 'password123',
        ];

        $response = $this->postJson('/api/auth/login', $credentials);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    /**
     * Test authenticated user can get their profile.
     */
    public function test_authenticated_user_can_get_profile(): void
    {
        $user = User::factory()->create();
        // Fetch from database to simulate real usage (clears wasRecentlyCreated flag)
        $user = User::find($user->id);

        $token = auth('api')->login($user);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/auth/me');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'id',
                'name',
                'email',
                'created_at',
                'updated_at',
            ])
            ->assertJson([
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ]);
    }

    /**
     * Test unauthenticated user cannot get profile.
     */
    public function test_unauthenticated_user_cannot_get_profile(): void
    {
        $response = $this->getJson('/api/auth/me');

        $response->assertStatus(401);
    }

    /**
     * Test registration returns correct expires_in value.
     */
    public function test_registration_returns_correct_expires_in(): void
    {
        $userData = [
            'name' => 'Mohamed Younes',
            'email' => 'mohamed.younes@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $response = $this->postJson('/api/auth/register', $userData);

        $expectedExpiresIn = config('jwt.ttl') * 60; // Convert minutes to seconds

        $response->assertStatus(201)
            ->assertJson([
                'expires_in' => $expectedExpiresIn,
            ]);
    }

    /**
     * Test login returns correct expires_in value.
     */
    public function test_login_returns_correct_expires_in(): void
    {
        $user = User::factory()->create([
            'email' => 'mohamed.younes@example.com',
            'password' => Hash::make('password123'),
        ]);

        $credentials = [
            'email' => 'mohamed.younes@example.com',
            'password' => 'password123',
        ];

        $response = $this->postJson('/api/auth/login', $credentials);

        $expectedExpiresIn = config('jwt.ttl') * 60; // Convert minutes to seconds

        $response->assertStatus(200)
            ->assertJson([
                'expires_in' => $expectedExpiresIn,
            ]);
    }
}

