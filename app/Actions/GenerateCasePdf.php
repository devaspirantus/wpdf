<?php

namespace App\Actions;

use App\Enums\Station;
use App\Models\TaskCard;
use App\Models\WorkerCase;
use App\Services\EvaluationTemplateData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Mpdf\Mpdf;
use Mpdf\MpdfException;

class GenerateCasePdf
{
    private const MAX_PDF_BYTES = 310 * 1024;

    /**
     * @var list<array{type: string, station: string}>
     */
    public const REQUIRED_DOCUMENTS = [
        ['type' => 'worker_photo', 'station' => 'reception'],
        ['type' => 'passport', 'station' => 'reception'],
        ['type' => 'ticket', 'station' => 'reception'],
        ['type' => 'theory_photo', 'station' => 'theory'],
        ['type' => 'practical_photo', 'station' => 'practical'],
    ];

    public const DOCUMENT_LABELS = [
        'worker_photo' => 'صورة العامل',
        'passport' => 'صورة جواز السفر (صفحة البيانات)',
        'ticket' => 'صورة تذكرة الاختبار',
        'theory_photo' => 'صورة العامل في المعمل النظري',
        'practical_photo' => 'صورة العامل في المعمل العملي',
    ];

    public function handle(WorkerCase $case): string
    {
        $missing = $this->missingItems($case);

        if ($missing !== []) {
            throw new LogicException('لا يمكن توليد الـPDF قبل اكتمال الملف. الناقص: '.implode('، ', $missing));
        }

        $requiredDocuments = $this->requiredDocuments($case);

        $documents = $case->documents;

        $evaluation = $case->has_practical ? $case->evaluation : null;
        $selectedTaskCard = $evaluation?->taskCard;
        $taskCardScenario = $selectedTaskCard === null ? null : $this->cleanMultiLineText($selectedTaskCard->scenario);
        $taskCardEquipment = $selectedTaskCard === null ? null : $this->cleanMultiLineText($selectedTaskCard->equipment);
        $taskCardSteps = $selectedTaskCard === null ? null : $this->cleanMultiLineText($selectedTaskCard->steps);
        $templateData = app(EvaluationTemplateData::class);
        $sections = $case->has_practical ? $templateData->sections($case) : SaveEvaluation::SECTIONS;
        $templateName = $case->has_practical ? $templateData->name($case) : null;
        $accreditationLogo = 'data:image/jpeg;base64,'.base64_encode(file_get_contents(public_path('accreditation-logo.jpg')));
        $pdf = '';

        foreach ([[1200, 75], [900, 55], [700, 35], [550, 25], [450, 25], [350, 25]] as [$maxDimension, $quality]) {
            $images = [];
            foreach ($requiredDocuments as $required) {
                $document = $documents->firstWhere('type', $required['type']);
                $images[] = [
                    'label' => self::DOCUMENT_LABELS[$required['type']],
                    'src' => $this->compressedImageDataUri(Storage::disk('local')->get($document->path), $maxDimension, $quality),
                    'station' => $this->stationName(Station::from($required['station'])),
                ];
            }

            $html = view('pdf.case-report', [
                'case' => $case,
                'evaluation' => $evaluation,
                'taskCard' => $selectedTaskCard,
                'taskCardScenario' => $taskCardScenario,
                'taskCardEquipment' => $taskCardEquipment,
                'taskCardSteps' => $taskCardSteps,
                'images' => $images,
                'evaluatorSignature' => $evaluation ? $this->compressedSignature($evaluation->evaluator_signature, $maxDimension, $quality) : null,
                'workerSignature' => $evaluation ? $this->compressedSignature($evaluation->worker_signature, $maxDimension, $quality) : null,
                'sections' => $sections,
                'scale' => SaveEvaluation::SCALE,
                'templateName' => $templateName,
                'centerName' => config('wpdf.center_name'),
                'accreditationLogo' => $accreditationLogo,
            ])->render();

            try {
                $mpdf = new Mpdf([
                    'mode' => 'utf-8',
                    'format' => 'A4',
                    'leftToRight' => false,
                    'dir' => 'rtl',
                    'default_font' => config('wpdf.arabic_font'),
                    'fontDir' => [config('wpdf.font_directory')],
                    'fontdata' => [
                        config('wpdf.arabic_font') => [
                            'R' => 'IBMPlexSansArabic-Regular.ttf',
                            'B' => 'IBMPlexSansArabic-Bold.ttf',
                            'useOTL' => 0x80,
                            'useKashida' => 75,
                        ],
                    ],
                    'tempDir' => storage_path('app/mpdf'),
                ]);
                $mpdf->SetMargins(0, 0, 0);
                $mpdf->bMargin = 12;
                $mpdf->setCompression(false);
                $mpdf->SetFooter(
                    '|<span style="font-family:'.config('wpdf.arabic_font').';font-size:9px">منصة اختبارات العمالة — صفحة {PAGENO} من {nb}</span>|'
                );
                $mpdf->SetDisplayMode('real');
                $mpdf->WriteHTML($html);
            } catch (MpdfException $e) {
                report($e);

                continue;
            }

            $pageCount = $mpdf->page;
            $pdf = $mpdf->Output('', 'S');

            if ($pageCount < 1 || $pageCount > 2) {
                throw new LogicException('تعذر توليد الـPDF في صفحتين. يرجى مراجعة طول البيانات.');
            }

            if (strlen($pdf) <= self::MAX_PDF_BYTES) {
                $date = now()->format('Y-m-d');
                $relPath = "cases/{$case->id}/pdf/{$case->ticket_number}_{$date}_v1.pdf";
                if (! Storage::disk('local')->put($relPath, $pdf)) {
                    throw new LogicException('فشل حفظ ملف الـPDF. حاول مجددا.');
                }

                return $relPath;
            }
        }

        throw new LogicException('تعذر تقليل حجم الـPDF إلى 300 كيلوبايت مع الاحتفاظ بجميع الصور (الحجم: '.round(strlen($pdf) / 1024).' كيلوبايت).');
    }

    /**
     * @return list<array{type: string, station: string}>
     */
    protected function requiredDocuments(WorkerCase $case): array
    {
        return array_values(array_filter(self::REQUIRED_DOCUMENTS, fn (array $required): bool => match ($required['type']) {
            'theory_photo' => (bool) $case->has_theory,
            'practical_photo' => (bool) $case->has_practical,
            default => true,
        }));
    }

    /**
     * @return list<string>
     */
    protected function missingItems(WorkerCase $case): array
    {
        $missing = [];

        $documents = $case->documents;

        foreach ($this->requiredDocuments($case) as $required) {
            if (! $documents->contains('type', $required['type'])) {
                $missing[] = self::DOCUMENT_LABELS[$required['type']];

                continue;
            }

            $document = $documents->firstWhere('type', $required['type']);

            if (! Storage::disk('local')->exists($document->path)) {
                $missing[] = self::DOCUMENT_LABELS[$required['type']];
            }
        }

        if (! $case->has_practical) {
            return $missing;
        }

        $evaluation = $case->evaluation;

        if ($evaluation === null) {
            $missing[] = 'نموذج التقييم';
        } else {
            if (! $evaluation->evaluator_signature || ! $evaluation->worker_signature) {
                $missing[] = 'التوقيعان (المقيّم والعامل)';
            }
            if (! $evaluation->signed_at) {
                $missing[] = 'تأكيد التوقيع';
            }
            if ($evaluation->task_card_id === null && $this->occupationHasTaskCards($case)) {
                $missing[] = 'بطاقة المهمة المختارة';
            }
        }

        return $missing;
    }

    private function occupationHasTaskCards(WorkerCase $case): bool
    {
        return TaskCard::query()
            ->whereIn(
                'id',
                DB::table('task_card_professions')
                    ->select('task_card_id')
                    ->where('profession', $case->occupation),
            )
            ->exists();
    }

    private function compressedSignature(string $signature, int $maxDimension, int $quality): string
    {
        $parts = explode(',', $signature, 2);
        $binary = isset($parts[1]) ? base64_decode($parts[1], true) : false;

        if ($binary === false) {
            throw new LogicException('تعذر قراءة صورة التوقيع.');
        }

        return $this->compressedImageDataUri($binary, $maxDimension, $quality);
    }

    private function compressedImageDataUri(string $binary, int $maxDimension, int $quality): string
    {
        $source = @imagecreatefromstring($binary);
        if ($source === false) {
            throw new LogicException('تعذر قراءة إحدى الصور المرفقة أو التوقيعات.');
        }

        if (str_starts_with($binary, "\xff\xd8")) {
            $stream = fopen('php://temp', 'w+b');
            fwrite($stream, $binary);
            rewind($stream);
            $orientation = @exif_read_data($stream)['Orientation'] ?? 1;
            fclose($stream);

            if (in_array($orientation, [2, 5, 7], true)) {
                imageflip($source, IMG_FLIP_HORIZONTAL);
            } elseif ($orientation === 4) {
                imageflip($source, IMG_FLIP_VERTICAL);
            }

            $angle = match ($orientation) {
                3 => 180,
                5, 8 => 90,
                6, 7 => -90,
                default => 0,
            };
            if ($angle !== 0) {
                $source = imagerotate($source, $angle, 0);
            }
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $ratio = min(1, $maxDimension / max($width, $height));
        $newWidth = max(1, (int) round($width * $ratio));
        $newHeight = max(1, (int) round($height * $ratio));
        $image = imagecreatetruecolor($newWidth, $newHeight);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        imagecopyresampled($image, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        ob_start();
        $encoded = imagejpeg($image, null, $quality);
        $jpeg = ob_get_clean();

        if (! $encoded || $jpeg === false) {
            throw new LogicException('تعذر ضغط إحدى الصور المرفقة أو التوقيعات.');
        }

        return 'data:image/jpeg;base64,'.base64_encode($jpeg);
    }

    protected function stationName(Station $station): string
    {
        return match ($station) {
            Station::reception => 'محطة الاستقبال',
            Station::theory => 'المختبر النظري',
            Station::practical => 'المختبر العملي',
            Station::review => 'محطة رفع البيانات',
        };
    }

    /**
     * Removes stray HTML markup and decodes HTML entities that end up
     * stored verbatim in multiline text fields (e.g. task card inputs).
     */
    public function cleanMultiLineText(?string $text): string
    {
        if ($text === null || $text === '') {
            return '';
        }

        $text = preg_replace('/<br\s*\/?\s*>/i', "\n", $text);
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/\n{2,}/", "\n", $text);

        return trim($text);
    }
}
