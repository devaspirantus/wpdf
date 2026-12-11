<?php

namespace App\Livewire\Reception;

use App\Queries\PendingReceptionCases;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class ReturnedCases extends Component
{
    public string $search = '';

    public function render()
    {
        return view('livewire.reception.returned-cases', [
            'returnedCases' => PendingReceptionCases::collection($this->search),
        ]);
    }
}
