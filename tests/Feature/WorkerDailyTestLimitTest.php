<?php

namespace Tests\Feature;

use App\Enums\CaseStatus;
use App\Livewire\Reception;
use App\Models\EvaluationTemplate;
use App\Models\User;
use App\Models\WorkerCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class WorkerDailyTestLimitTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsReceptionUser(): User
    {
        $user = User::factory()->create(['role' => 'reception']);
        $this->actingAs($user);

        return $user;
    }

    private function submitCreation(string $fullName, string $passportNumber, string $ticketNumber): mixed
    {
        return Livewire::test(Reception::class)
            ->set('fullName', $fullName)
            ->set('occupation', 'فني صيانة كهربائية')
            ->set('evaluationTemplateId', $this->defaultTemplateId())
            ->set('passportNumber', $passportNumber)
            ->set('ticketNumber', $ticketNumber)
            ->call('create');
    }

    private function defaultTemplateId(): int
    {
        return (int) EvaluationTemplate::query()->where('name', 'النموذج الافتراضي')->firstOrFail()->id;
    }

    public function test_the_same_passport_cannot_be_created_twice_in_one_day(): void
    {
        $this->actingAsReceptionUser();

        WorkerCase::query()->create([
            'full_name' => 'أحمد سمير',
            'occupation' => 'فني صيانة كهربائية',
            'passport_number' => 'P543210',
            'ticket_number' => 'T-2001',
            'status' => CaseStatus::reception,
        ]);

        Livewire::test(Reception::class)
            ->set('fullName', 'أحمد سمير')
            ->set('occupation', 'فني صيانة كهربائية')
            ->set('evaluationTemplateId', $this->defaultTemplateId())
            ->set('passportNumber', 'P543210')
            ->set('ticketNumber', 'T-2002')
            ->call('create')
            ->assertHasErrors(['passportNumber' => 'لا يمكن إجراء الاختبار أكثر من مرة في اليوم، يرجى العودة في اليوم التالي']);

        $this->assertDatabaseCount('worker_cases', 1);
    }

    public function test_the_same_passport_can_be_created_again_the_next_day(): void
    {
        $this->actingAsReceptionUser();

        $yesterday = WorkerCase::query()->create([
            'full_name' => 'أحمد سمير',
            'occupation' => 'فني صيانة كهربائية',
            'passport_number' => 'P543210',
            'ticket_number' => 'T-2003',
            'status' => CaseStatus::reception,
        ]);
        $yesterday->forceFill(['created_at' => now()->subDay()])->save();

        $this->submitCreation('أحمد سمير', 'P543210', 'T-2004')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('worker_cases', 2);
    }

    public function test_a_different_passport_can_be_created_the_same_day(): void
    {
        $this->actingAsReceptionUser();

        WorkerCase::query()->create([
            'full_name' => 'أحمد سمير',
            'occupation' => 'فني صيانة كهربائية',
            'passport_number' => 'P543210',
            'ticket_number' => 'T-2005',
            'status' => CaseStatus::reception,
        ]);

        Livewire::test(Reception::class)
            ->set('fullName', 'سعيد حاتم')
            ->set('occupation', 'فني صيانة كهربائية')
            ->set('evaluationTemplateId', $this->defaultTemplateId())
            ->set('passportNumber', 'P999888')
            ->set('ticketNumber', 'T-2006')
            ->call('create')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('worker_cases', 2);
    }
}
