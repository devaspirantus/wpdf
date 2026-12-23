<?php

namespace App\Livewire;

use App\Models\CaseReturn;
use Livewire\Component;
use Livewire\WithPagination;

class AuditorReturns extends Component
{
    use WithPagination;

    private const RETURNS_PER_PAGE = 25;

    public function render()
    {
        $returns = CaseReturn::query()
            ->with(['workerCase', 'assignedTo', 'returnedBy'])
            ->orderByDesc('created_at')
            ->paginate(self::RETURNS_PER_PAGE);

        return view('livewire.auditor-returns', [
            'returns' => $returns,
            'totalReturns' => CaseReturn::count(),
        ]);
    }
}
