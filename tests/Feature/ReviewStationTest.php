<?php

namespace Tests\Feature;

use App\Actions\AssignEvaluationTemplate;
use App\Actions\CreateEvaluationTemplate;
use App\Actions\SaveEvaluation;
use App\Actions\SignEvaluation;
use App\Actions\StoreCaseDocument;
use App\Enums\CaseStatus;
use App\Enums\Station;
use App\Livewire\ReviewStation;
use App\Livewire\TheoryStation;
use App\Models\Evaluation;
use App\Models\TaskCard;
use App\Models\User;
use App\Models\WorkerCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReviewStationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private function actingAsUser(string $role = 'review'): User
    {
        $user = User::factory()->create(['role' => $role]);
        $this->actingAs($user);
        $this->user = $user;

        return $user;
    }

    private function createReviewCase(): WorkerCase
    {
        return WorkerCase::create([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'محمود علي',
            'passport_number' => 'P1234567',
            'ticket_number' => 'T-2001',
            'status' => CaseStatus::review,
        ]);
    }

    private function storeAllPhotos(WorkerCase $case): void
    {
        $stored = app(StoreCaseDocument::class);

        $stored->handle($case, Station::reception, 'worker_photo', UploadedFile::fake()->image('worker.png'), $this->user->id);
        $stored->handle($case, Station::reception, 'passport', UploadedFile::fake()->image('passport.png'), $this->user->id);
        $stored->handle($case, Station::reception, 'ticket', UploadedFile::fake()->image('ticket.png'), $this->user->id);
        $stored->handle($case, Station::theory, 'theory_photo', UploadedFile::fake()->image('theory.png'), $this->user->id);
        $stored->handle($case, Station::practical, 'practical_photo', UploadedFile::fake()->image('practical.png'), $this->user->id);
    }

    private function createSignedEvaluation(WorkerCase $case): Evaluation
    {
        $scores = array_fill(1, 13, 3);
        $scores[1] = 5;

        $evaluation = app(SaveEvaluation::class)->handle(
            $case,
            $scores,
        );

        $signature = 'data:image/png;base64,'.base64_encode(UploadedFile::fake()->image('signature.png')->get());

        app(SignEvaluation::class)->handle($case, $signature, $signature);

        return $evaluation->fresh();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/review')->assertRedirect('/login');
    }

    public function test_user_of_wrong_role_cannot_access_review_station(): void
    {
        $this->actingAsUser('reception');

        $this->get('/review')->assertForbidden();
    }

    public function test_review_queue_is_limited_to_one_page(): void
    {
        $this->actingAsUser();

        for ($index = 1; $index <= 26; $index++) {
            WorkerCase::query()->create([
                'occupation' => 'فني صيانة كهربائية',
                'full_name' => 'عامل ترقيم',
                'passport_number' => sprintf('PAGED-RP-%02d', $index),
                'ticket_number' => sprintf('PAGED-R-%02d', $index),
                'status' => CaseStatus::review,
            ]);
        }

        Livewire::test(ReviewStation::class)
            ->assertViewHas('cases', fn ($cases) => $cases->count() === 25 && $cases->total() === 26);
    }

    public function test_review_user_sees_only_review_status_cases(): void
    {
        $this->actingAsUser();
        $underReview = $this->createReviewCase();
        $underTheory = WorkerCase::create([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'عنوان آخر',
            'passport_number' => 'P9999999',
            'ticket_number' => 'T-9999',
            'status' => CaseStatus::theory,
        ]);

        $this->get('/review')
            ->assertOk()
            ->assertSee('محمود علي')
            ->assertSee('T-2001')
            ->assertDontSee('عنوان آخر')
            ->assertDontSee('T-9999');
    }

    public function test_empty_review_queue_shows_arabic_notice(): void
    {
        $this->actingAsUser();

        $this->get('/review')
            ->assertOk()
            ->assertSee('لا توجد حالات بانتظار المراجعة');
    }

    public function test_review_queue_can_be_searched_by_ticket_name_and_passport(): void
    {
        $this->actingAsUser();
        $this->createReviewCase();
        WorkerCase::create([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'عبدالله سالم',
            'passport_number' => 'P8765432',
            'ticket_number' => 'T-2002',
            'status' => CaseStatus::review,
        ]);

        Livewire::test(ReviewStation::class)
            ->set('search', 'T-2002')
            ->assertSee('T-2002')
            ->assertSee('عبدالله سالم')
            ->assertSee('لا توجد حالات مكتملة مطابقة للبحث.')
            ->assertDontSee('T-2001')
            ->assertDontSee('محمود علي');

        Livewire::test(ReviewStation::class)
            ->set('search', 'M-1')
            ->assertSee('لا توجد حالات مكتملة مطابقة للبحث.')
            ->assertSee('لا توجد حالات مطابقة للبحث.');

        Livewire::test(ReviewStation::class)
            ->set('search', 'سالم')
            ->assertSee('عبدالله سالم')
            ->assertDontSee('محمود علي');

        Livewire::test(ReviewStation::class)
            ->set('search', 'محمود')
            ->assertSee('محمود علي')
            ->assertDontSee('عبدالله سالم');

        Livewire::test(ReviewStation::class)
            ->set('search', 'P8765432')
            ->assertSee('T-2002')
            ->assertDontSee('T-2001');

        Livewire::test(ReviewStation::class)
            ->set('search', 'لا يوجد شي')
            ->assertSee('لا توجد حالات مطابقة للبحث.');
    }

    public function test_search_resets_to_first_page(): void
    {
        $this->actingAsUser();

        for ($index = 1; $index <= 26; $index++) {
            WorkerCase::query()->create([
                'occupation' => 'فني صيانة كهربائية',
                'full_name' => 'عامل بحث',
                'passport_number' => sprintf('SEARCH-RP-%02d', $index),
                'ticket_number' => sprintf('SEARCH-R-%02d', $index),
                'status' => CaseStatus::review,
            ]);
        }

        Livewire::test(ReviewStation::class)
            ->call('gotoPage', 2)
            ->set('search', 'SEARCH-R-26')
            ->assertViewHas('cases', fn ($cases) => $cases->currentPage() === 1 && $cases->count() === 1);
    }

    public function test_theory_only_case_appears_after_theory_station_sends_it_to_review(): void
    {
        $reviewUser = $this->actingAsUser();
        $case = $this->createReviewCase();
        $case->update(['status' => CaseStatus::theory, 'has_theory' => true, 'has_practical' => false]);
        $this->storeAllPhotos($case);
        $review = Livewire::test(ReviewStation::class)
            ->assertSee('لا توجد حالات بانتظار المراجعة')
            ->assertSeeHtml('wire:poll.30s');

        $theoryUser = User::factory()->create(['role' => 'theory']);
        Livewire::actingAs($theoryUser)
            ->test(TheoryStation::class)
            ->call('selectCase', $case->id)
            ->call('advance')
            ->assertSet('advancedTo', true);

        $this->assertSame(CaseStatus::review, $case->fresh()->status);
        $this->actingAs($reviewUser);
        $review->call('$refresh')
            ->assertSee($case->ticket_number)
            ->call('selectCase', $case->id)
            ->assertDontSee('التحقق من هوية العامل')
            ->assertDontSeeHtml('wire:poll.30s');
    }

    public function test_review_case_remains_in_review_queue_when_a_pdf_already_exists(): void
    {
        $this->actingAsUser();
        $case = $this->createReviewCase();
        $case->update(['has_practical' => false]);
        Storage::disk('local')->put("cases/{$case->id}/pdf/existing.pdf", '%PDF-1.4');

        Livewire::test(ReviewStation::class)
            ->assertDontSee('لا توجد حالات بانتظار المراجعة')
            ->assertSeeHtml('wire:click="selectCase('.$case->id.')"')
            ->assertSee('ملفات PDF المولّدة')
            ->call('selectCase', $case->id)
            ->assertSee($case->ticket_number)
            ->assertSee('تحميل PDF');
    }

    public function test_generating_pdf_marks_the_case_completed_and_moves_it_to_the_pdf_list(): void
    {
        $this->actingAsUser();
        $case = $this->createReviewCase();
        $this->storeAllPhotos($case);
        $this->createSignedEvaluation($case);

        $component = Livewire::test(ReviewStation::class)
            ->call('selectCase', $case->id)
            ->call('generatePdf');

        if ($component->pdfError !== null) {
            $this->fail('pdfError: '.$component->pdfError);
        }

        $component->assertSet('returnSuccess', 'تم توليد ملف الـPDF بنجاح — الحالة أصبحت مكتملة')
            ->assertSet('caseId', $case->id)
            ->assertSee($case->ticket_number)
            ->assertSee('تحميل PDF')
            ->assertDontSee('إرجاع الملف إلى محطة', false);

        $this->assertSame(CaseStatus::completed, $case->fresh()->status);
    }

    public function test_completed_case_is_not_listed_in_the_review_queue(): void
    {
        $this->actingAsUser();
        $case = $this->createReviewCase();
        $case->update(['status' => CaseStatus::completed]);
        Storage::disk('local')->put("cases/{$case->id}/pdf/existing.pdf", '%PDF-1.4');

        Livewire::test(ReviewStation::class)
            ->assertSee('لا توجد حالات بانتظار المراجعة')
            ->assertSee($case->ticket_number);
    }

    public function test_select_case_shows_photos_and_signed_evaluation(): void
    {
        $this->actingAsUser();
        $case = $this->createReviewCase();
        $this->storeAllPhotos($case);
        $card = TaskCard::factory()->medium()->create(['scenario' => 'صيانة مكيف هواء']);
        DB::table('task_card_professions')->insert([
            ['task_card_id' => $card->id, 'profession' => $case->occupation],
        ]);
        $scores = array_fill(1, 13, 3);
        $scores[1] = 5;
        app(SaveEvaluation::class)->handle($case, $scores, $card->id);
        $signature = 'data:image/png;base64,'.base64_encode(UploadedFile::fake()->image('signature.png')->get());
        app(SignEvaluation::class)->handle($case, $signature, $signature);

        $component = Livewire::test(ReviewStation::class)
            ->call('selectCase', $case->id)
            ->assertSee('محمود علي')
            ->assertSee('P1234567')
            ->assertSee('T-2001')
            ->assertSee('صيانة مكيف هواء')
            ->assertSee('متوسط')
            ->assertSee('بطاقة المهمة المرجعية')
            ->assertSee('تم توقيع النموذج من المقيّم والعامل — النموذج مقفل')
            ->assertSee('أظهر فهماً لأهداف المهمة والغرض منها والعمل على تحقيقها')
            ->assertSee('ممتاز')
            ->assertSee('توليد PDF')
            ->assertDontSee('نموذج التقييم غير مكتمل');

        // All 5 photos rendered through the secure documents route.
        foreach ($case->documents as $document) {
            $component->assertSee(route('documents.show', ['document' => $document]), false);
        }
    }

    public function test_review_shows_the_saved_profession_template_and_its_scores(): void
    {
        $this->actingAsUser();
        $template = app(CreateEvaluationTemplate::class)->handle(
            'نموذج التبريد',
            ['فني صيانة كهربائية'],
            [['title' => 'فحص التبريد', 'criteria' => ['قياس ضغط الغاز', 'فحص الضاغط']]],
        );
        $case = $this->createReviewCase();
        $case->forceFill(app(AssignEvaluationTemplate::class)->handle(
            $case->occupation,
            true,
            $template->id,
        ))->save();
        $evaluation = app(SaveEvaluation::class)->handle(
            $case,
            [1 => 5, 2 => 3],
        );
        $signature = 'data:image/png;base64,'.base64_encode('fake-signature-bytes');
        app(SignEvaluation::class)->handle($case, $signature, $signature);

        Livewire::test(ReviewStation::class)
            ->call('selectCase', $case->id)
            ->assertSee('نموذج التبريد')
            ->assertSee('فحص التبريد')
            ->assertSee('قياس ضغط الغاز')
            ->assertSee('فحص الضاغط')
            ->assertSee('ممتاز')
            ->assertDontSee('أظهر فهماً لأهداف المهمة والغرض منها والعمل على تحقيقها');

        $this->assertSame([1 => 5, 2 => 3], $evaluation->fresh()->scores);
    }

    public static function theoryOnlyCases(): array
    {
        return [
            'no evaluation' => [false],
            'previous practical evaluation' => [true],
        ];
    }

    #[DataProvider('theoryOnlyCases')]
    public function test_theory_only_review_hides_practical_sections(bool $hasPreviousEvaluation): void
    {
        $this->actingAsUser();
        $case = $this->createReviewCase();
        $this->storeAllPhotos($case);
        if ($hasPreviousEvaluation) {
            $this->createSignedEvaluation($case);
        }
        $case->update(['has_practical' => false]);
        $practicalPhoto = $case->documents->firstWhere('type', 'practical_photo');

        Livewire::test(ReviewStation::class)
            ->call('selectCase', $case->id)
            ->assertOk()
            ->assertDontSee('التحقق من هوية العامل')
            ->assertSee('صورة الاختبار النظري')
            ->assertSee('توليد PDF')
            ->assertDontSee('نموذج التقييم العملي')
            ->assertDontSee('نموذج التقييم غير مكتمل')
            ->assertDontSee('صيانة مكيف هواء')
            ->assertDontSee('صورة الاختبار العملي')
            ->assertDontSee('سيؤدي إلى مسح التوقيعين')
            ->assertDontSeeHtml('value="practical"')
            ->assertDontSee(route('documents.show', ['document' => $practicalPhoto]), false);
    }

    public function test_practical_only_review_hides_theory_documents_and_return_option(): void
    {
        $this->actingAsUser();
        $case = $this->createReviewCase();
        $this->storeAllPhotos($case);
        $this->createSignedEvaluation($case);
        $case->update(['has_theory' => false]);
        $theoryPhoto = $case->documents->firstWhere('type', 'theory_photo');

        Livewire::test(ReviewStation::class)
            ->call('selectCase', $case->id)
            ->assertOk()
            ->assertSee('نموذج التقييم العملي')
            ->assertSee('صورة الاختبار العملي')
            ->assertSeeHtml('value="practical"')
            ->assertDontSee('صورة الاختبار النظري')
            ->assertDontSeeHtml('value="theory"')
            ->assertDontSee(route('documents.show', ['document' => $theoryPhoto]), false);
    }

    public function test_return_to_an_unplanned_station_is_rejected_server_side(): void
    {
        $this->actingAsUser();
        $case = $this->createReviewCase();
        $this->storeAllPhotos($case);
        $this->createSignedEvaluation($case);
        $case->update(['has_practical' => false]);

        Livewire::test(ReviewStation::class)
            ->call('selectCase', $case->id)
            ->set('returnStation', 'practical')
            ->set('returnNote', 'مراجعة البيانات')
            ->call('submitReturn')
            ->assertSee('لا يمكن إرجاع الملف إلى محطة غير مطلوبة لهذا العامل');

        $this->assertSame(CaseStatus::review, $case->fresh()->status);
        $this->assertSame(0, $case->returns()->count());
        $this->assertNotNull($case->evaluation()->first()->signed_at);
        $this->assertSame(5, $case->documents()->count());
    }

    public function test_returning_to_practical_shows_signature_wipe_warning(): void
    {
        $this->actingAsUser();
        $case = $this->createReviewCase();

        $component = Livewire::test(ReviewStation::class)
            ->call('selectCase', $case->id)
            ->set('returnStation', 'practical');

        $component->assertSee('تنبيه');
        $component->assertSee('سيؤدي إلى مسح التوقيعين', false);
        $component->assertSee('إعادة التوقيع بعد الإكمال', false);
        $component->assertSeeHtml("x-show=\"\$wire.returnStation === 'practical'\"");
    }

    public function test_review_does_not_crash_when_evaluation_is_missing(): void
    {
        $this->actingAsUser();
        $case = $this->createReviewCase();
        $this->storeAllPhotos($case);

        Livewire::test(ReviewStation::class)
            ->call('selectCase', $case->id)
            ->assertOk()
            ->assertSee('نموذج التقييم غير مكتمل')
            ->assertDontSee('تم توقيع النموذج');
    }

    public function test_review_does_not_crash_when_photos_are_missing(): void
    {
        $this->actingAsUser();
        $case = $this->createReviewCase();

        Livewire::test(ReviewStation::class)
            ->call('selectCase', $case->id)
            ->assertOk()
            ->assertSee('غير مكتمل')
            ->assertSee('نموذج التقييم غير مكتمل');
    }

    public function test_cannot_view_case_that_is_not_in_review_status(): void
    {
        $this->actingAsUser();
        $case = WorkerCase::create([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'غير جاهز',
            'passport_number' => 'P1111111',
            'ticket_number' => 'T-1111',
            'status' => CaseStatus::practical,
        ]);

        Livewire::test(ReviewStation::class)
            ->call('selectCase', $case->id)
            ->assertSee('الحالات قيد المراجعة')
            ->assertDontSee('غير جاهز');
    }

    public function test_back_to_list_returns_to_queue(): void
    {
        $this->actingAsUser();
        $case = $this->createReviewCase();

        Livewire::test(ReviewStation::class)
            ->call('selectCase', $case->id)
            ->assertSee('محمود علي')
            ->call('backToList')
            ->assertSee('الحالات قيد المراجعة')
            ->assertDontSee('التحقق من هوية العامل');
    }

    public function test_document_image_is_served_to_authenticated_user(): void
    {
        $this->actingAsUser();
        $case = $this->createReviewCase();
        $this->storeAllPhotos($case);
        $document = $case->documents->first();

        $this->get('/documents/'.$document->id)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }

    public function test_document_image_is_not_served_to_guests(): void
    {
        $this->user = User::factory()->create(['role' => 'review']);
        $case = $this->createReviewCase();
        $this->storeAllPhotos($case);
        $document = $case->documents->first();

        $this->get('/documents/'.$document->id)->assertRedirect('/login');
    }

    public function test_document_image_missing_file_returns_404(): void
    {
        $this->actingAsUser();
        $case = $this->createReviewCase();
        $this->storeAllPhotos($case);
        $document = $case->documents->first();

        Storage::disk('local')->delete($document->path);

        $this->get('/documents/'.$document->id)->assertNotFound();
    }
}
