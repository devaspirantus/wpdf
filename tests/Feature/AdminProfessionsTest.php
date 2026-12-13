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
use App\Models\TaskCard;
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

    public function test_admin_can_create_a_theory_only_profession(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        Livewire::test(Professions::class)
            ->set('branchId', $this->branchId())
            ->set('name', 'فني نظري فقط')
            ->set('requiresTheory', true)
            ->set('requiresPractical', false)
            ->call('create')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('professions', [
            'name' => 'فني نظري فقط',
            'requires_theory' => true,
            'requires_practical' => false,
        ]);
    }

    public function test_admin_cannot_create_a_profession_without_any_station(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));
        $before = Profession::query()->count();

        Livewire::test(Professions::class)
            ->set('branchId', $this->branchId())
            ->set('name', 'مهنة بلا محطات')
            ->set('requiresTheory', false)
            ->set('requiresPractical', false)
            ->call('create')
            ->assertHasErrors(['requiresTheory' => 'يجب تعيين محطة واحدة على الأقل (نظري أو عملي) للمهنة']);

        $this->assertSame($before, Profession::query()->count());
    }

    public function test_admin_cannot_save_a_profession_without_any_station_on_update(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));
        $profession = Profession::factory()->create([
            'name' => 'مهنة للتحديث',
            'branch_id' => $this->branchId(),
        ]);

        Livewire::test(Professions::class)
            ->call('editStations', $profession->id)
            ->set('requiresTheory', false)
            ->set('requiresPractical', false)
            ->call('updateStations')
            ->assertHasErrors(['requiresTheory']);

        $this->assertSame(
            (bool) $profession->requires_practical,
            (bool) $profession->fresh()->requires_practical,
        );
    }

    public function test_admin_can_update_the_stations_of_an_existing_profession(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));
        $profession = Profession::factory()->create([
            'name' => 'مهنة للتحديث',
            'branch_id' => $this->branchId(),
        ]);

        Livewire::test(Professions::class)
            ->call('editStations', $profession->id)
            ->assertSet('requiresTheory', $profession->requires_theory)
            ->assertSet('requiresPractical', $profession->requires_practical)
            ->set('requiresTheory', true)
            ->set('requiresPractical', true)
            ->call('updateStations')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('professions', [
            'id' => $profession->id,
            'requires_theory' => true,
            'requires_practical' => true,
        ]);
    }

    public function test_new_case_inherits_the_stations_of_its_profession(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        Livewire::test(Professions::class)
            ->set('branchId', $this->branchId())
            ->set('name', 'فني عملي فقط')
            ->set('requiresTheory', false)
            ->set('requiresPractical', true)
            ->call('create')
            ->assertHasNoErrors();

        $this->actingAs(User::factory()->create(['role' => Role::reception]));
        Livewire::test(DashboardCases::class)
            ->set('branchId', $this->branchId())
            ->set('fullName', 'عامل')
            ->set('occupation', 'فني عملي فقط')
            ->set('passportNumber', 'P-STATION-INHERIT')
            ->set('ticketNumber', 'T-STATION-INHERIT')
            ->call('create')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('worker_cases', [
            'ticket_number' => 'T-STATION-INHERIT',
            'has_theory' => false,
            'has_practical' => true,
        ]);
    }

    public function test_admin_can_delete_a_profession_without_worker_cases(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        Livewire::test(Professions::class)
            ->set('branchId', $this->branchId())
            ->set('name', 'فني سباكة')
            ->call('create')
            ->assertHasNoErrors();
        $profession = Profession::query()->where('name', 'فني سباكة')->firstOrFail();

        $card = TaskCard::factory()->create();
        DB::table('task_card_professions')->insert([
            ['task_card_id' => $card->id, 'profession' => 'فني سباكة'],
        ]);

        Livewire::test(Professions::class)
            ->call('delete', $profession->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('professions', ['id' => $profession->id]);
        $this->assertDatabaseMissing('evaluation_template_professions', ['profession' => 'فني سباكة']);
        $this->assertDatabaseMissing('task_card_professions', ['profession' => 'فني سباكة']);
        $this->assertDatabaseHas('task_cards', ['id' => $card->id]);

        $this->actingAs(User::factory()->create(['role' => Role::reception]));
        Livewire::test(DashboardCases::class)
            ->set('branchId', $this->branchId())
            ->assertDontSee('فني سباكة');
    }

    public function test_admin_cannot_delete_a_profession_that_has_worker_cases(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        Livewire::test(Professions::class)
            ->set('branchId', $this->branchId())
            ->set('name', 'فني سباكة')
            ->call('create')
            ->assertHasNoErrors();
        $profession = Profession::query()->where('name', 'فني سباكة')->firstOrFail();

        WorkerCase::query()->create([
            'full_name' => 'عامل',
            'occupation' => 'فني سباكة',
            'branch_id' => $this->branchId(),
            'passport_number' => 'P-DEL-1',
            'ticket_number' => 'T-DEL-1',
            'status' => CaseStatus::reception,
        ]);

        Livewire::test(Professions::class)
            ->call('delete', $profession->id)
            ->assertHasErrors(['delete' => 'لا يمكن حذف المهنة لوجود ملفات عمال مرتبطة بها.']);

        $this->assertDatabaseHas('professions', ['id' => $profession->id]);
    }

    public function test_guests_and_non_admins_cannot_manage_professions(): void
    {
        $this->get('/admin/professions')->assertRedirect('/login');
        $this->actingAs(User::factory()->create(['role' => Role::reception]));
        $this->get('/admin/professions')->assertForbidden();
        Livewire::test(Professions::class)->assertForbidden();
    }
}
