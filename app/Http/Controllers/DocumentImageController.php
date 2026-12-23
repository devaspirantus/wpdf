<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Services\CaseBranchAccess;
use Illuminate\Support\Facades\Storage;

class DocumentImageController extends Controller
{
    public function show(Document $document)
    {
        $case = $document->workerCase;

        if ($case === null || ! $case->exists() || ! CaseBranchAccess::can(auth()->user(), $case)) {
            abort(404, 'المستند غير موجود');
        }

        if (! Storage::disk('local')->exists($document->path)) {
            abort(404, 'المستند غير موجود');
        }

        $mimeType = Storage::disk('local')->mimeType($document->path) ?? 'image/jpeg';

        $extension = pathinfo($document->path, PATHINFO_EXTENSION) ?: 'bin';

        return Storage::disk('local')->response($document->path, 'document.'.$extension, [
            'Content-Type' => $mimeType,
        ]);
    }
}
