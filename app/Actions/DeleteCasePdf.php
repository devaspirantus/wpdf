<?php

namespace App\Actions;

use App\Enums\Role;
use App\Models\WorkerCase;
use Illuminate\Support\Facades\Storage;

class DeleteCasePdf
{
    public function handle(int $id): void
    {
        if (auth()->user()?->role !== Role::admin) {
            abort(403, 'غير مصرح لك بحذف ملفات PDF');
        }

        $case = WorkerCase::query()->findOrFail($id);

        $path = "cases/{$case->id}/pdf";

        if (! Storage::disk('local')->exists($path)) {
            return;
        }

        $files = collect(Storage::disk('local')->files($path))
            ->filter(fn (string $file): bool => str_ends_with($file, '.pdf'))
            ->values();

        foreach ($files as $file) {
            Storage::disk('local')->delete($file);
        }

        Storage::disk('local')->deleteDirectory($path);
    }
}
