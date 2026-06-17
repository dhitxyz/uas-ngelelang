<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test firebase authentication endpoint failure with invalid or empty token.
     */
    public function test_firebase_login_fails_with_invalid_token()
    {
        // Set Firebase Project ID env for testing
        config(['services.firebase.project_id' => 'test-project']);
        putenv('FIREBASE_PROJECT_ID=test-project');

        $response = $this->postJson('/api/auth/firebase', [
            'id_token' => 'invalid.token.structure'
        ]);

        $response->assertStatus(401);
        $response->assertJsonStructure(['message']);
    }

    /**
     * Test firebase authentication endpoint missing token validation.
     */
    public function test_firebase_login_requires_token()
    {
        $response = $this->postJson('/api/auth/firebase', []);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['id_token']);
    }
}
