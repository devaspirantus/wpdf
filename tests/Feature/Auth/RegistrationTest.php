<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_self_service_registration_is_closed_off(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_registration_endpoint_does_not_create_users(): void
    {
        $this->post('/register', [
            'name' => 'Self Registered',
            'email' => 'self@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertNotFound();

        $this->assertNull(User::query()->where('email', 'self@example.com')->first());
        $this->assertGuest();
    }
}
