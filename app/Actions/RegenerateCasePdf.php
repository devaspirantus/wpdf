<?php

namespace App\Actions;

use App\Enums\Role;
use App\Models\WorkerCase;
use Illuminate\Support\Facades\Storage;

class RegenerateCasePdf
{
    public function handle(int $id): void
    {
        if (auth()->user()?->role !== Role::admin) {
            abort(403, 'غير مصرح لك بإعادة توليد ملفات PDF');
        }

        $case = WorkerCase::query()->findOrFail($id);

        app(GenerateCasePdf::class)->handle($case);

        $this->keepOnlyLatestPdf($case->id);
    }

    private function keepOnlyLatestPdf(int $caseId): void
    {
        $path = "cases/{$caseId}/pdf";

        $disk = Storage::disk('local');

        if (! $disk->exists($path)) {
            return;
        }

        $files = collect($disk->files($path))
            ->filter(fn (string $file): bool => str_ends_with($file, '.pdf'))
            ->sortByDesc(fn (string $file): int => $disk->lastModified($file))
            ->slice(1)
            ->each(function (string $file) use ($disk): void {
                $disk->delete($file);
            });
    }
}
