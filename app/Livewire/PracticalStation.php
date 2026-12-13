<?php

namespace App\Livewire;

use App\Actions\AssignEvaluationTemplate;
use App\Actions\SaveEvaluation;
use App\Actions\SignEvaluation;
use App\Enums\CaseStatus;
use App\Enums\Difficulty;
use App\Enums\Role;
use App\Enums\Station;
use App\Exceptions\IncompleteStationException;
use App\Models\EvaluationTemplate;
use App\Models\TaskCard;
use App\Models\WorkerCase;
use App\Services\CaseStateMachine;
use App\Services\CaseStationAccess;
use App\Services\EvaluationTemplateData;
use App\Services\StationCompletion;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;
use Livewire\Component;
use LogicException;

class PracticalStation extends Component
{
    public WorkerCase $case;

    public ?int $evaluationTemplateId = null;

    public bool $advancedTo = false;

    public ?string $advanceError = null;

    /** @var list<string> */
    public array $missingRequirements = [];

    /**
     * @var list<array{label: string, met: bool}>
     */
    public array $requirements = [];

    public bool $hasMissing = true;

    public string $task = '';

    public ?int $taskCardId = null;

    public string $difficulty = Difficulty::easy->value;

    /** @var array<int, int> */
    public array $scores = [];

    public bool $evaluationSaved = false;

    public string $evaluatorSignature = '';

    public string $workerSignature = '';

    public bool $isSigned = false;

    public ?string $signedAt = null;

    public bool $isReturned = false;

    public ?string $returnNote = null;

    public function mount(): void
    {
        $this->case = $this->case->fresh();

        if (! $this->case->has_practical) {
            abort(403, 'غير مصرح لك بالدخول لهذه المحطة');
        }

        $isAdmin = Auth::user()?->role === Role::admin;

        if (! $isAdmin && ! CaseStationAccess::isAtStation($this->case, Station::practical)) {
            abort(403, 'غير مصرح لك بالدخول لهذه المحطة');
        }

        $this->evaluationTemplateId = $this->case->evaluation_template_id;

        $this->scores = $this->defaultScores(app(EvaluationTemplateData::class)->sections($this->case));

        $evaluation = $this->case->evaluation;

        if ($evaluation) {
            $this->task = $evaluation->task;
            $this->taskCardId = $evaluation->task_card_id;
            $this->difficulty = $evaluation->difficulty->value;
            $this->scores = array_replace($this->scores, (array) $evaluation->scores);
            $this->syncSignedState();
        }
    }

    public function advance(CaseStateMachine $stateMachine): void
    {
        $this->reset(['advanceError', 'missingRequirements', 'advancedTo']);

        try {
            $this->case = $stateMachine->advance($this->case);
        } catch (IncompleteStationException $e) {
            $this->advanceError = $e->getMessage();
            $this->missingRequirements = $e->missing;

            $this->refreshRequirements();

            return;
        } catch (LogicException $e) {
            $this->advanceError = $e->getMessage();
            $this->missingRequirements = [];

            return;
        }

        $this->advancedTo = true;
    }

    public function resubmit(CaseStateMachine $stateMachine): void
    {
        $this->reset(['advanceError', 'missingRequirements', 'advancedTo']);

        $missing = app(StationCompletion::class)->missing($this->case->fresh(), Station::practical);
        if ($missing !== []) {
            $this->advanceError = 'لا يمكن الإرجاع للمراجعة قبل اكتمال مستندات المختبر العملي';
            $this->missingRequirements = $missing;

            return;
        }

        $this->case = $stateMachine->resubmitToReview($this->case);
        $this->isReturned = false;
        $this->returnNote = null;
        $this->advancedTo = true;
    }

    public function selectTemplate(AssignEvaluationTemplate $action): void
    {
        if ($this->evaluationTemplateId === null) {
            return;
        }

        $this->case = DB::transaction(function () use ($action): WorkerCase {
            $case = WorkerCase::query()->lockForUpdate()->findOrFail($this->case->id);
            $result = $action->handle($case->occupation, true, $this->evaluationTemplateId);
            $case->forceFill([
                'evaluation_template_id' => $result['evaluation_template_id'],
                'evaluation_template_snapshot' => $result['evaluation_template_snapshot'],
            ])->save();

            return $case;
        });

        $this->scores = $this->defaultScores(app(EvaluationTemplateData::class)->sections($this->case));
        $this->refreshRequirements();
    }

    public function selectTaskCard(): void
    {
        if ($this->isSigned) {
            return;
        }

        $card = $this->availableTaskCards()->firstWhere('id', $this->taskCardId);

        if ($card === null) {
            return;
        }

        $this->task = $card->scenario;
        $this->difficulty = $card->difficulty->value;
    }

    public function saveEvaluation(SaveEvaluation $action): void
    {
        $action->handle(
            $this->case,
            $this->task,
            Difficulty::from($this->difficulty),
            (array) $this->scores,
            $this->taskCardId,
        );

        $this->evaluationSaved = true;
        $this->refreshRequirements();
    }

    public function signEvaluation(SignEvaluation $action): void
    {
        $action->handle($this->case, $this->evaluatorSignature, $this->workerSignature);

        $this->syncSignedState();
        $this->refreshRequirements();
    }

    #[On('case-document-stored')]
    public function documentStored(int $caseId): void
    {
        if ((int) $this->case->id !== $caseId) {
            return;
        }

        $this->refreshRequirements();
    }

    public function availableTemplates(): Collection
    {
        return EvaluationTemplate::query()
            ->whereIn(
                'id',
                DB::table('evaluation_template_professions')
                    ->select('evaluation_template_id')
                    ->where('profession', $this->case->occupation),
            )
            ->orderBy('name')
            ->get()
            ->values();
    }

    public function availableTaskCards(): Collection
    {
        return TaskCard::query()
            ->whereIn(
                'id',
                DB::table('task_card_professions')
                    ->select('task_card_id')
                    ->where('profession', $this->case->occupation),
            )
            ->orderBy('id')
            ->get()
            ->values();
    }

    public function render()
    {
        $this->refreshRequirements();

        return view('livewire.practical-station', [
            'sections' => app(EvaluationTemplateData::class)->sections($this->case),
            'scale' => SaveEvaluation::SCALE,
            'templateName' => app(EvaluationTemplateData::class)->name($this->case),
            'availableTemplates' => $this->availableTemplates(),
            'availableTaskCards' => $this->availableTaskCards(),
        ]);
    }

    private function refreshRequirements(): void
    {
        $this->case = $this->case->fresh();
        $this->syncSignedState();
        $this->syncReturnedState();
        $stationCompletion = app(StationCompletion::class);
        $this->requirements = $stationCompletion->requirements($this->case, Station::practical);
        $this->hasMissing = $stationCompletion->missing($this->case, Station::practical) !== [];
    }

    private function syncSignedState(): void
    {
        $evaluation = $this->case->evaluation;

        if ($evaluation && $evaluation->signed_at !== null) {
            $this->isSigned = true;
            $this->signedAt = $evaluation->signed_at->format('Y-m-d H:i');
            $this->evaluatorSignature = (string) $evaluation->evaluator_signature;
            $this->workerSignature = (string) $evaluation->worker_signature;
        } else {
            $this->isSigned = false;
            $this->signedAt = null;
        }
    }

    private function syncReturnedState(): void
    {
        $lastReturn = $this->case->returns()->latest('created_at')->first();

        $this->isReturned = $lastReturn !== null
            && $this->case->status === CaseStatus::returned
            && $lastReturn->returned_to_station === Station::practical;

        $this->returnNote = $this->isReturned ? $lastReturn->note : null;
    }

    /**
     * @return array<int, int>
     */
    private function defaultScores(array $sections): array
    {
        $scores = [];
        foreach ($sections as $criteria) {
            foreach (array_keys($criteria) as $key) {
                $scores[$key] = 0;
            }
        }

        return $scores;
    }
}
