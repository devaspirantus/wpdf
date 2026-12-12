<?php

namespace App\Actions;

use App\Enums\CaseStatus;
use App\Models\WorkerCase;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UpdateWorkerCase
{
    private const DUPLICATE_TICKET_MESSAGE = 'رقم التذكرة مستخدم مسبقاَ';

    public function handle(
        WorkerCase $case,
        string $fullName,
        string $occupation,
        string $passportNumber,
        string $ticketNumber,
    ): WorkerCase {
        return DB::transaction(function () use ($case, $fullName, $occupation, $passportNumber, $ticketNumber): WorkerCase {
            $case = WorkerCase::query()->lockForUpdate()->findOrFail($case->id);

            if ($occupation !== $case->occupation && ! $this->canChangeOccupation($case)) {
                throw ValidationException::withMessages([
                    'occupation' => 'لا يمكن تغيير المهنة بعد بدء التقييم العملي أو انتهاء المحطة.',
                ]);
            }

            $this->validate($fullName, $occupation, $passportNumber, $ticketNumber);
            $ticketNumber = trim($ticketNumber);

            if ($this->isDuplicateTicket($case, $ticketNumber)) {
                throw ValidationException::withMessages([
                    'ticketNumber' => self::DUPLICATE_TICKET_MESSAGE,
                ]);
            }

            try {
                $case->forceFill([
                    'full_name' => $fullName,
                    'occupation' => $occupation,
                    'passport_number' => $passportNumber,
                    'ticket_number' => $ticketNumber,
                ])->save();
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

    private function isDuplicateTicket(WorkerCase $case, string $ticketNumber): bool
    {
        return WorkerCase::query()
            ->where('ticket_number', $ticketNumber)
            ->whereKeyNot($case->getKey())
            ->exists();
    }

    private function validate(string $fullName, string $occupation, string $passportNumber, string $ticketNumber): void
    {
        $validator = Validator::make([
            'fullName' => $fullName,
            'occupation' => $occupation,
            'passportNumber' => $passportNumber,
            'ticketNumber' => $ticketNumber,
        ], [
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
