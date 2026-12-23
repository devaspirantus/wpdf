<?php

namespace Tests\Feature\Security;

use App\Actions\StoreCaseDocument;
use App\Enums\CaseStatus;
use App\Enums\Station;
use App\Livewire\PracticalStation;
use App\Livewire\TheoryStation;
use App\Models\CaseReturn;
use App\Models\User;
use App\Models\WorkerCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    private User $authUser;

    private function as(string $role): User
    {
        $this->authUser = User::factory()->create(['role' => $role]);
        $this->actingAs($this->authUser);

        return $this->authUser;
    }

    private function makeCase(CaseStatus $status, bool $hasTheory = true, bool $hasPractical = true): WorkerCase
    {
        return WorkerCase::create([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'أمين أمن',
            'passport_number' => 'P8888888',
            'ticket_number' => 'T-AC-001',
            'status' => $status,
            'has_theory' => $hasTheory,
            'has_practical' => $hasPractical,
        ]);
    }

    /**
     * Finding 1 (CRITICAL): self-service registration was open to anonymous
     * users and created a `User` with `role = null`. That gave a stranger a
     * foothold to reach the document / PDF routes. Registration must be gone.
     */
    public function test_anonymous_cannot_reach_registration_screen(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_registration_post_is_closed_and_creates_no_user(): void
    {
        $this->post('/register', [
            'name' => 'Stray Account',
            'email' => 'stray@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertNull(User::query()->where('email', 'stray@example.com')->first());
        $this->assertGuest();
    }

    /**
     * Finding 2 (CRITICAL): /documents/{document} was reachable by ANY
     * authenticated user — a `theory` technician could enumerate document
     * ids and pull any worker's passport / ticket / worker photos.
     */
    public function test_document_images_are_only_served_to_review_or_admin(): void
    {
        $reviewer = $this->as('review');
        $case = $this->makeCase(CaseStatus::review);

        app(StoreCaseDocument::class)->handle(
            $case,
            Station::reception,
            'passport',
            UploadedFile::fake()->image('p.png'),
            $reviewer->id,
        );

        $document = $case->documents->first();
        Storage::disk('local')->put($document->path, 'PNG-bytes');

        foreach (['theory', 'practical', 'reception'] as $deniedRole) {
            $this->as($deniedRole);
            $this->get('/documents/'.$document->id)->assertForbidden();
        }

        $this->as('review');
        $this->get('/documents/'.$document->id)->assertOk();

        $this->as('admin');
        $this->get('/documents/'.$document->id)->assertOk();
    }

    /**
     * Finding 3 (CRITICAL): /pdf/{case} and /pdf/{case}/print were reachable
     * by any authenticated user, letting a technician download a full Arabic
     * PDF of a worker who belongs to a different station.
     */
    public function test_case_pdf_is_downloadable_only_by_review_or_admin(): void
    {
        $this->as('review');
        $case = $this->makeCase(CaseStatus::review);
        Storage::disk('local')->put("cases/{$case->id}/pdf/2026-01-01.pdf", '%PDF-1.4');

        $this->as('theory');
        $this->get('/pdf/'.$case->id)->assertForbidden();
        $this->get('/pdf/'.$case->id.'/print')->assertForbidden();

        $this->as('reception');
        $this->get('/pdf/'.$case->id)->assertForbidden();

        $this->as('review');
        $this->get('/pdf/'.$case->id)->assertDownload();
        $this->get('/pdf/'.$case->id.'/print')->assertOk();

        $this->as('admin');
        $this->get('/pdf/'.$case->id)->assertDownload();
    }

    /**
     * Finding 4 (MEDIUM): Livewire `selectCase` (TheoryStation) and `mount`
     * (PracticalStation) only checked that the case existed / had the right
     * flag. A `theory` user could open a `practical`-status case and press
     * "advance" — the `CaseStateMachine` then moved it forward from the
     * caller's station, bypassing the practical lab.
     */
    public function test_theory_station_rejects_cases_not_at_theory(): void
    {
        $this->as('theory');
        $foreign = $this->makeCase(CaseStatus::practical);

        Livewire::test(TheoryStation::class)
            ->call('selectCase', $foreign->id)
            ->assertForbidden();
    }

    public function test_practical_station_rejects_cases_not_at_practical(): void
    {
        $this->as('practical');
        $foreign = $this->makeCase(CaseStatus::theory);

        $this->get('/practical/'.$foreign->id)->assertForbidden();
    }

    /**
     * A returned-to-theory case must be re-openable by its own station.
     * (Regression guard: the status gate must not block the return loop.)
     */
    public function test_theory_station_allows_a_case_returned_to_theory(): void
    {
        $this->as('theory');
        $case = $this->makeCase(CaseStatus::theory);

        // Simulate a review -> theory return by creating the return record.
        CaseReturn::create([
            'case_id' => $case->id,
            'returned_to_station' => Station::theory,
            'returned_by' => $this->authUser->id,
            'assigned_to' => $this->authUser->id,
            'note' => 'مراجعة',
        ]);
        $case->update(['status' => CaseStatus::returned]);

        Livewire::test(TheoryStation::class)
            ->call('selectCase', $case->id)
            ->assertSee('أمن');
    }
}
