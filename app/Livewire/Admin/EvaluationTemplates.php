<?php

namespace App\Livewire\Admin;

use App\Actions\CreateEvaluationTemplate;
use App\Models\EvaluationTemplate as EvaluationTemplateModel;
use App\Models\Profession;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class EvaluationTemplates extends Component
{
    public string $name = '';

    /** @var list<string> */
    public array $professions = [];

    /**
     * @var list<array{title: string, criteria: list<string>}>
     */
    public array $sections = [
        ['title' => '', 'criteria' => ['']],
    ];

    public function addSection(): void
    {
        $this->sections[] = ['title' => '', 'criteria' => ['']];
    }

    public function removeSection(int $index): void
    {
        if (count($this->sections) > 1 && isset($this->sections[$index])) {
            unset($this->sections[$index]);
            $this->sections = array_values($this->sections);
        }
    }

    public function addCriterion(int $sectionIndex): void
    {
        if (isset($this->sections[$sectionIndex])) {
            $this->sections[$sectionIndex]['criteria'][] = '';
        }
    }

    public function removeCriterion(int $sectionIndex, int $criterionIndex): void
    {
        if (
            isset($this->sections[$sectionIndex]['criteria'][$criterionIndex])
            && count($this->sections[$sectionIndex]['criteria']) > 1
        ) {
            unset($this->sections[$sectionIndex]['criteria'][$criterionIndex]);
            $this->sections[$sectionIndex]['criteria'] = array_values($this->sections[$sectionIndex]['criteria']);
        }
    }

    public function create(CreateEvaluationTemplate $createEvaluationTemplate): void
    {
        $createEvaluationTemplate->handle($this->name, $this->professions, $this->sections);

        $this->dispatch('toast', message: 'تم إنشاء نموذج الاختبار وربطه بالمهن المحددة', type: 'success');
        $this->reset('name', 'professions');
        $this->sections = [['title' => '', 'criteria' => ['']]];
        $this->resetValidation();
    }

    public function render()
    {
        $templates = EvaluationTemplateModel::query()->latest('id')->get();
        $professionNames = DB::table('evaluation_template_professions')
            ->whereIn('evaluation_template_id', $templates->modelKeys())
            ->get()
            ->groupBy('evaluation_template_id')
            ->map(fn ($professions) => $professions->pluck('profession')->all());

        return view('livewire.admin.evaluation-templates', [
            'templates' => $templates,
            'professionNames' => $professionNames,
            'availableProfessions' => Profession::query()->orderBy('id')->pluck('name')->all(),
        ]);
    }
}
