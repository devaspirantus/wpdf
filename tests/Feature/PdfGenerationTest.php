<?php

namespace Tests\Feature;

use App\Actions\AssignEvaluationTemplate;
use App\Actions\CreateEvaluationTemplate;
use App\Actions\GenerateCasePdf;
use App\Actions\ReturnCase;
use App\Actions\SaveEvaluation;
use App\Actions\SignEvaluation;
use App\Actions\StoreCaseDocument;
use App\Enums\CaseStatus;
use App\Enums\Station;
use App\Livewire\ReviewStation;
use App\Models\Branch;
use App\Models\TaskCard;
use App\Models\User;
use App\Models\WorkerCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Livewire\Livewire;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PdfGenerationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    /** @var array<int, string> */
    private array $tempFixtures = [];

    protected function tearDown(): void
    {
        foreach ($this->tempFixtures as $tmp) {
            @unlink($tmp);
        }

        parent::tearDown();
    }

    private function actingAsUser(string $role = 'review'): User
    {
        $user = User::factory()->create(['role' => $role]);
        $this->actingAs($user);
        $this->user = $user;

        return $user;
    }

    private function createCompleteCase(): WorkerCase
    {
        $case = WorkerCase::create([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'محمود علي',
            'passport_number' => 'P1234567',
            'ticket_number' => 'T-2001',
            'status' => CaseStatus::review,
        ]);

        $stored = app(StoreCaseDocument::class);

        $stored->handle($case, Station::reception, 'worker_photo', $this->brightImageFile('worker.png'), $this->user->id);
        $stored->handle($case, Station::reception, 'passport', $this->brightImageFile('passport.png'), $this->user->id);
        $stored->handle($case, Station::reception, 'ticket', $this->brightImageFile('ticket.png'), $this->user->id);
        $stored->handle($case, Station::theory, 'theory_photo', $this->brightImageFile('theory.png'), $this->user->id);
        $stored->handle($case, Station::practical, 'practical_photo', $this->brightImageFile('practical.png'), $this->user->id);

        $scores = array_fill(1, 13, 3);
        $scores[1] = 5;

        app(SaveEvaluation::class)->handle(
            $case,
            $scores,
        );

        $signature = 'data:image/png;base64,'.base64_encode(UploadedFile::fake()->image('signature.png')->get());
        app(SignEvaluation::class)->handle($case, $signature, $signature);

        return $case->fresh()->load(['documents', 'evaluation']);
    }

    private function attachTaskCardToOccupation(WorkerCase $case): TaskCard
    {
        $card = TaskCard::factory()->medium()->create([
            'equipment' => 'معدات بطاقة الاختبار',
            'scenario' => 'موقف بطاقة الاختبار',
            'steps' => "خطوة أولى للبطاقة\nخطوة ثانية للبطاقة",
        ]);
        DB::table('task_card_professions')->insert([
            ['task_card_id' => $card->id, 'profession' => $case->occupation],
        ]);

        return $card;
    }

    private function brightImageFile(string $name): UploadedFile
    {
        $img = imagecreatetruecolor(640, 480);
        $background = imagecolorallocate($img, 240, 240, 245);
        $red = imagecolorallocate($img, 200, 30, 30);
        imagefill($img, 0, 0, $background);
        imagefilledrectangle($img, 120, 90, 520, 390, $red);
        imagestring($img, 5, 10, 10, $name, $red);

        $tmp = tempnam(sys_get_temp_dir(), 'wpdf-fix-').'.jpg';
        imagejpeg($img, $tmp, 90);
        imagedestroy($img);

        $this->tempFixtures[] = $tmp;

        return new UploadedFile($tmp, $name, 'image/jpeg', null, true);
    }

    private function assertPdfEmbedsBrightImage(string $path): void
    {
        $content = file_get_contents($path);
        $this->assertTrue(
            preg_match_all('/\xFF\xD8\xFF.*?\xFF\xD9/s', $content, $matches) > 0,
            'No JPEG (DCT) image found inside the PDF.',
        );

        foreach ($matches[0] as $candidate) {
            $decoded = @imagecreatefromstring($candidate);
            if ($decoded === false || imagesx($decoded) <= 320 || imagesy($decoded) <= 240) {
                continue;
            }

            $pixel = imagecolorat($decoded, 320, 240);
            if ((($pixel >> 16) & 0xFF) > 120 && (($pixel >> 8) & 0xFF) < 120 && ($pixel & 0xFF) < 120) {
                return;
            }
        }

        $this->fail('No embedded image contains the expected red center pixel.');
    }

    public function test_pdf_cannot_be_generated_when_documents_are_missing(): void
    {
        $this->actingAsUser();
        $case = WorkerCase::create([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'ناقص',
            'passport_number' => 'P5555555',
            'ticket_number' => 'T-5555',
            'status' => CaseStatus::review,
        ]);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('لا يمكن توليد الـPDF');

        app(GenerateCasePdf::class)->handle($case);
    }

    public function test_pdf_cannot_be_generated_when_evaluation_is_not_signed(): void
    {
        $this->actingAsUser();
        $case = WorkerCase::create([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'غير موقّع',
            'passport_number' => 'P6666666',
            'ticket_number' => 'T-6666',
            'status' => CaseStatus::review,
        ]);

        $stored = app(StoreCaseDocument::class);

        $stored->handle($case, Station::reception, 'worker_photo', $this->brightImageFile('worker.png'), $this->user->id);
        $stored->handle($case, Station::reception, 'passport', $this->brightImageFile('passport.png'), $this->user->id);
        $stored->handle($case, Station::reception, 'ticket', $this->brightImageFile('ticket.png'), $this->user->id);
        $stored->handle($case, Station::theory, 'theory_photo', $this->brightImageFile('theory.png'), $this->user->id);
        $stored->handle($case, Station::practical, 'practical_photo', $this->brightImageFile('practical.png'), $this->user->id);

        $scores = array_fill(1, 13, 3);
        $scores[1] = 5;

        app(SaveEvaluation::class)->handle(
            $case,
            $scores,
        );

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('لا يمكن توليد الـPDF');

        app(GenerateCasePdf::class)->handle($case);
    }

    public function test_complete_case_generates_a_valid_pdf_with_expected_filename(): void
    {
        $this->actingAsUser();
        $case = $this->createCompleteCase();

        $relative = app(GenerateCasePdf::class)->handle($case);

        $absolute = Storage::disk('local')->path($relative);

        $this->assertFileExists($absolute);
        $this->assertSame('%PDF-', substr(file_get_contents($absolute, false, null, 0), 0, 5));
        $this->assertLessThanOrEqual(310 * 1024, filesize($absolute));
        $this->assertSame(2, preg_match_all('/\/Type\s*\/Page\b/', file_get_contents($absolute)));

        $expectedName = $case->ticket_number.'_'.now()->format('Y-m-d').'_v1.pdf';
        $this->assertStringEndsWith($expectedName, $relative);

        $this->assertPdfEmbedsBrightImage($absolute);
    }

    public function test_each_pdf_page_includes_the_accreditation_logo(): void
    {
        $this->actingAsUser();
        $case = $this->createCompleteCase();
        $viewData = [];
        View::composer('pdf.case-report', function ($view) use (&$viewData): void {
            $viewData = $view->getData();
        });

        $relative = app(GenerateCasePdf::class)->handle($case);
        $pdf = Storage::disk('local')->get($relative);
        $html = view('pdf.case-report', $viewData)->render();

        $this->assertSame(2, preg_match_all('/\/Type\s*\/Page\b/', $pdf));
        $this->assertLessThanOrEqual(310 * 1024, strlen($pdf));
        $document = new \DOMDocument;
        $document->loadHTML('<?xml encoding="UTF-8">'.$html);
        $xpath = new \DOMXPath($document);
        $pages = $xpath->query('//div[contains(@class, "page")]');

        $this->assertCount(2, $pages);
        foreach ($pages as $page) {
            $logos = $xpath->query('.//img[@class="accreditation-logo" and @alt="الاعتماد المهني"]', $page);
            $this->assertCount(1, $logos);
            $this->assertSame(
                'data:image/jpeg;base64,'.base64_encode(file_get_contents(public_path('accreditation-logo.jpg'))),
                $logos->item(0)->getAttribute('src'),
            );
        }
    }

    public function test_report_shows_the_case_branch_name(): void
    {
        $this->actingAsUser();
        $case = $this->createCompleteCase();
        $branch = Branch::factory()->create(['name' => 'فرع المدينة الصناعية']);
        $case->forceFill(['branch_id' => $branch->id])->save();
        $viewData = [];
        View::composer('pdf.case-report', function ($view) use (&$viewData): void {
            $viewData = $view->getData();
        });

        app(GenerateCasePdf::class)->handle($case->fresh()->load(['documents', 'evaluation']));
        $html = view('pdf.case-report', $viewData)->render();

        $this->assertStringContainsString('فرع المدينة الصناعية', $html);
    }

    public static function stationConfigurations(): array
    {
        return [
            'theory only' => [true, false, 1, ['صورة العامل في المعمل النظري'], ['صورة العامل في المعمل العملي', 'نموذج التقييم العملي']],
            'practical only' => [false, true, 2, ['صورة العامل في المعمل العملي', 'نموذج التقييم العملي'], ['صورة العامل في المعمل النظري']],
            'both stations' => [true, true, 2, ['صورة العامل في المعمل النظري', 'صورة العامل في المعمل العملي', 'نموذج التقييم العملي'], []],
        ];
    }

    public function test_practical_report_shows_worker_details_and_selected_scores_in_the_grid(): void
    {
        $this->actingAsUser();
        $case = $this->createCompleteCase();
        $scores = array_fill(1, 13, 3);
        $scores[1] = 5;
        $scores[2] = 0;
        $case->evaluation()->update(['scores' => $scores]);
        $viewData = [];
        View::composer('pdf.case-report', function ($view) use (&$viewData): void {
            $viewData = $view->getData();
        });

        app(GenerateCasePdf::class)->handle($case->fresh()->load(['documents', 'evaluation']));
        $html = view('pdf.case-report', $viewData)->render();
        $document = new \DOMDocument;
        $document->loadHTML('<?xml encoding="UTF-8">'.$html);
        $xpath = new \DOMXPath($document);
        $practicalPage = $xpath->query('//div[contains(@class, "page")]')->item(1)->textContent;

        $this->assertStringContainsString('محمود علي', $practicalPage);
        $this->assertStringContainsString('P1234567', $practicalPage);
        $this->assertStringContainsString('T-2001', $practicalPage);
        $this->assertStringContainsString('فني صيانة كهربائية', $practicalPage);
        $this->assertStringContainsString($this->user->email, $practicalPage);
        $this->assertStringNotContainsString('رقم هوية المقيّم', $practicalPage);
        $this->assertCount(1, $xpath->query('//tr[@data-criterion="1"]/td[@data-score="5"]/span[@class="selected-score"]'));
        $this->assertCount(1, $xpath->query('//tr[@data-criterion="2"]/td[@data-score="0"]/span[@class="selected-score"]'));
        $this->assertCount(13, $xpath->query('//table[@class="criteria"]//span[@class="selected-score"]'));
    }

    #[DataProvider('stationConfigurations')]
    public function test_pdf_includes_only_required_stations_and_their_images(
        bool $hasTheory,
        bool $hasPractical,
        int $pages,
        array $included,
        array $excluded,
    ): void {
        $this->actingAsUser();
        $case = $this->createCompleteCase();
        $case->update(['has_theory' => $hasTheory, 'has_practical' => $hasPractical]);
        $viewData = [];
        View::composer('pdf.case-report', function ($view) use (&$viewData): void {
            $viewData = $view->getData();
        });

        $relative = app(GenerateCasePdf::class)->handle($case->fresh());
        $pdf = Storage::disk('local')->get($relative);
        $html = view('pdf.case-report', $viewData)->render();

        $this->assertSame($pages, preg_match_all('/\/Type\s*\/Page\b/', $pdf));
        $this->assertLessThanOrEqual(310 * 1024, strlen($pdf));
        $this->assertSame($pages, substr_count($html, 'alt="الاعتماد المهني"'));
        foreach (['صورة العامل', 'صورة جواز السفر (صفحة البيانات)', 'صورة تذكرة الاختبار', ...$included] as $label) {
            $this->assertStringContainsString($label, $html);
        }
        foreach ($excluded as $label) {
            $this->assertStringNotContainsString($label, $html);
        }
        $this->assertCount(3 + (int) $hasTheory + (int) $hasPractical, $viewData['images']);
        $this->assertGreaterThanOrEqual(count($viewData['images']), preg_match_all('/\/Subtype\s*\/Image\b/', $pdf));
        if ($hasPractical) {
            $this->assertStringContainsString('توقيع المقيّم', $html);
            $this->assertStringContainsString('توقيع العامل', $html);
        }
    }

    public function test_pdf_renders_the_selected_template_and_keeps_the_two_page_and_size_limits(): void
    {
        $this->actingAsUser();
        $case = $this->createCompleteCase();
        $criteria = array_fill(0, 13, str_repeat('معيار فحص السلامة والصيانة الكهربائية ', 3));
        $criteria[0] = 'اختبار العزل';
        $template = app(CreateEvaluationTemplate::class)->handle(
            'نموذج فني الكهرباء',
            ['فني صيانة كهربائية'],
            [
                ['title' => 'فحص الكهرباء', 'criteria' => array_slice($criteria, 0, 4)],
                ['title' => 'السلامة', 'criteria' => array_slice($criteria, 4, 3)],
                ['title' => 'الأدوات', 'criteria' => array_slice($criteria, 7, 3)],
                ['title' => 'النظافة', 'criteria' => array_slice($criteria, 10, 3)],
            ],
        );
        $case->forceFill(app(AssignEvaluationTemplate::class)->handle(
            $case->occupation,
            true,
            $template->id,
        ))->save();
        $scores = array_fill(1, 13, 3);
        $scores[1] = 5;
        $case->evaluation()->update(['scores' => $scores]);

        $viewData = [];
        View::composer('pdf.case-report', function ($view) use (&$viewData): void {
            $viewData = $view->getData();
        });

        $relative = app(GenerateCasePdf::class)->handle(
            $case->fresh()->load(['documents', 'evaluation']),
        );
        $absolute = Storage::disk('local')->path($relative);
        $pdf = Storage::disk('local')->get($relative);
        $html = view('pdf.case-report', $viewData)->render();

        $this->assertSame(2, preg_match_all('/\/Type\s*\/Page\b/', $pdf));
        $this->assertLessThanOrEqual(310 * 1024, strlen($pdf));
        $this->assertStringContainsString('نموذج فني الكهرباء', $html);
        $this->assertStringContainsString('فحص الكهرباء', $html);
        $this->assertStringContainsString('اختبار العزل', $html);
        $this->assertStringContainsString(trim($criteria[12]), $html);
        $this->assertStringNotContainsString('أظهر فهماً لأهداف المهمة والغرض منها والعمل على تحقيقها', $html);
        $this->assertPdfEmbedsBrightImage($absolute);
    }

    public function test_large_photos_are_compressed_without_removing_images_or_signatures(): void
    {
        $this->actingAsUser();
        $case = $this->createCompleteCase();
        $stored = app(StoreCaseDocument::class);
        $totalBytes = 0;
        foreach (GenerateCasePdf::REQUIRED_DOCUMENTS as $index => $required) {
            $image = imagecreatetruecolor(1000, 800);
            for ($y = 0; $y < 800; $y++) {
                for ($x = 0; $x < 1000; $x++) {
                    $value = ($x * 73856093 ^ $y * 19349663 ^ $index * 83492791) & 0xFFFFFF;
                    imagesetpixel($image, $x, $y, $value);
                }
            }
            $tmp = tempnam(sys_get_temp_dir(), 'wpdf-noise-');
            imagejpeg($image, $tmp, 90);
            $this->tempFixtures[] = $tmp;
            $totalBytes += filesize($tmp);
            $stored->handle($case, Station::from($required['station']), $required['type'], new UploadedFile($tmp, 'photo.jpg', 'image/jpeg', null, true), $this->user->id);
        }
        $this->assertGreaterThan(300 * 1024, $totalBytes);

        $relative = app(GenerateCasePdf::class)->handle($case->fresh());
        $pdf = Storage::disk('local')->get($relative);

        $this->assertLessThanOrEqual(310 * 1024, strlen($pdf));
        $this->assertSame(2, preg_match_all('/\/Type\s*\/Page\b/', $pdf));
        $this->assertGreaterThanOrEqual(6, preg_match_all('/\/Subtype\s*\/Image\b/', $pdf));
    }

    public function test_invalid_attached_image_is_not_silently_omitted(): void
    {
        $this->actingAsUser();
        $case = $this->createCompleteCase();
        Storage::disk('local')->put($case->documents->firstWhere('type', 'passport')->path, 'not an image');

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('تعذر قراءة إحدى الصور');

        app(GenerateCasePdf::class)->handle($case);
    }

    public function test_photo_orientation_is_preserved_when_compressing(): void
    {
        $this->actingAsUser();
        $case = $this->createCompleteCase();
        $document = $case->documents->firstWhere('type', 'passport');
        $jpeg = Storage::disk('local')->get($document->path);
        $exif = "Exif\0\0II".pack('vVv', 42, 8, 1).pack('vvVv', 0x0112, 3, 1, 6)."\0\0".pack('V', 0);
        Storage::disk('local')->put($document->path, substr($jpeg, 0, 2)."\xff\xe1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2));
        $viewData = [];
        View::composer('pdf.case-report', function ($view) use (&$viewData): void {
            $viewData = $view->getData();
        });

        app(GenerateCasePdf::class)->handle($case);

        $image = imagecreatefromstring(base64_decode(explode(',', $viewData['images'][1]['src'], 2)[1], true));
        $this->assertSame(480, imagesx($image));
        $this->assertSame(640, imagesy($image));
    }

    public function test_transparent_signatures_remain_visible_after_compression(): void
    {
        $this->actingAsUser();
        $case = $this->createCompleteCase();
        $signature = imagecreatetruecolor(200, 100);
        imagealphablending($signature, false);
        imagesavealpha($signature, true);
        imagefill($signature, 0, 0, imagecolorallocatealpha($signature, 0, 0, 0, 127));
        imagefilledrectangle($signature, 50, 25, 150, 75, imagecolorallocate($signature, 0, 0, 0));
        ob_start();
        imagepng($signature);
        $data = 'data:image/png;base64,'.base64_encode(ob_get_clean());
        $case->evaluation()->update(['evaluator_signature' => $data, 'worker_signature' => $data]);
        $viewData = [];
        View::composer('pdf.case-report', function ($view) use (&$viewData): void {
            $viewData = $view->getData();
        });

        app(GenerateCasePdf::class)->handle($case->fresh());

        $image = imagecreatefromstring(base64_decode(explode(',', $viewData['evaluatorSignature'], 2)[1], true));
        $this->assertGreaterThan(240, imagecolorat($image, 10, 10) & 0xFF);
        $this->assertLessThan(15, imagecolorat($image, 100, 50) & 0xFF);
    }

    public function test_long_worker_details_fit_in_two_pages(): void
    {
        $this->actingAsUser();
        $case = $this->createCompleteCase();
        $case->update(['full_name' => str_repeat('محمد ', 50)]);

        $relative = app(GenerateCasePdf::class)->handle($case->fresh()->load(['documents', 'evaluation']));

        $content = Storage::disk('local')->get($relative);
        $this->assertSame(2, preg_match_all('/\/Type\s*\/Page\b/', $content));
    }

    public function test_pdf_cannot_be_generated_when_the_occupation_task_card_is_not_selected(): void
    {
        $this->actingAsUser();
        $case = $this->createCompleteCase();
        $this->attachTaskCardToOccupation($case);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('بطاقة المهمة المختارة');

        app(GenerateCasePdf::class)->handle($case->fresh()->load(['documents', 'evaluation']));
    }

    public function test_practical_page_includes_only_the_selected_task_card(): void
    {
        $this->actingAsUser();
        $case = $this->createCompleteCase();
        $matched = $this->attachTaskCardToOccupation($case);
        $other = TaskCard::factory()->hard()->create([
            'equipment' => 'معدات بطاقة أخرى',
            'scenario' => 'موقف بطاقة أخرى',
            'steps' => "خطوة أولى لبطاقة أخرى\nخطوة ثانية لبطاقة أخرى",
        ]);
        DB::table('task_card_professions')->insert([
            ['task_card_id' => $other->id, 'profession' => $case->occupation],
        ]);
        $case->evaluation()->update(['task_card_id' => $matched->id]);

        $viewData = [];
        View::composer('pdf.case-report', function ($view) use (&$viewData): void {
            $viewData = $view->getData();
        });

        app(GenerateCasePdf::class)->handle($case->fresh()->load(['documents', 'evaluation']));
        $html = view('pdf.case-report', $viewData)->render();
        $document = new \DOMDocument;
        $document->loadHTML('<?xml encoding="UTF-8">'.$html);
        $xpath = new \DOMXPath($document);

        $this->assertCount(1, $xpath->query('//table[@class="task-card"]'));
        $this->assertStringContainsString('موقف بطاقة الاختبار', $html);
        $this->assertStringContainsString('معدات بطاقة الاختبار', $html);
        $this->assertStringNotContainsString('موقف بطاقة أخرى', $html);
        $this->assertStringNotContainsString('معدات بطاقة أخرى', $html);
        $this->assertStringNotContainsString('خطوة أولى لبطاقة أخرى', $html);
    }

    public function test_task_card_text_is_cleaned_of_html_artifacts_before_rendering(): void
    {
        $this->actingAsUser();
        $case = $this->createCompleteCase();
        $card = $this->attachTaskCardToOccupation($case);
        $card->update([
            'equipment' => 'معدات أولى<br />معدات ثانية',
            'scenario' => 'موقف &quot;الامتحان&quot; الأول',
            'steps' => 'خطوة &quot;تحضيرية&quot;<br />خطوة ثانية',
        ]);
        $case->evaluation()->update(['task_card_id' => $card->id]);

        $viewData = [];
        View::composer('pdf.case-report', function ($view) use (&$viewData): void {
            $viewData = $view->getData();
        });

        app(GenerateCasePdf::class)->handle($case->fresh()->load(['documents', 'evaluation']));
        $html = view('pdf.case-report', $viewData)->render();
        $document = new \DOMDocument;
        $document->loadHTML('<?xml encoding="UTF-8">'.$html);
        $xpath = new \DOMXPath($document);

        $cells = $xpath->query('//table[@class="task-card"]//td');
        $this->assertSame('موقف "الامتحان" الأول', $cells[3]->textContent);
        $this->assertStringContainsString('معدات أولى', $cells[1]->textContent);
        $this->assertStringContainsString('معدات ثانية', $cells[1]->textContent);
        $this->assertStringContainsString('خطوة "تحضيرية"', $cells[7]->textContent);
        $this->assertStringContainsString('خطوة ثانية', $cells[7]->textContent);
        $this->assertStringContainsString('<br', $document->saveHTML($cells[1]));
        $this->assertStringContainsString('<br', $document->saveHTML($cells[7]));
        $this->assertStringNotContainsString('&amp;quot;', $html);
        $this->assertStringNotContainsString('&lt;br', $html);
    }

    public function test_task_card_rows_are_reordered_and_styled(): void
    {
        $this->actingAsUser();
        $case = $this->createCompleteCase();
        $card = $this->attachTaskCardToOccupation($case);
        $case->evaluation()->update(['task_card_id' => $card->id]);

        $viewData = [];
        View::composer('pdf.case-report', function ($view) use (&$viewData): void {
            $viewData = $view->getData();
        });

        app(GenerateCasePdf::class)->handle($case->fresh()->load(['documents', 'evaluation']));
        $html = view('pdf.case-report', $viewData)->render();
        $document = new \DOMDocument;
        $document->loadHTML('<?xml encoding="UTF-8">'.$html);
        $xpath = new \DOMXPath($document);

        $rows = $xpath->query('//table[@class="task-card"]/tr');
        $this->assertCount(3, $rows);

        $labels = [];
        foreach ($rows as $row) {
            $labels[] = $row->getElementsByTagName('td')->item(0)->textContent;
        }
        $this->assertSame('المعدات والأدوات والمستلزمات', $labels[0]);
        $this->assertSame('الموقف', $labels[1]);
        $this->assertSame('الخطوات الرئيسية', $labels[2]);

        $this->assertSame('equipment-value', $rows[0]->getElementsByTagName('td')->item(1)->getAttribute('class'));
        $this->assertSame('scenario-value', $rows[1]->getElementsByTagName('td')->item(1)->getAttribute('class'));
        $this->assertSame('steps-value', $rows[2]->getElementsByTagName('td')->item(1)->getAttribute('class'));
    }

    public function test_pdf_with_task_card_keeps_the_two_page_and_size_limits(): void
    {
        $this->actingAsUser();
        $case = $this->createCompleteCase();
        $card = $this->attachTaskCardToOccupation($case);
        $case->evaluation()->update(['task_card_id' => $card->id]);

        $relative = app(GenerateCasePdf::class)->handle($case->fresh()->load(['documents', 'evaluation']));
        $pdf = Storage::disk('local')->get($relative);

        $this->assertSame(2, preg_match_all('/\/Type\s*\/Page\b/', $pdf));
        $this->assertLessThanOrEqual(310 * 1024, strlen($pdf));
    }

    public function test_generate_pdf_button_shows_error_when_incomplete(): void
    {
        $this->actingAsUser();
        $case = WorkerCase::create([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'ناقص',
            'passport_number' => 'P7777777',
            'ticket_number' => 'T-7777',
            'status' => CaseStatus::review,
        ]);

        Livewire::test(ReviewStation::class)
            ->call('selectCase', $case->id)
            ->call('generatePdf')
            ->assertSee('لا يمكن توليد الـPDF', false)
            ->assertDontSee('تحميل PDF')
            ->assertSee('توليد PDF');
    }

    public function test_generating_after_return_to_practical_requires_new_signatures(): void
    {
        $this->actingAsUser();
        $case = $this->createCompleteCase();

        app(GenerateCasePdf::class)->handle($case);

        app(ReturnCase::class)->handle($case, Station::practical, 'أعد التوقيع', $this->user->id);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('لا يمكن توليد الـPDF');

        app(GenerateCasePdf::class)->handle($case->fresh());
    }

    public function test_download_route_streams_the_latest_pdf(): void
    {
        $this->actingAsUser();
        $case = $this->createCompleteCase();

        app(GenerateCasePdf::class)->handle($case);

        $response = $this->get(route('pdf.download', $case));

        $response->assertOk();
        $this->assertStringContainsString(
            rawurlencode($case->ticket_number.'_'.$case->full_name.'.pdf'),
            (string) $response->headers->get('Content-Disposition'),
        );
    }

    public function test_download_route_returns_404_when_no_pdf_exists(): void
    {
        $this->actingAsUser();
        $case = $this->createCompleteCase();

        $this->get(route('pdf.download', $case))->assertNotFound();
    }

    public function test_download_route_is_protected_from_guests(): void
    {
        $this->actingAsUser();
        $case = $this->createCompleteCase();
        $this->app['auth']->forgetGuards();

        $this->get(route('pdf.download', $case))->assertRedirect('/login');
    }

    public function test_print_route_serves_the_pdf_inline(): void
    {
        $this->actingAsUser();
        $case = $this->createCompleteCase();

        app(GenerateCasePdf::class)->handle($case);

        $response = $this->get(route('pdf.print', $case));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('inline', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString(
            rawurlencode($case->ticket_number.'_'.$case->full_name.'.pdf'),
            (string) $response->headers->get('Content-Disposition'),
        );
        $response->assertSee('%PDF-', false);
    }

    public function test_print_route_returns_404_when_no_pdf_exists(): void
    {
        $this->actingAsUser();
        $case = $this->createCompleteCase();

        $this->get(route('pdf.print', $case))->assertNotFound();
    }

    public function test_print_route_is_protected_from_guests(): void
    {
        $this->actingAsUser();
        $case = $this->createCompleteCase();
        $this->app['auth']->forgetGuards();

        $this->get(route('pdf.print', $case))->assertRedirect('/login');
    }

    public function test_review_station_shows_print_link_after_generation(): void
    {
        $this->actingAsUser();
        $case = $this->createCompleteCase();

        Livewire::test(ReviewStation::class)
            ->call('selectCase', $case->id)
            ->call('generatePdf')
            ->assertSee('تحميل PDF', false)
            ->assertSee('طباعة PDF', false)
            ->call('backToList')
            ->assertSee('ملفات PDF المولّدة')
            ->assertSee($case->full_name)
            ->assertSee($case->ticket_number);

    }

    public function test_review_station_detects_existing_pdf_without_generation(): void
    {
        $this->actingAsUser();
        $case = $this->createCompleteCase();

        app(GenerateCasePdf::class)->handle($case);

        Livewire::test(ReviewStation::class)
            ->call('selectCase', $case->id)
            ->assertSee('تحميل PDF', false)
            ->assertSee('طباعة PDF', false);
    }

    public function test_review_station_hides_pdf_links_when_no_pdf_exists(): void
    {
        $this->actingAsUser();
        $case = $this->createCompleteCase();

        Livewire::test(ReviewStation::class)
            ->call('selectCase', $case->id)
            ->assertDontSee('تحميل PDF', false)
            ->assertDontSee('طباعة PDF', false);
    }
}
