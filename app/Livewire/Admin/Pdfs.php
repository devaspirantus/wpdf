<?php

namespace App\Livewire\Admin;

use App\Actions\DeleteCasePdf;
use App\Actions\RegenerateCasePdf;
use App\Enums\CaseStatus;
use App\Models\WorkerCase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use LogicException;

#[Layout('layouts.app')]
class Pdfs extends Component
{
    use WithPagination;

    public ?string $search = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function delete(int $id, DeleteCasePdf $deleteCasePdf): void
    {
        $deleteCasePdf->handle($id);

        $this->dispatch('toast', message: 'تم حذف ملف الـPDF', type: 'success');
    }

    public function regenerate(int $id, RegenerateCasePdf $regenerateCasePdf): void
    {
        try {
            $regenerateCasePdf->handle($id);
        } catch (LogicException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');

            return;
        } catch (\Throwable $e) {
            report($e);
            $this->dispatch('toast', message: 'فشل توليد الـPDF. حدث خطأ غير متوقع، حاول مجددا.', type: 'error');

            return;
        }

        $this->dispatch('toast', message: 'تم إعادة توليد ملف الـPDF بنجاح', type: 'success');
    }

    public function render()
    {
        return view('livewire.admin.pdfs', [
            'cases' => $this->pdfCases(),
            'statusArabic' => fn (CaseStatus $status): string => $status->arabicName(),
        ]);
    }

    /**
     * Cases that still have at least one PDF file on disk,
     * in the same order as the admin cases screen.
     */
    private function pdfCases(): LengthAwarePaginator
    {
        $query = WorkerCase::query()
            ->where('status', CaseStatus::completed->value)
            ->when(filled($this->search), function ($query): void {
                $term = (string) $this->search;
                $query->where(function ($q) use ($term): void {
                    $q->where('ticket_number', 'like', "%{$term}%")
                        ->orWhere('full_name', 'like', "%{$term}%")
                        ->orWhere('passport_number', 'like', "%{$term}%")
                        ->orWhere('occupation', 'like', "%{$term}%");
                });
            })
            ->orderByDesc('id')
            ->get(['id']);

        $disk = Storage::disk('local');

        $idsWithPdf = $query
            ->filter(fn (WorkerCase $case): bool => $this->hasPdfFile($disk, $case->id))
            ->pluck('id')
            ->values();

        if ($idsWithPdf->isEmpty()) {
            return WorkerCase::query()->with('branch')->whereRaw('1 = 0')->paginate(15);
        }

        return WorkerCase::query()
            ->with('branch')
            ->whereIn('id', $idsWithPdf)
            ->orderByDesc('id')
            ->paginate(15);
    }

    private function hasPdfFile(object $disk, int $caseId): bool
    {
        $path = "cases/{$caseId}/pdf";

        if (! $disk->exists($path)) {
            return false;
        }

        return collect($disk->files($path))
            ->contains(fn (string $file): bool => str_ends_with($file, '.pdf'));
    }
}
