<?php

namespace Tests\Feature;

use App\Enums\CaseStatus;
use App\Models\User;
use App\Models\WorkerCase;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WorkerCasesCsvExportTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAuditor(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'auditor']));
    }

    private function makeCase(string $ticket, string $name, string $occupation = 'فني صيانة كهربائية'): WorkerCase
    {
        return WorkerCase::create([
            'occupation' => $occupation,
            'full_name' => $name,
            'passport_number' => 'P'.$ticket,
            'ticket_number' => $ticket,
            'status' => CaseStatus::review,
        ]);
    }

    /**
     * @return list<list<string>>
     */
    private function parse(string $csv): array
    {
        $handle = fopen('php://temp', 'w+b');
        fwrite($handle, $csv);
        rewind($handle);

        $rows = [];

        while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
            $rows[] = $row;
        }

        fclose($handle);

        return $rows;
    }

    public function test_guest_cannot_export_cases(): void
    {
        $this->getJson('/cases/export')->assertStatus(401);
    }

    #[DataProvider('nonAuditorRoles')]
    public function test_non_auditor_roles_cannot_export_cases(string $role): void
    {
        $this->makeCase('X-1', 'عامل مرفوض');
        $this->actingAs(User::factory()->create(['role' => $role]));

        $this->get('/cases/export')->assertForbidden();
    }

    /**
     * @return list<array{string}>
     */
    public static function nonAuditorRoles(): array
    {
        return [
            'reception' => ['reception'],
            'theory' => ['theory'],
            'practical' => ['practical'],
            'review' => ['review'],
            'admin' => ['admin'],
        ];
    }

    public function test_auditor_exports_all_cases_as_csv(): void
    {
        $this->actingAsAuditor();
        $this->makeCase('T-1', 'خالد علي', 'فني تكييف ومكيف');
        $this->makeCase('T-2', 'سالم محمد', 'فني تكييف ومكيف');

        $response = $this->get('/cases/export');
        $response->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertDownload();

        $csv = $response->streamedContent();
        $this->assertTrue(str_starts_with($csv, "\u{FEFF}"), 'The export must start with a UTF-8 BOM for Excel.');

        $rows = $this->parse($csv);
        $this->assertCount(3, $rows, 'A header row plus one row per case.');
        $this->assertCount(32, $rows[0], 'The header width must be stable.');
        $this->assertSame(32, count($rows[1]), 'Each row must match the header width.');
        $this->assertSame('خالد علي', $rows[1][0]);
        $this->assertSame('سالم محمد', $rows[2][0]);
    }

    public function test_export_includes_registration_start_and_placeholder_values(): void
    {
        $this->actingAsAuditor();

        Carbon::setTestNow('2026-07-01 09:00:00');
        $this->makeCase('T-9', 'منصور سعد');
        Carbon::setTestNow();

        $response = $this->get('/cases/export');
        $csv = $response->assertOk()->streamedContent();

        $rows = $this->parse($csv);
        $header = $rows[0];
        $row = $rows[1];

        $this->assertSame(
            '01/07/2026 09:00',
            $row[array_search('بداية التسجيل', $header, true)],
        );

        // A brand new reception case has no documents or evaluation yet:
        // its station cells show the "—" placeholder.
        $this->assertSame(
            '—',
            $row[array_search('توقيت النظرية', $header, true)],
        );
        $this->assertSame(
            '',
            $row[array_search('وقت توقيع التقييم', $header, true)],
        );
    }

    public function test_export_respects_search_and_status_filters(): void
    {
        $this->actingAsAuditor();
        $this->makeCase('T-3', 'ماجد ناصر');
        $this->makeCase('T-4', 'عبد الله سالم');
        $this->makeCase('T-5', 'فهد عايد', 'فني لحام');

        $response = $this->get('/cases/export?search='.rawurlencode('فني صيانة كهربائية'));
        $rows = $this->parse($response->assertOk()->streamedContent());

        $this->assertCount(3, $rows, 'Only the two matching cases plus the header row.');
        $names = [$rows[1][0], $rows[2][0]];
        $this->assertContains('ماجد ناصر', $names);
        $this->assertContains('عبد الله سالم', $names);
        $this->assertNotContains('فهد عايد', $names);

        $response = $this->get('/cases/export?status=review');
        $rows = $this->parse($response->assertOk()->streamedContent());
        $this->assertCount(4, $rows, 'All three cases are in review status.');

        $response = $this->get('/cases/export?status=cancelled');
        $rows = $this->parse($response->assertOk()->streamedContent());
        $this->assertCount(1, $rows, 'Only the header row when nothing matches.');
    }

    public function test_export_orders_cases_by_last_update_and_keeps_return_details(): void
    {
        $this->actingAsAuditor();

        Carbon::setTestNow('2026-07-01 09:00:00');
        $older = $this->makeCase('T-6', 'بدر سالم');
        Carbon::setTestNow('2026-07-05 12:00:00');
        $newer = $this->makeCase('T-7', 'نايف سعد');
        Carbon::setTestNow();

        $this->assertSame('2026-07-01', $older->updated_at->toDateString());
        $this->assertSame('2026-07-05', $newer->updated_at->toDateString());

        $response = $this->get('/cases/export');
        $rows = $this->parse($response->assertOk()->streamedContent());

        $this->assertSame('نايف سعد', $rows[1][0]);
        $this->assertSame('بدر سالم', $rows[2][0]);

        $header = $rows[0];
        $this->assertSame('', $rows[1][array_search('محطة الإرجاع النشطة', $header, true)]);
        $this->assertSame('', $rows[1][array_search('محطة الإرجاع الأخيرة', $header, true)]);
    }
}
