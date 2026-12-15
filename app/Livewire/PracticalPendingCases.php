<?php

namespace App\Livewire;

use App\Queries\PendingPracticalCases;
use Livewire\Component;
use Livewire\WithPagination;

class PracticalPendingCases extends Component
{
    use WithPagination;

    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        return view('livewire.practical-pending-cases', [
            'pendingCases' => PendingPracticalCases::paginate($this->search),
            'summary' => PendingPracticalCases::summary($this->search),
        ]);
    }
}
