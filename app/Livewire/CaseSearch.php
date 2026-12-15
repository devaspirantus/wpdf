<?php

namespace App\Livewire;

use App\Actions\FindCaseByTicket;
use App\Enums\CaseStatus;
use App\Enums\Station;
use App\Models\WorkerCase;
use Livewire\Component;

class CaseSearch extends Component
{
    public string $ticketNumber = '';

    public ?WorkerCase $case = null;

    public bool $searched = false;

    public ?string $statusArabic = null;

    public ?string $actionUrl = null;

    public ?string $actionLabel = null;

    public function search(FindCaseByTicket $findCaseByTicket): void
    {
        $this->reset(['case', 'searched', 'statusArabic', 'actionUrl', 'actionLabel']);

        $this->validate([
            'ticketNumber' => 'required|string|max:255',
        ], [
            'required' => 'رقم التذكرة مطلوب',
            'max' => 'رقم التذكرة يتجاوز الحد المسموح',
        ]);

        $this->case = $findCaseByTicket->handle($this->ticketNumber);
        $this->searched = true;

        if ($this->case !== null) {
            $this->statusArabic = $this->case->status->arabicName();
            $this->resolveAction();
        }
    }

    public function resetSearch(): void
    {
        $this->reset(['ticketNumber', 'case', 'searched', 'statusArabic', 'actionUrl', 'actionLabel']);
    }

    private function resolveAction(): void
    {
        $case = $this->case;

        if ($case === null) {
            return;
        }

        $station = match ($case->status) {
            CaseStatus::returned => $case->latestReturn?->returned_to_station,
            default => $this->statusToStation($case->status),
        };

        if ($station === null) {
            return;
        }

        $this->actionUrl = $this->stationRoute($station, $case);
        $this->actionLabel = 'فتح '.$station->arabicName();
    }

    private function statusToStation(CaseStatus $status): ?Station
    {
        return match ($status) {
            CaseStatus::reception => Station::reception,
            CaseStatus::theory => Station::theory,
            CaseStatus::practical => Station::practical,
            CaseStatus::review => Station::review,
            default => null,
        };
    }

    private function stationRoute(Station $station, WorkerCase $case): ?string
    {
        return match ($station) {
            Station::theory => route('theory', $case),
            Station::practical => route('practical', $case),
            Station::review => route('review'),
            Station::reception => route('dashboard'),
        };
    }

    public function render()
    {
        return view('livewire.case-search');
    }
}
