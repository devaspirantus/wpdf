<?php

namespace Tests\Feature;

use App\Enums\CaseStatus;
use App\Enums\Role;
use App\Livewire\Admin\EvaluationTemplates;
use App\Livewire\Admin\Professions;
use App\Livewire\PracticalStation;
use App\Livewire\Reception\DashboardCases;
use App\Models\Branch;
use App\Models\EvaluationTemplate;
use App\Models\Profession;
use App\Models\User;
use App\Models\WorkerCase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class AdminProfessionsTest extends TestCase
{
    use RefreshDatabase;

    private function branchId(): int
    {
        return (int) Branch::query()->where('name', 'المقر الرئيسي')->value('id');
    }

    public function test_admin_creates_a_profession_available_to_reception_and_evaluation_templates(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));
        $defaultTemplate = EvaluationTemplate::query()->where('name', 'النموذج الافتراضي')->firstOrFail();

        Livewire::test(Professions::class)
            ->set('branchId', $this->branchId())
            ->set('name', '  فني سباكة  ')
            ->call('create')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('professions', ['name' => 'فني سباكة', 'branch_id' => $this->branchId()]);
        $this->assertDatabaseHas('evaluation_template_professions', [
            'evaluation_template_id' => $defaultTemplate->id,
            'profession' => 'فني سباكة',
        ]);
        Livewire::test(EvaluationTemplates::class)->assertSee('فني سباكة');

        $this->actingAs(User::factory()->create(['role' => Role::reception]));
        Livewire::test(DashboardCases::class)
            ->set('branchId', $this->branchId())
            ->assertSee('فني سباكة')
            ->set('fullName', 'عامل')
            ->set('occupation', 'فني سباكة')
            ->set('passportNumber', 'P-NEW-PROF')
            ->set('ticketNumber', 'T-NEW-PROF')
            ->call('create')
            ->assertHasNoErrors();
        $this->assertDatabaseHas('worker_cases', [
            'ticket_number' => 'T-NEW-PROF',
            'occupation' => 'فني سباكة',
            'branch_id' => $this->branchId(),
        ]);
    }

    public function test_admin_can_open_profession_management(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        $this->get('/admin/professions')->assertOk()->assertSee('إدارة المهن');
    }

    public function test_migration_preserves_existing_profession_names(): void
    {
        $previousConnection = config('database.default');
        config([
            'database.connections.profession_upgrade' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ],
            'database.default' => 'profession_upgrade',
        ]);

        try {
            Schema::create('worker_cases', fn (Blueprint $table) => $table->string('occupation')->nullable());
            Schema::create('evaluation_template_professions', fn (Blueprint $table) => $table->string('profession'));
            DB::table('worker_cases')->insert(['occupation' => 'مهنة قديمة']);
            DB::table('evaluation_template_professions')->insert(['profession' => 'مهنة مرتبطة بنموذج قديم']);

            $migration = require database_path('migrations/2026_12_12_000700_create_professions_table.php');
            $migration->up();

            $this->assertDatabaseHas('professions', ['name' => 'مهنة قديمة'], 'profession_upgrade');
            $this->assertDatabaseHas('professions', ['name' => 'مهنة مرتبطة بنموذج قديم'], 'profession_upgrade');
            $this->assertDatabaseHas('professions', ['name' => 'فني صيانة كهربائية'], 'profession_upgrade');
        } finally {
            config(['database.default' => $previousConnection]);
            DB::purge('profession_upgrade');
        }
    }

    public function test_creating_a_profession_without_a_branch_is_rejected(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));
        $before = Profession::query()->count();

        Livewire::test(Professions::class)
            ->set('name', 'فني سباكة')
            ->call('create')
            ->assertHasErrors(['branchId' => 'يرجى اختيار الفرع']);

        $this->assertSame($before, Profession::query()->count());
    }

    public function test_duplicate_and_blank_professions_are_rejected(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));
        Livewire::test(Professions::class)
            ->set('branchId', $this->branchId())
            ->set('name', 'فني صيانة كهربائية')
            ->call('create')
            ->assertHasErrors(['name']);
        Livewire::test(Professions::class)
            ->set('branchId', $this->branchId())
            ->set('name', '  ')
            ->call('create')
            ->assertHasErrors(['name']);
    }

    public function test_profession_is_not_created_when_the_default_template_is_missing(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));
        EvaluationTemplate::query()->where('name', 'النموذج الافتراضي')->delete();

        Livewire::test(Professions::class)
            ->set('branchId', $this->branchId())
            ->set('name', 'فني سباكة')
            ->call('create')
            ->assertHasErrors(['name']);

        $this->assertDatabaseMissing('professions', ['name' => 'فني سباكة']);
    }

    public function test_practical_user_can_choose_a_custom_template_for_a_new_profession(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));
        Livewire::test(Professions::class)
            ->set('branchId', $this->branchId())
            ->set('name', 'فني سباكة')
            ->call('create')
            ->assertHasNoErrors();
        Livewire::test(EvaluationTemplates::class)
            ->set('name', 'اختبار السباكة')
            ->set('professions', ['فني سباكة'])
            ->set('sections', [['title' => 'العمل', 'criteria' => ['إصلاح التسريب']]])
            ->call('create')
            ->assertHasNoErrors();
        $template = EvaluationTemplate::query()->where('name', 'اختبار السباكة')->firstOrFail();
        $case = WorkerCase::create([
            'full_name' => 'عامل',
            'occupation' => 'فني سباكة',
            'passport_number' => 'P-PLUMB',
            'ticket_number' => 'T-PLUMB',
            'status' => CaseStatus::practical,
        ]);
        $this->actingAs(User::factory()->create(['role' => Role::practical]));

        Livewire::test(PracticalStation::class, ['case' => $case])
            ->assertSee('اختبار السباكة')
            ->set('evaluationTemplateId', $template->id)
            ->call('selectTemplate')
            ->assertHasNoErrors();

        $this->assertSame($template->id, $case->fresh()->evaluation_template_id);
    }

    public function test_guests_and_non_admins_cannot_manage_professions(): void
    {
        $this->get('/admin/professions')->assertRedirect('/login');
        $this->actingAs(User::factory()->create(['role' => Role::reception]));
        $this->get('/admin/professions')->assertForbidden();
        Livewire::test(Professions::class)->assertForbidden();
    }
}
