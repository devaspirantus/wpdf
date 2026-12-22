<?php

namespace App\Actions;

use App\Enums\CaseStatus;
use App\Models\Profession;
use App\Models\WorkerCase;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CreateWorkerCase
{
    private const DUPLICATE_TICKET_MESSAGE = 'رقم التذكرة مستخدم مسبقاَ';

    private const ONE_TEST_PER_DAY_MESSAGE = 'لا يمكن إجراء الاختبار أكثر من مرة في اليوم، يرجى العودة في اليوم التالي';

    private const BRANCH_REQUIRED_MESSAGE = 'الفرع المحدد غير صحيح';

    private const OCCUPATION_NOT_IN_BRANCH_MESSAGE = 'المهنة غير مرتبطة بالفرع المحدد';

    private const PROFESSION_NO_STATION_MESSAGE = 'المهنة المحددة غير مرتبطة بأي محطة اختبار';

    private const TICKET_NUMBER_PATTERN = '/^[A-Za-z0-9\-]+$/';

    private const TICKET_NUMBER_PATTERN_MESSAGE = 'رقم التذكرة يجب أن يحتوي أحرفًا وأرقامًا فقط';

    public function handle(
        string $fullName,
        int $branchId,
        string $occupation,
        string $passportNumber,
        string $ticketNumber,
        ?float $countryIdNumber = null,
        ?float $previousResidencyNumber = null,
        ?bool $hasParticipation = null,
        ?int $labTypeId = null,
        ?int $projectId = null,
    ): WorkerCase {
        $ticketNumber = trim($ticketNumber);

        $profession = $this->validate(
            $branchId,
            $fullName,
            $occupation,
            $passportNumber,
            $ticketNumber,
            $countryIdNumber,
            $previousResidencyNumber,
            $hasParticipation,
            $labTypeId,
            $projectId,
        );

        if (! $profession->requires_theory && ! $profession->requires_practical) {
            throw ValidationException::withMessages([
                'occupation' => self::PROFESSION_NO_STATION_MESSAGE,
            ]);
        }

        if (WorkerCase::query()->where('ticket_number', $ticketNumber)->exists()) {
            throw ValidationException::withMessages([
                'ticketNumber' => self::DUPLICATE_TICKET_MESSAGE,
            ]);
        }

        $alreadyTestedToday = WorkerCase::query()
            ->where('passport_number', $passportNumber)
            ->whereDate('created_at', now()->startOfDay())
            ->exists();

        if ($alreadyTestedToday) {
            throw ValidationException::withMessages([
                'passportNumber' => self::ONE_TEST_PER_DAY_MESSAGE,
            ]);
        }

        try {
            return WorkerCase::query()->create([
                'full_name' => $fullName,
                'branch_id' => $branchId,
                'occupation' => $occupation,
                'passport_number' => $passportNumber,
                'ticket_number' => $ticketNumber,
                'has_theory' => $profession->requires_theory,
                'has_practical' => $profession->requires_practical,
                'evaluation_template_id' => null,
                'evaluation_template_snapshot' => null,
                'country_id_number' => $countryIdNumber,
                'previous_residency_number' => $previousResidencyNumber,
                'has_participation' => $hasParticipation,
                'lab_type_id' => $labTypeId,
                'project_id' => $projectId,
                'status' => CaseStatus::reception,
            ]);
        } catch (UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages([
                'ticketNumber' => self::DUPLICATE_TICKET_MESSAGE,
            ]);
        }
    }

    private function validate(
        int $branchId,
        string $fullName,
        string $occupation,
        string $passportNumber,
        string $ticketNumber,
        ?float $countryIdNumber,
        ?float $previousResidencyNumber,
        ?bool $hasParticipation,
        ?int $labTypeId,
        ?int $projectId,
    ): Profession {
        $validator = Validator::make([
            'branchId' => $branchId,
            'fullName' => $fullName,
            'occupation' => $occupation,
            'passportNumber' => $passportNumber,
            'ticketNumber' => $ticketNumber,
            'countryIdNumber' => $countryIdNumber,
            'previousResidencyNumber' => $previousResidencyNumber,
            'hasParticipation' => $hasParticipation,
            'labTypeId' => $labTypeId,
            'projectId' => $projectId,
        ], [
            'branchId' => ['required', 'integer', Rule::exists('branches', 'id')],
            'fullName' => 'required|string|max:255',
            'occupation' => ['required', 'string', Rule::exists('professions', 'name')],
            'passportNumber' => 'required|string|max:255',
            'ticketNumber' => ['required', 'string', 'max:255', 'regex:'.self::TICKET_NUMBER_PATTERN],
            'countryIdNumber' => ['nullable', 'numeric'],
            'previousResidencyNumber' => ['nullable', 'numeric'],
            'hasParticipation' => ['nullable', 'boolean'],
            'labTypeId' => ['nullable', 'integer', Rule::exists('lab_types', 'id')],
            'projectId' => ['nullable', 'integer', Rule::exists('projects', 'id')],
        ], [
            'required' => 'هذا الحقل مطلوب',
            'max' => 'هذا الحقل يتجاوز الحد المسموح',
            'ticketNumber.regex' => self::TICKET_NUMBER_PATTERN_MESSAGE,
            'numeric' => 'هذا الحقل يجب أن يكون رقما',
            'boolean' => 'هذا الحقل غير صحيح',
            'in' => 'المهنة المحددة غير صحيحة',
            'exists' => 'المهنة المحددة غير صحيحة',
            'labTypeId.exists' => 'نوع المختبر المحدد غير صحيح',
            'projectId.exists' => 'المشروع المحدد غير صحيح',
        ], [
            'branchId' => 'الفرع',
            'fullName' => 'اسم العامل',
            'occupation' => 'المهنة',
            'passportNumber' => 'رقم الجواز',
            'ticketNumber' => 'رقم التذكرة',
            'countryIdNumber' => 'رقم الهوية في بلد الإقامة',
            'previousResidencyNumber' => 'رقم الإقامة السابقة',
            'hasParticipation' => 'سبق المشاركة',
            'labTypeId' => 'نوع المختبر',
            'projectId' => 'اسم المشروع',
        ]);

        if ($validator->fails()) {
            throw ValidationException::withMessages($validator->errors()->messages());
        }

        $profession = Profession::query()
            ->where('name', $occupation)
            ->whereHas('branches', fn ($query) => $query->where('branches.id', $branchId))
            ->first();
        if ($profession === null) {
            throw ValidationException::withMessages([
                'occupation' => self::OCCUPATION_NOT_IN_BRANCH_MESSAGE,
            ]);
        }

        return $profession;
    }
}
