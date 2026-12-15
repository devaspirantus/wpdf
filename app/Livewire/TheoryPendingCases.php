<?php

namespace App\Livewire;

use App\Queries\PendingTheoryCases;
use Livewire\Component;
use Livewire\WithPagination;

class TheoryPendingCases extends Component
{
    use WithPagination;

    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        return view('livewire.theory-pending-cases', [
            'pendingCases' => PendingTheoryCases::paginate($this->search),
            'summary' => PendingTheoryCases::summary($this->search),
        ]);
    }
}
