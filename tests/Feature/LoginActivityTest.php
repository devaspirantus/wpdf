<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginActivityTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_creates_a_login_record_with_ip_and_user_agent(): void
    {
        $user = User::factory()->create();

        $this->withHeaders(['User-Agent' => 'Mozilla Test Agent/1.0'])
            ->post('/login', [
                'email' => $user->email,
                'password' => 'password',
            ]);

        $this->assertDatabaseCount('logins', 1);

        $login = $user->logins()->first();
        $this->assertNotNull($login);
        $this->assertTrue($login->ip_address !== '');
        $this->assertSame('Mozilla Test Agent/1.0', $login->user_agent);
        $this->assertNotNull($login->login_at);
        $this->assertNull($login->logout_at);
    }

    public function test_failed_login_does_not_create_a_login_record(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertDatabaseCount('logins', 0);
    }

    public function test_logout_closes_the_most_recent_open_login(): void
    {
        $user = User::factory()->create();
        $open = $user->logins()->create([
            'ip_address' => '10.0.0.1',
            'user_agent' => 'Mozilla Test Agent/1.0',
            'login_at' => now()->subMinutes(30),
        ]);

        $this->actingAs($user)->post(route('logout'));

        $this->assertNull($user->logins()->whereNull('logout_at')->first());
        $this->assertNotNull($open->fresh()->logout_at);
    }

    public function test_logout_keeps_older_open_logins_open(): void
    {
        $user = User::factory()->create();
        $older = $user->logins()->create([
            'ip_address' => '10.0.0.1',
            'user_agent' => 'Mozilla Test Agent/1.0',
            'login_at' => now()->subHours(2),
        ]);
        $recent = $user->logins()->create([
            'ip_address' => '10.0.0.2',
            'user_agent' => 'Mozilla Test Agent/1.0',
            'login_at' => now()->subMinutes(5),
        ]);

        $this->actingAs($user)->post(route('logout'));

        $this->assertNotNull($recent->fresh()->logout_at);
        $this->assertNull($older->fresh()->logout_at);
    }

    public function test_logout_without_open_login_creates_no_record(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('logout'));

        $this->assertDatabaseCount('logins', 0);
    }
}
