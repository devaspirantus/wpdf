<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Admin\EvaluationTemplates;
use App\Models\EvaluationTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class AdminEvaluationTemplatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_the_template_page(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        $this->get('/admin/evaluation-templates')
            ->assertOk()
            ->assertSee('إنشاء نماذج الاختبار')
            ->assertSee('النموذج الافتراضي');
    }

    public function test_guest_and_reception_user_cannot_access_template_management(): void
    {
        $this->get('/admin/evaluation-templates')->assertRedirect('/login');

        $this->actingAs(User::factory()->create(['role' => Role::reception]));

        $this->get('/admin/evaluation-templates')
            ->assertForbidden()
            ->assertSee('غير مصرح لك بالدخول لهذه المحطة');
    }

    public function test_admin_can_create_a_template_and_link_it_to_multiple_professions(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        Livewire::test(EvaluationTemplates::class)
            ->set('name', 'فني التبريد')
            ->set('professions', ['فني تكييف وتبريد', 'فني صيانة كهربائية'])
            ->set('sections', [
                ['title' => 'السلامة', 'criteria' => ['استخدام معدات الوقاية', 'تأمين موقع العمل']],
                ['title' => 'المهارة', 'criteria' => ['فحص الجهاز']],
            ])
            ->call('create')
            ->assertHasNoErrors()
            ->assertDispatched('toast', message: 'تم إنشاء نموذج الاختبار وربطه بالمهن المحددة', type: 'success');

        $template = EvaluationTemplate::query()->where('name', 'فني التبريد')->firstOrFail();
        $this->assertSame([
            ['title' => 'السلامة', 'criteria' => ['استخدام معدات الوقاية', 'تأمين موقع العمل']],
            ['title' => 'المهارة', 'criteria' => ['فحص الجهاز']],
        ], $template->criteria);
        $this->assertDatabaseHas('evaluation_template_professions', [
            'evaluation_template_id' => $template->id,
            'profession' => 'فني تكييف وتبريد',
        ]);
        $this->assertDatabaseHas('evaluation_template_professions', [
            'evaluation_template_id' => $template->id,
            'profession' => 'فني صيانة كهربائية',
        ]);
    }

    public function test_invalid_profession_is_rejected_without_creating_a_template(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        Livewire::test(EvaluationTemplates::class)
            ->set('name', 'نموذج غير صالح')
            ->set('professions', ['مهنة غير معتمدة'])
            ->set('sections', [['title' => 'القسم', 'criteria' => ['المعيار']]])
            ->call('create')
            ->assertHasErrors('professions.0');

        $this->assertSame(1, EvaluationTemplate::query()->count());
    }

    public function test_template_with_more_than_thirteen_criteria_is_rejected_for_pdf_fit(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));
        $criteria = array_fill(0, 14, 'معيار');

        Livewire::test(EvaluationTemplates::class)
            ->set('name', 'نموذج طويل')
            ->set('professions', ['فني صيانة كهربائية'])
            ->set('sections', [['title' => 'القسم', 'criteria' => $criteria]])
            ->call('create')
            ->assertHasErrors('sections');

        $this->assertSame(1, EvaluationTemplate::query()->count());
    }

    public function test_default_template_is_seeded_and_linked_to_configured_professions(): void
    {
        $template = EvaluationTemplate::query()->where('name', 'النموذج الافتراضي')->firstOrFail();
        $linkedProfessions = DB::table('evaluation_template_professions')
            ->where('evaluation_template_id', $template->id)
            ->pluck('profession')
            ->sort()
            ->values()
            ->all();

        $this->assertCount(4, $template->criteria);
        $this->assertEqualsCanonicalizing(config('wpdf.professions'), $linkedProfessions);
    }
}
