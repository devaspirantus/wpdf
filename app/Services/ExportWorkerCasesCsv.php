<?php

namespace App\Services;

use App\Enums\CaseStatus;
use App\Models\WorkerCase;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportWorkerCasesCsv
{
    /**
     * Stream a CSV report of all worker cases, optionally filtered the same
     * way the auditor dashboard table is filtered. The file is UTF-8 with a
     * BOM so the Arabic text opens correctly in Excel.
     */
    public function stream(?string $search, ?string $status): StreamedResponse
    {
        $handle = $this->build($search, $status);

        $response = new StreamedResponse(function () use ($handle): void {
            while (! feof($handle)) {
                echo fread($handle, 8192);
            }
            fclose($handle);
        });
        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $response->headers->set(
            'Content-Disposition',
            'attachment; filename="worker-cases_'.Carbon::now()->format('Y-m-d_H-i').'.csv"',
        );

        return $response;
    }

    /**
     * Flatten the filtered worker cases into one CSV file handle.
     */
    /**
     * @return resource
     */
    private function build(?string $search, ?string $status)
    {
        $handle = fopen('php://temp', 'w+b');

        if ($handle === false) {
            throw new \RuntimeException('تعذر إنشاء ملف التصدير');
        }

        // BOM so the Arabic text opens correctly in Excel.
        fwrite($handle, "\u{FEFF}");
        fputcsv($handle, $this->headers());

        $statusEnum = CaseStatus::tryFrom($status ?? '');
        $term = trim($search ?? '');
        $timeline = app(CaseStationTimeline::class);
        $rows = [];

        WorkerCase::query()
            ->with(['branch', 'labType', 'project', 'latestReturn.assignedTo', 'documents.creator', 'evaluation'])
            ->when($statusEnum !== null, fn (Builder $query) => $query->where('status', $statusEnum))
            ->when($term !== '', function (Builder $query) use ($term): void {
                $query->where(function (Builder $query) use ($term): void {
                    $like = '%'.$term.'%';
                    $query->where('full_name', 'like', $like)
                        ->orWhere('occupation', 'like', $like)
                        ->orWhere('passport_number', 'like', $like)
                        ->orWhere('ticket_number', 'like', $like);
                });
            })
            ->chunkById(100, function (Collection $cases) use (&$rows, $timeline): void {
                foreach ($cases as $caseItem) {
                    $rows[] = [
                        'updated_at' => $caseItem->updated_at,
                        'columns' => $this->row($caseItem, $timeline->timeline($caseItem)),
                    ];
                }
            });

        usort($rows, fn (array $a, array $b): int => $b['updated_at']->getTimestamp() <=> $a['updated_at']->getTimestamp());

        foreach ($rows as $item) {
            fputcsv($handle, $item['columns']);
        }

        rewind($handle);

        return $handle;
    }

    /**
     * @return list<string>
     */
    private function headers(): array
    {
        return [
            'اسم العامل',
            'المهنة',
            'رقم الجواز',
            'رقم التذكرة',
            'الفرع',
            'الحالة',
            'بداية التسجيل',
            'آخر تحديث',
            'رقم الهوية في بلد الإقامة',
            'رقم الإقامة السابقة',
            'سبق المشاركة',
            'نوع المختبر',
            'اسم المشروع',
            'محطة الإرجاع النشطة',
            'المُكلَّف بالإرجاع',
            'سبب الإرجاع',
            'توقيت الاستقبال',
            'المستخدم (الاستقبال)',
            'المدة (الاستقبال)',
            'توقيت النظرية',
            'المستخدم (النظرية)',
            'المدة (النظرية)',
            'توقيت العملي',
            'المستخدم (العملي)',
            'المدة (العملي)',
            'توقيت مراجعة البيانات',
            'المستخدم (المراجعة)',
            'المدة (المراجعة)',
            'وقت توقيع التقييم',
            'المقيّم',
            'محطة الإرجاع الأخيرة',
            'سبب آخر إرجاع',
        ];
    }

    /**
     * @param  array{start: CarbonInterface, stations: list<array<string, mixed>>}  $timeline
     * @return list<string>
     */
    private function row(WorkerCase $case, array $timeline): array
    {
        $station = [];

        foreach ($timeline['stations'] as $stage) {
            $station[$stage['key']] = $stage;
        }

        $returned = $case->isReturned() ? $case->latestReturn : null;
        $latestReturn = $case->latestReturn;

        return [
            (string) $case->full_name,
            (string) $case->occupation,
            (string) $case->passport_number,
            (string) $case->ticket_number,
            $case->branch?->name ?? '',
            $case->status->arabicName(),
            CaseStationTimeline::formatAt($timeline['start']),
            $case->updated_at?->format('d/m/Y H:i') ?? '',
            $case->country_id_number === null ? '' : (string) $case->country_id_number,
            $case->previous_residency_number === null ? '' : (string) $case->previous_residency_number,
            $case->has_participation === null ? '' : ($case->has_participation ? 'نعم' : 'لا'),
            $case->labType?->name ?? '',
            $case->project?->name ?? '',
            $returned?->returned_to_station?->arabicName() ?? '',
            $returned?->assignedTo?->name ?? '',
            $returned?->note ?? '',
            CaseStationTimeline::formatAt($station['reception']['at'] ?? null),
            $station['reception']['user'] ?? '',
            CaseStationTimeline::formatDuration($station['reception']['seconds'] ?? null),
            CaseStationTimeline::formatAt($station['theory']['at'] ?? null),
            $station['theory']['user'] ?? '',
            CaseStationTimeline::formatDuration($station['theory']['seconds'] ?? null),
            CaseStationTimeline::formatAt($station['practical']['at'] ?? null),
            $station['practical']['user'] ?? '',
            CaseStationTimeline::formatDuration($station['practical']['seconds'] ?? null),
            CaseStationTimeline::formatAt($station['review']['at'] ?? null),
            $station['review']['user'] ?? '',
            CaseStationTimeline::formatDuration($station['review']['seconds'] ?? null),
            $case->evaluation?->signed_at === null
                ? ''
                : CaseStationTimeline::formatAt($case->evaluation->signed_at),
            $case->evaluation?->evaluator_name ?? '',
            $latestReturn?->returned_to_station?->arabicName() ?? '',
            $latestReturn?->note ?? '',
        ];
    }
}
