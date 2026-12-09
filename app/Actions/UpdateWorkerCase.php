<?php

namespace App\Actions;

use App\Enums\CaseStatus;
use App\Models\WorkerCase;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Validator;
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
        $canChangeOccupation = $case->status === CaseStatus::reception;
        $occupationToSave = $canChangeOccupation ? $occupation : $case->occupation;
        $this->validate($fullName, $occupationToSave, $passportNumber, $ticketNumber);

        $ticketNumber = trim($ticketNumber);

        if ($this->isDuplicateTicket($case, $ticketNumber)) {
            throw ValidationException::withMessages([
                'ticketNumber' => self::DUPLICATE_TICKET_MESSAGE,
            ]);
        }

        try {
            $case->forceFill([
                'full_name' => $fullName,
                'occupation' => $occupationToSave,
                'passport_number' => $passportNumber,
                'ticket_number' => $ticketNumber,
            ])->save();
        } catch (UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages([
                'ticketNumber' => self::DUPLICATE_TICKET_MESSAGE,
            ]);
        }

        return $case;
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
            'occupation' => ['required', 'string', 'in:'.implode(',', config('wpdf.professions'))],
            'passportNumber' => 'required|string|max:255',
            'ticketNumber' => 'required|string|max:255',
        ], [
            'required' => 'هذا الحقل مطلوب',
            'max' => 'هذا الحقل يتجاوز الحد المسموح',
            'in' => 'المهنة المحددة غير صحيحة',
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
