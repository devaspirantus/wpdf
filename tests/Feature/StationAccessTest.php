<?php

namespace Tests\Feature;

use App\Enums\CaseStatus;
use App\Enums\Role;
use App\Models\User;
use App\Models\WorkerCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StationAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_review_user_can_access_the_review_station(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::review]));

        $this->get('/review')->assertOk();
    }

    public function test_reception_user_cannot_access_the_review_station(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::reception]));

        $this->get('/review')
            ->assertForbidden()
            ->assertSee('غير مصرح لك بالدخول لهذه المحطة');
    }

    public function test_theory_user_cannot_access_the_review_station(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::theory]));

        $this->get('/review')->assertForbidden();
    }

    public function test_practical_user_cannot_access_the_review_station(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::practical]));

        $this->get('/review')->assertForbidden();
    }

    public function test_other_roles_cannot_access_the_lab_stations(): void
    {
        $case = WorkerCase::create([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'عامل',
            'passport_number' => 'P-ACCESS',
            'ticket_number' => 'T-ACCESS',
            'status' => CaseStatus::theory,
        ]);
        $this->actingAs(User::factory()->create(['role' => Role::reception]));

        $this->get(route('theory'))->assertForbidden();
        $this->get(route('practical', $case))->assertForbidden();
    }

    public function test_user_without_a_role_cannot_access_a_station(): void
    {
        $this->actingAs(User::factory()->create(['role' => null]));

        $this->get(route('theory'))->assertForbidden();
    }

    public function test_admin_can_access_the_lab_stations(): void
    {
        $case = WorkerCase::create([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'عامل',
            'passport_number' => 'P-ADMIN-ACCESS',
            'ticket_number' => 'T-ADMIN-ACCESS',
            'status' => CaseStatus::theory,
        ]);
        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        $this->get(route('theory'))->assertOk();
        $this->get(route('practical', $case))->assertOk();
    }

    public function test_station_access_is_rechecked_on_livewire_updates(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::theory]));
        $html = $this->get(route('theory'))->assertOk()->getContent();
        $this->assertSame(1, preg_match('/wire:snapshot="([^"]+)"/', $html, $matches));
        $snapshot = html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $this->actingAs(User::factory()->create(['role' => Role::reception]));
        $this->withHeader('X-Livewire', 'true')->postJson(route('default-livewire.update'), [
            'components' => [[
                'snapshot' => $snapshot,
                'updates' => (object) [],
                'calls' => [['path' => '', 'method' => '$refresh', 'params' => []]],
            ]],
        ])->assertForbidden();
    }
}
