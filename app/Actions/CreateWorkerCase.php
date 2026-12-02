<?php

namespace App\Actions;

use App\Enums\CaseStatus;
use App\Models\WorkerCase;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CreateWorkerCase
{
    private const DUPLICATE_TICKET_MESSAGE = 'رقم التذكرة مستخدم مسبقاَ';

    private const ONE_TEST_PER_DAY_MESSAGE = 'لا يمكن إجراء الاختبار أكثر من مرة في اليوم، يرجى العودة في اليوم التالي';

    private const STATION_REQUIRED_MESSAGE = 'يجب تحديد محطة واحدة على الأقل من المحطة النظرية أو العملية';

    public function handle(
        string $fullName,
        string $occupation,
        string $passportNumber,
        string $ticketNumber,
        bool $hasTheory = true,
        bool $hasPractical = true,
        ?int $evaluationTemplateId = null,
    ): WorkerCase {
        if (! $hasTheory && ! $hasPractical) {
            throw ValidationException::withMessages([
                'hasTheory' => self::STATION_REQUIRED_MESSAGE,
            ]);
        }

        $this->validate($fullName, $occupation, $passportNumber, $ticketNumber);
        $templateAssignment = app(AssignEvaluationTemplate::class)->handle(
            $occupation,
            $hasPractical,
            $evaluationTemplateId,
        );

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
                'occupation' => $occupation,
                'passport_number' => $passportNumber,
                'ticket_number' => $ticketNumber,
                'has_theory' => $hasTheory,
                'has_practical' => $hasPractical,
                ...$templateAssignment,
                'status' => CaseStatus::reception,
            ]);
        } catch (UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages([
                'ticketNumber' => self::DUPLICATE_TICKET_MESSAGE,
            ]);
        }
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
