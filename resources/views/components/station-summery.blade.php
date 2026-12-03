@props(['case', 'requirements', 'hasMissing', 'nextAction', 'missingMessage' => 'يرجى إكمال جميع المتطلبات المطلوبة
أولاً', 'advanceError' => null, 'advancedTo' => false])

<div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200 mb-6">
    {{-- 1. Case Summary Header --}}
    <div class="border-b border-gray-200 pb-4 mb-4">
        <h3 class="text-lg font-bold text-gray-800 mb-3 flex items-center gap-2">
            <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
            </svg>
            بيانات ملف العامل
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
            <div>
                <span class="block text-gray-500 text-xs mb-1">اسم العامل</span>
                <span class="font-semibold text-gray-800">{{ $case->worker_name ?? 'غير محدد' }}</span>
            </div>
            <div>
                <span class="block text-gray-500 text-xs mb-1">رقم الجواز</span>
                <span class="font-semibold text-gray-800">{{ $case->passport_number ?? 'غير محدد' }}</span>
            </div>
            <div>
                <span class="block text-gray-500 text-xs mb-1">رقم التذكرة</span>
                <span class="font-semibold text-gray-800">{{ $case->ticket_number ?? 'غير محدد' }}</span>
            </div>
            <div>
                <span class="block text-gray-500 text-xs mb-1">الحالة الحالية</span>
                <span
                    class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800">
                    {{ $case->status->arabicName() ?? $case->status }}
                </span>
            </div>
        </div>
    </div>

    {{-- 2. Requirements Checklist --}}
    <div class="mb-6">
        <h4 class="text-md font-semibold text-gray-700 mb-3 flex items-center gap-2">
            <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2">
                </path>
            </svg>
            متطلبات المحطة الحالية:
        </h4>
        <ul class="space-y-3 bg-gray-50 p-4 rounded-lg border border-gray-100">
            @foreach($requirements as $req)
            <li class="flex items-center gap-3">
                @if($req['met'])
                <svg class="w-6 h-6 text-green-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
                <span class="text-gray-700">{{ $req['label'] }}</span>
                @else
                <svg class="w-6 h-6 text-red-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12">
                    </path>
                </svg>
                <span class="text-red-600 font-medium">{{ $req['label'] }} (مطلوب)</span>
                @endif
            </li>
            @endforeach
        </ul>
    </div>

    {{-- 3. Error Message (if advance failed) --}}
    @if($advanceError)
    <div class="mb-4 bg-red-50 border border-red-200 text-red-800 p-3 rounded-lg text-sm">
        <strong>تعذّر الانتقال:</strong> {{ $advanceError }}
    </div>
    @endif

    {{-- 4. Gated Next Button --}}
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 pt-2">
        @if(!$hasMissing)
        <button wire:click="{{ $nextAction }}"
            class="w-full sm:w-auto bg-green-600 hover:bg-green-700 text-white font-bold py-2.5 px-6 rounded-lg transition duration-200 flex items-center justify-center gap-2 shadow-sm">
            <span>الانتقال للمحطة التالية</span>
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6">
                </path>
            </svg>
        </button>
        @else
        <button disabled
            class="w-full sm:w-auto bg-gray-200 text-gray-400 font-bold py-2.5 px-6 rounded-lg cursor-not-allowed flex items-center justify-center gap-2 border border-gray-300"
            title="{{ $missingMessage }}">
            <span>الانتقال للمحطة التالية</span>
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z">
                </path>
            </svg>
        </button>
        <span class="text-red-600 text-sm font-medium flex items-center gap-1">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            {{ $missingMessage }}
        </span>
        @endif
    </div>

    {{-- 5. Success Message (after successful advance) --}}
    @if($advancedTo)
    <div class="mt-4 bg-green-50 border border-green-200 text-green-800 p-3 rounded-lg text-sm flex items-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
        </svg>
        تم الانتقال للمحطة التالية بنجاح
    </div>
    @endif
</div>