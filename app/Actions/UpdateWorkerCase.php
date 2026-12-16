<?php

namespace App\Actions;

use App\Enums\CaseStatus;
use App\Models\Profession;
use App\Models\WorkerCase;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UpdateWorkerCase
{
    private const DUPLICATE_TICKET_MESSAGE = 'رقم التذكرة مستخدم مسبقاَ';

    private const OCCUPATION_LOCKED_MESSAGE = 'لا يمكن تغيير المهنة بعد بدء التقييم العملي أو انتهاء المحطة.';

    private const OCCUPATION_NOT_IN_BRANCH_MESSAGE = 'المهنة غير مرتبطة بالفرع المحدد';

    public function handle(
        WorkerCase $case,
        string $fullName,
        string $occupation,
        string $passportNumber,
        string $ticketNumber,
        ?int $branchId = null,
    ): WorkerCase {
        return DB::transaction(function () use ($case, $fullName, $occupation, $passportNumber, $ticketNumber, $branchId): WorkerCase {
            $case = WorkerCase::query()->lockForUpdate()->findOrFail($case->id);

            $branchChanged = $branchId !== null && $branchId !== $case->branch_id;
            $occupationChanged = $occupation !== $case->occupation;

            if (($branchChanged || $occupationChanged) && ! $this->canChangeOccupation($case)) {
                throw ValidationException::withMessages([
                    'occupation' => self::OCCUPATION_LOCKED_MESSAGE,
                ]);
            }

            $this->validate($branchId, $fullName, $occupation, $passportNumber, $ticketNumber);

            $targetBranchId = $branchId === null ? $case->branch_id : $branchId;
            if ($targetBranchId !== null && ! $this->occupationBelongsToBranch($occupation, $targetBranchId)) {
                throw ValidationException::withMessages([
                    'occupation' => self::OCCUPATION_NOT_IN_BRANCH_MESSAGE,
                ]);
            }

            $ticketNumber = trim($ticketNumber);

            if ($this->isDuplicateTicket($case, $ticketNumber)) {
                throw ValidationException::withMessages([
                    'ticketNumber' => self::DUPLICATE_TICKET_MESSAGE,
                ]);
            }

            $update = [
                'full_name' => $fullName,
                'branch_id' => $targetBranchId,
                'occupation' => $occupation,
                'passport_number' => $passportNumber,
                'ticket_number' => $ticketNumber,
            ];

            if ($branchChanged || $occupationChanged) {
                $profession = Profession::query()
                    ->where('name', $occupation)
                    ->whereHas('branches', fn ($query) => $query->where('branches.id', $targetBranchId))
                    ->first();
                $update['has_theory'] = $profession?->requires_theory ?? false;
                $update['has_practical'] = $profession?->requires_practical ?? false;
            }

            try {
                $case->forceFill($update)->save();
            } catch (UniqueConstraintViolationException $e) {
                throw ValidationException::withMessages([
                    'ticketNumber' => self::DUPLICATE_TICKET_MESSAGE,
                ]);
            }

            return $case;
        });
    }

    public function canChangeOccupation(WorkerCase $case): bool
    {
        return in_array($case->status, [CaseStatus::reception, CaseStatus::theory, CaseStatus::practical], true)
            && $case->evaluation_template_id === null
            && $case->evaluation_template_snapshot === null
            && ! $case->evaluation()->exists();
    }

    public function occupationBelongsToBranch(string $occupation, ?int $branchId): bool
    {
        return $branchId !== null
            && Profession::query()
                ->where('name', $occupation)
                ->whereHas('branches', fn ($query) => $query->where('branches.id', $branchId))
                ->exists();
    }

    private function isDuplicateTicket(WorkerCase $case, string $ticketNumber): bool
    {
        return WorkerCase::query()
            ->where('ticket_number', $ticketNumber)
            ->whereKeyNot($case->getKey())
            ->exists();
    }

    private function validate(?int $branchId, string $fullName, string $occupation, string $passportNumber, string $ticketNumber): void
    {
        $validator = Validator::make([
            'branchId' => $branchId,
            'fullName' => $fullName,
            'occupation' => $occupation,
            'passportNumber' => $passportNumber,
            'ticketNumber' => $ticketNumber,
        ], [
            'branchId' => ['nullable', 'integer', Rule::exists('branches', 'id')],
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
    }
}
