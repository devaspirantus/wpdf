<?php

namespace App\Actions;

use App\Models\WorkerCase;
use App\Services\CaseBranchAccess;

class FindCaseByTicket
{
    public function handle(string $ticketNumber): ?WorkerCase
    {
        return CaseBranchAccess::scope(WorkerCase::query())
            ->where('ticket_number', trim($ticketNumber))
            ->first();
    }
}
