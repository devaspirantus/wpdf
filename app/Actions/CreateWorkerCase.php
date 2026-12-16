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

    public function handle(
        string $fullName,
        int $branchId,
        string $occupation,
        string $passportNumber,
        string $ticketNumber,
    ): WorkerCase {
        $profession = $this->validate($branchId, $fullName, $occupation, $passportNumber, $ticketNumber);

        if (! $profession->requires_theory && ! $profession->requires_practical) {
            throw ValidationException::withMessages([
                'occupation' => self::PROFESSION_NO_STATION_MESSAGE,
            ]);
        }

        $ticketNumber = trim($ticketNumber);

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
                'status' => CaseStatus::reception,
            ]);
        } catch (UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages([
                'ticketNumber' => self::DUPLICATE_TICKET_MESSAGE,
            ]);
        }
    }

    private function validate(int $branchId, string $fullName, string $occupation, string $passportNumber, string $ticketNumber): Profession
    {
        $validator = Validator::make([
            'branchId' => $branchId,
            'fullName' => $fullName,
            'occupation' => $occupation,
            'passportNumber' => $passportNumber,
            'ticketNumber' => $ticketNumber,
        ], [
            'branchId' => ['required', 'integer', Rule::exists('branches', 'id')],
            'fullName' => 'required|string|max:255',
            'occupation' => ['required', 'string', Rule::exists('professions', 'name')],
            'passportNumber' => 'required|string|max:255',
            'ticketNumber' => 'required|string|max:255',
        ], [
            'required' => 'هذا الحقل مطلوب',
            'max' => 'هذا الحقل يتجاوز الحد المسموح',
            'in' => 'المهنة المحددة غير صحيحة',
            'exists' => 'المهنة المحددة غير صحيحة',
        ], [
            'branchId' => 'الفرع',
            'fullName' => 'اسم العامل',
            'occupation' => 'المهنة',
            'passportNumber' => 'رقم الجواز',
            'ticketNumber' => 'رقم التذكرة',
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
