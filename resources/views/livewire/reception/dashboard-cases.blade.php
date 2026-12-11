<div class="space-y-6">
    <div class="dga-card">
        <div class="dga-card-header flex items-center gap-2">
            <span class="material-symbols-outlined text-primary">person_add</span>
            <h3 class="font-bold text-ink">إنشاء ملف عامل جديد</h3>
        </div>
        <div class="dga-card-body text-ink">
            <form wire:submit="create" class="space-y-6">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <x-input-label for="dashboard_case_full_name" value="اسم العامل" />
                        <x-text-input id="dashboard_case_full_name" wire:model="fullName" type="text" class="mt-1 block w-full" />
                        <x-input-error class="mt-2" :messages="$errors->get('fullName')" />
                    </div>

                    <div>
                        <x-input-label for="dashboard_case_occupation" value="المهنة" />
                        <select
                            id="dashboard_case_occupation"
                            wire:model.live="occupation"
                            class="mt-1 block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">— اختر المهنة —</option>
                            @foreach (\App\Livewire\Reception\DashboardCases::occupations() as $occupationOption)
                                <option value="{{ $occupationOption }}">{{ $occupationOption }}</option>
                            @endforeach
                        </select>
                        <x-input-error class="mt-2" :messages="$errors->get('occupation')" />
                    </div>

                    <div>
                        <x-input-label for="dashboard_case_passport_number" value="رقم الجواز" />
                        <x-text-input id="dashboard_case_passport_number" wire:model="passportNumber" type="text" class="mt-1 block w-full" />
                        <x-input-error class="mt-2" :messages="$errors->get('passportNumber')" />
                    </div>

                    <div>
                        <x-input-label for="dashboard_case_ticket_number" value="رقم التذكرة" />
                        <div class="mt-1 flex gap-2">
                            <x-text-input id="dashboard_case_ticket_number" wire:model="ticketNumber" type="text" class="block w-full" />
                            <button
                                type="button"
                                x-on:click="$dispatch('open-modal', 'barcode-scanner')"
                                class="inline-flex items-center gap-1 whitespace-nowrap rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                            >
                                <span class="material-symbols-outlined text-base">qr_code_scanner</span>
                                <span>مسح</span>
                            </button>
                        </div>
                        <x-input-error class="mt-2" :messages="$errors->get('ticketNumber')" />
                    </div>
                </div>

                <div>
                    <x-input-label value="محطات الاختبار" />
                    <p class="mt-1 text-xs text-muted">حدّد المحطات التي يمرّ بها العامل (محطة واحدة على الأقل)</p>
                    <div class="mt-2 flex flex-wrap gap-4">
                        <label class="flex items-center gap-2 cursor-pointer select-none">
                            <input
                                type="checkbox"
                                wire:model="hasTheory"
                                class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                            />
                            <span class="text-sm text-ink">المختبر النظري</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer select-none">
                            <input
                                type="checkbox"
                                wire:model="hasPractical"
                                class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                            />
                            <span class="text-sm text-ink">المختبر العملي</span>
                        </label>
                    </div>
                    <x-input-error class="mt-2" :messages="$errors->get('hasTheory')" />
                </div>

                <div class="flex items-center justify-end">
                    <x-primary-button>
                        {{ __('إنشاء') }}
                    </x-primary-button>
                </div>
            </form>
        </div>
    </div>

    <div class="dga-card">
        <div class="dga-card-body text-ink">
            <h3 class="font-semibold text-ink mb-4">حالات العمال</h3>

            <div class="mb-4">
                <label for="dashboard-cases-search" class="sr-only">بحث بالاسم أو رقم التذكرة أو رقم الجواز</label>
                <input
                    id="dashboard-cases-search"
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="ابحث بالاسم أو رقم التذكرة أو رقم الجواز..."
                    class="w-full rounded-lg border border-line px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20"
                />
            </div>

            @if ($cases->isEmpty())
                <p class="text-sm text-muted">لا توجد حالات عمال حاليًا.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="dga-table min-w-full text-sm">
                        <thead>
                            <tr>
                                <th class="py-2 pr-0 pl-3 font-medium">اسم العامل</th>
                                <th class="py-2 pl-3 font-medium">المهنة</th>
                                <th class="py-2 pl-3 font-medium">رقم الجواز</th>
                                <th class="py-2 pl-3 font-medium">رقم التذكرة</th>
                                <th class="py-2 pl-3 font-medium">الحالة</th>
                                <th class="py-2 pl-0 font-medium">تاريخ الإنشاء</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cases as $case)
                                <tr class="hover:bg-primary-pastel/15">
                                    <td class="py-3 pr-0 pl-3 font-medium text-ink">{{ $case->full_name }}</td>
                                    <td class="py-3 pl-3 whitespace-nowrap">{{ $case->occupation }}</td>
                                    <td class="py-3 pl-3 whitespace-nowrap">{{ $case->passport_number }}</td>
                                    <td class="py-3 pl-3 whitespace-nowrap">{{ $case->ticket_number }}</td>
                                    <td class="py-3 pl-3">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-primary-pastel text-navy">
                                            {{ $case->status->arabicName() }}
                                        </span>
                                    </td>
                                    <td class="py-3 pl-0 whitespace-nowrap text-muted">
                                        {{ $case->created_at?->format('d/m/Y') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <x-modal name="barcode-scanner" maxWidth="md">
        <div
            x-data="barcodeScanner"
            x-on:open-modal.window="$event.detail === 'barcode-scanner' && start()"
            x-on:close-modal.window="$event.detail === 'barcode-scanner' && stop()"
            class="space-y-4"
        >
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-semibold text-ink">مسح رمز التذكرة</h3>
                <button type="button" x-on:click="stop(); $dispatch('close-modal', 'barcode-scanner')" class="rounded-md p-1 text-gray-400 hover:bg-gray-100">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>

            <div class="relative overflow-hidden rounded-lg bg-black" x-cloak x-show="scanning">
                <video x-ref="video" playsinline muted class="mx-auto max-h-64 w-full object-contain"></video>
            </div>
            <canvas x-ref="canvas" class="hidden"></canvas>

            <p class="text-sm text-gray-600" x-show="!scanning && !error">جارٍ تجهيز الكاميرا…</p>
            <p class="text-sm font-medium text-red-600" x-show="error" x-text="error"></p>
            <p class="text-sm text-gray-500" x-show="scanning">وجّه الكاميرا نحو رمز التذكرة المربع</p>
        </div>
    </x-modal>
</div>
