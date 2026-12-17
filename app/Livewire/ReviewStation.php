<?php

namespace App\Livewire;

use App\Actions\GenerateCasePdf;
use App\Actions\ReturnCase;
use App\Actions\SaveEvaluation;
use App\Enums\CaseStatus;
use App\Enums\Role;
use App\Enums\Station;
use App\Models\TaskCard;
use App\Models\WorkerCase;
use App\Services\CaseStateMachine;
use App\Services\EvaluationTemplateData;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithPagination;
use LogicException;

class ReviewStation extends Component
{
    use WithPagination;

    public ?int $caseId = null;

    public string $search = '';

    public function mount(): void
    {
        $caseId = request()->query('case');

        if ($caseId !== null && $caseId !== '') {
            $this->selectCase((int) $caseId);
        }
    }

    public ?string $returnStation = null;

    public string $returnNote = '';

    public ?string $returnError = null;

    public ?string $returnSuccess = null;

    public ?string $pdfError = null;

    public ?string $pdfPath = null;

    public ?string $pdfPrintPath = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function selectCase(int $caseId): void
    {
        $this->caseId = $caseId;
        $this->resetReturnForm();
        $this->resetPdf();
    }

    public function backToList(): void
    {
        $this->reset('caseId');
        $this->resetReturnForm();
        $this->resetPdf();
    }

    public function generatePdf(): void
    {
        $this->assertCanMutate();

        $this->resetPdf();

        $caseId = $this->caseId;

        if ($caseId === null) {
            $this->pdfError = 'لا توجد حالة مختارة';

            return;
        }

        $case = WorkerCase::find($caseId);

        if ($case === null) {
            $this->pdfError = 'الحالة غير موجودة';

            return;
        }

        try {
            app(GenerateCasePdf::class)->handle($case);
            app(CaseStateMachine::class)->complete($case);
            $this->pdfPath = route('pdf.download', $case);
            $this->pdfPrintPath = route('pdf.print', $case);
            $this->returnSuccess = 'تم توليد ملف الـPDF بنجاح — الحالة أصبحت مكتملة';
        } catch (LogicException $e) {
            $this->pdfError = $e->getMessage();
        } catch (\Throwable $e) {
            report($e);
            $this->pdfError = 'فشل توليد الـPDF. حدث خطأ غير متوقع، حاول مجددا.';
        }
    }

    public function submitReturn(): void
    {
        $this->assertCanMutate();

        $this->validate([
            'returnStation' => ['required', 'string', 'in:reception,theory,practical'],
            'returnNote' => ['required', 'string', 'max:500'],
        ]);

        $caseId = $this->caseId;

        if ($caseId === null) {
            $this->returnError = 'لا توجد حالة مختارة';

            return;
        }

        $case = WorkerCase::find($caseId);

        if ($case === null) {
            $this->returnError = 'الحالة غير موجودة';

            return;
        }

        try {
            app(ReturnCase::class)->handle(
                $case,
                Station::from($this->returnStation),
                $this->returnNote,
                Auth::id(),
            );
            $this->caseId = null;
            $this->resetReturnForm();
            $this->returnSuccess = 'تم إرجاع الملف بنجاح';
        } catch (LogicException $e) {
            $this->returnError = $e->getMessage();
        }
    }

    public function render()
    {
        $search = trim($this->search);

        $cases = WorkerCase::query()
            ->where('status', CaseStatus::review->value)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('full_name', 'like', '%'.$search.'%')
                        ->orWhere('ticket_number', 'like', '%'.$search.'%')
                        ->orWhere('passport_number', 'like', '%'.$search.'%');
                });
            })
            ->withCount('returns')
            ->orderByDesc('id')
            ->paginate(25, ['id', 'full_name', 'ticket_number', 'passport_number', 'updated_at']);

        $completedCases = WorkerCase::query()
            ->where('status', CaseStatus::completed->value)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('full_name', 'like', '%'.$search.'%')
                        ->orWhere('ticket_number', 'like', '%'.$search.'%')
                        ->orWhere('passport_number', 'like', '%'.$search.'%');
                });
            })
            ->orderByDesc('id')
            ->get();

        $case = null;
        $latestReturn = null;
        $caseId = $this->caseId;
        $availableDocumentTypes = [];
        $documents = collect();

        if ($caseId !== null) {
            $case = WorkerCase::query()
                ->with(['documents', 'evaluation', 'returns' => function ($query) {
                    $query->orderByDesc('id');
                }])
                ->find($caseId);

            if ($case === null || ! in_array($case->status, [CaseStatus::review, CaseStatus::completed], true)) {
                $case = null;
                $this->reset('caseId');
                $this->resetReturnForm();
                $caseId = null;
            }

            $latestReturn = $case?->returns->first();
            if ($case !== null) {
                $documents = $case->documents->filter(fn ($document) => match ($document->station) {
                    Station::theory => $case->has_theory,
                    Station::practical => $case->has_practical,
                    default => true,
                })->keyBy('type');
                $availableDocumentTypes = $documents
                    ->filter(fn ($document) => Storage::disk('local')->exists($document->path))
                    ->pluck('type')
                    ->all();
            }

            if ($this->pdfPath === null && $case !== null) {
                $this->detectExistingPdf($case);
            }
        }

        $templateData = app(EvaluationTemplateData::class);
        $sections = $case !== null && $case->has_practical
            ? $templateData->sections($case)
            : SaveEvaluation::SECTIONS;

        return view('livewire.review-station', [
            'cases' => $cases,
            'completedCases' => $completedCases,
            'case' => $case,
            'latestReturn' => $latestReturn,
            'documents' => $documents,
            'availableDocumentTypes' => $availableDocumentTypes,
            'sections' => $sections,
            'templateName' => $case !== null && $case->has_practical ? $templateData->name($case) : null,
            'scale' => SaveEvaluation::SCALE,
            'taskCards' => $case !== null && $case->has_practical ? $this->occupationTaskCards($case) : collect(),
        ]);
    }

    protected function occupationTaskCards(WorkerCase $case): Collection
    {
        return TaskCard::query()
            ->whereIn(
                'id',
                DB::table('task_card_professions')
                    ->select('task_card_id')
                    ->where('profession', $case->occupation),
            )
            ->orderBy('id')
            ->get()
            ->values();
    }

    protected function assertCanMutate(): void
    {
        abort_if(Auth::user()?->role === Role::auditor, 403, 'غير مصرح لك بالدخول لهذه المحطة');
    }

    protected function resetReturnForm(): void
    {
        $this->reset('returnStation');
        $this->reset('returnNote');
        $this->reset('returnError');
        $this->reset('returnSuccess');
    }

    protected function resetPdf(): void
    {
        $this->reset('pdfError');
        $this->reset('pdfPath');
        $this->reset('pdfPrintPath');
    }

    protected function detectExistingPdf(WorkerCase $case): void
    {
        $files = Storage::disk('local')->files('cases/'.$case->id.'/pdf');

        $latest = collect($files)
            ->map(fn (string $path) => basename($path))
            ->filter(fn (string $name) => str_ends_with($name, '.pdf'))
            ->sort()
            ->last();

        if ($latest !== null) {
            $this->pdfPath = route('pdf.download', $case);
            $this->pdfPrintPath = route('pdf.print', $case);
        }
    }
}
