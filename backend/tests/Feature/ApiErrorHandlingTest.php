<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class ApiErrorHandlingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.debug' => false,
            'jwt.secret' => bin2hex(random_bytes(32)),
            'jwt.ttl' => 60,
            'jwt.blacklist_enabled' => true,
        ]);
    }

    public function test_unauthenticated_api_request_returns_json_without_accept_header(): void
    {
        $this->get('/api/auth/me')
            ->assertUnauthorized()
            ->assertHeader(
                'Content-Type',
                'application/json'
            )
            ->assertJsonStructure([
                'message',
            ])
            ->assertJsonMissingPath('trace');
    }

    public function test_unknown_api_endpoint_returns_json(): void
    {
        $this->get('/api/unknown-endpoint')
            ->assertNotFound()
            ->assertHeader(
                'Content-Type',
                'application/json'
            )
            ->assertJsonStructure([
                'message',
            ])
            ->assertJsonMissingPath('trace');
    }

    public function test_unsupported_http_method_returns_json(): void
    {
        $this->get('/api/auth/register')
            ->assertStatus(405)
            ->assertHeader(
                'Content-Type',
                'application/json'
            )
            ->assertJsonStructure([
                'message',
            ])
            ->assertJsonMissingPath('trace');
    }

    public function test_validation_errors_return_json_without_accept_header(): void
    {
        $this->post('/api/auth/register', [
            'nama' => '',
            'email' => '',
            'password' => '',
        ])->assertUnprocessable()
            ->assertHeader(
                'Content-Type',
                'application/json'
            )
            ->assertJsonStructure([
                'message',
                'errors',
            ])
            ->assertJsonValidationErrors([
                'nama',
                'email',
                'password',
            ])
            ->assertJsonMissingPath('trace');
    }

    public function test_server_error_does_not_expose_internal_details(): void
    {
        Route::get('/api/__test/server-error', function () {
            throw new RuntimeException(
                'INTERNAL_TEST_ERROR_DETAILS'
            );
        })->middleware('api');

        $this->get('/api/__test/server-error')
            ->assertStatus(500)
            ->assertHeader(
                'Content-Type',
                'application/json'
            )
            ->assertExactJson([
                'message' => 'Server Error',
            ])
            ->assertJsonMissingPath('exception')
            ->assertJsonMissingPath('file')
            ->assertJsonMissingPath('line')
            ->assertJsonMissingPath('trace')
            ->assertDontSee(
                'INTERNAL_TEST_ERROR_DETAILS',
                false
            );
    }
}
