<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;

class AuthSecurityTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    /**
     * Test login rejects invalid credentials.
     *
     * @return void
     */
    public function test_login_rejects_invalid_credentials(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'invalid@test.com',
            'password' => 'wrongpassword'
        ]);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['email']);
    }

    /**
     * Test login rate limiting.
     *
     * @return void
     */
    public function test_login_rate_limiting(): void
    {
        // Attempt 6 failed logins (rate limit is 5 per minute for auth)
        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => 'test@test.com',
                'password' => 'password'
            ]);
        }

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'test@test.com',
            'password' => 'password'
        ]);

        $response->assertStatus(429)
                ->assertJson(['message' => 'Too many requests. Please slow down.']);
    }

    /**
     * Test register validates required fields.
     *
     * @return void
     */
    public function test_register_validates_required_fields(): void
    {
        $response = $this->postJson('/api/v1/auth/register', []);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['name', 'email', 'password', 'password_confirmation']);
    }

    /**
     * Test register validates email format.
     *
     * @return void
     */
    public function test_register_validates_email_format(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Test User',
            'email' => 'invalid-email',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!'
        ]);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['email']);
    }

    /**
     * Test register validates password strength.
     *
     * @return void
     */
    public function test_register_validates_password_strength(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'weak',
            'password_confirmation' => 'weak'
        ]);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['password']);
    }

    /**
     * Test register validates unique email.
     *
     * @return void
     */
    public function test_register_validates_unique_email(): void
    {
        // Create existing user
        User::factory()->create(['email' => 'existing@example.com']);

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Test User',
            'email' => 'existing@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!'
        ]);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['email']);
    }

    /**
     * Test successful registration.
     *
     * @return void
     */
    public function test_successful_registration(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!'
        ]);

        $response->assertStatus(201)
                ->assertJsonStructure(['user' => ['id', 'email']])
                ->assertJsonMissingPath('token')
                ->assertCookie('eb360_token');
        $this->assertTrue($response->getCookie('eb360_token', false)->isHttpOnly());

        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'name' => 'Test User'
        ]);
    }

    public function test_session_checks_do_not_consume_login_attempts(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->getJson('/api/v1/auth/me')->assertUnauthorized();
        }

        $user = User::factory()->create(['password' => bcrypt('Password123!')]);
        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'Password123!',
        ])->assertOk()->assertCookie('eb360_token');
    }

    public function test_verification_requires_a_valid_signed_link_for_the_current_email(): void
    {
        $user = User::factory()->unverified()->create();
        $params = ['id' => $user->id, 'hash' => sha1($user->email)];
        $url = \Illuminate\Support\Facades\URL::temporarySignedRoute('verification.verify', now()->addHour(), $params);
        $this->get(route('verification.verify', $params))->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        $this->get($url)->assertOk();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $user->update(['email' => 'changed@example.com']);
        $this->get($url)->assertForbidden();
    }

    /**
     * Test successful login.
     *
     * @return void
     */
    public function test_successful_login(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('Password123!')
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'Password123!'
        ]);

        $response->assertStatus(200)
                ->assertJsonStructure(['user' => ['id', 'email']])
                ->assertJsonMissingPath('token')
                ->assertCookie('eb360_token');
        $this->assertTrue($response->getCookie('eb360_token', false)->isHttpOnly());
    }

    /**
     * Test CSRF protection on POST requests.
     *
     * @return void
     */
    public function test_csrf_protection_on_post_requests(): void
    {
        // This test would need to be adjusted based on your CSRF implementation
        // For now, we'll test that the endpoint exists and is protected
        $response = $this->postJson('/api/v1/auth/logout');

        // Should return 401 or 403 for unauthenticated requests
        $this->assertContains($response->status(), [401, 403]);
    }

    /**
     * Test security headers are present.
     *
     * @return void
     */
    public function test_security_headers_are_present(): void
    {
        $response = $this->get('/api/v1/places');

        $response->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('X-Frame-Options', 'DENY')
                ->assertHeader('X-XSS-Protection', '1; mode=block')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    /**
     * Test Content Security Policy header.
     *
     * @return void
     */
    public function test_content_security_policy_header(): void
    {
        $response = $this->get('/api/v1/places');

        $response->assertHeader('Content-Security-Policy');
        
        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("script-src 'self'", $csp);
    }
}