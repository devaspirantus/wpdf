<?php

namespace App\Http\Controllers;

use App\Services\ExportWorkerCasesCsv;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WorkerCasesExportController extends Controller
{
    public function __invoke(Request $request, ExportWorkerCasesCsv $export): StreamedResponse
    {
        return $export->stream($request->query('search'), $request->query('status'));
    }
}
