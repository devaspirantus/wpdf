
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-ink leading-tight">
            {{ __('محطة الاستقبال') }}
        </h2>
    </x-slot>

    <div class="py-2 sm:py-4" dir="rtl">
        <div class="mx-auto w-full max-w-none">
            @if ($case)
                <div class="space-y-4 mt-6">
                    <div class="grid gap-4 lg:grid-cols-3">
                        <livewire:camera-capture
                            :case-id="$case->id"
                            :station="\App\Enums\Station::reception"
                            type="worker_photo"
                            label="صورة العامل"
                        />
                        <livewire:camera-capture
                            :case-id="$case->id"
                            :station="\App\Enums\Station::reception"
                            type="passport"
                            label="صورة جواز السفر"
                        />
                        <livewire:camera-capture
                            :case-id="$case->id"
                            :station="\App\Enums\Station::reception"
                            type="ticket"
                            label="صورة التذكرة"
                        />
                    </div>

                    <div class="dga-card p-4">
                        <h3 class="font-semibold text-ink mb-3">محطات الاختبار</h3>
                        <div class="flex flex-wrap gap-4 text-sm">
                            @if ($case->has_theory)
                                <span class="inline-flex items-center gap-1 rounded bg-success/15 px-2 py-1 text-success">
                                    <span class="material-symbols-outlined text-base">check_circle</span>
                                    المختبر النظري
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 rounded bg-muted/15 px-2 py-1 text-muted line-through">
                                    <span class="material-symbols-outlined text-base">remove</span>
                                    المختبر النظري
                                </span>
                            @endif
                            @if ($case->has_practical)
                                <span class="inline-flex items-center gap-1 rounded bg-success/15 px-2 py-1 text-success">
                                    <span class="material-symbols-outlined text-base">check_circle</span>
                                    المختبر العملي
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 rounded bg-muted/15 px-2 py-1 text-muted line-through">
                                    <span class="material-symbols-outlined text-base">remove</span>
                                    المختبر العملي
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="dga-card p-4">
                        <h3 class="font-semibold text-ink mb-3">متطلبات استكمال المحطة</h3>
                        <ul class="space-y-2 text-sm">
                            @foreach ($requirements as $requirement)
                                <li class="flex items-center gap-2 {{ $requirement['met'] ? 'text-success' : 'text-muted' }}">
                                    <span>{{ $requirement['met'] ? '✓' : '○' }}</span>
                                    <span>{{ $requirement['label'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    @if ($advanceError)
                        <div class="rounded-md bg-danger/10 border border-danger/25 p-4 text-danger text-sm">
                            <p class="font-semibold">{{ $advanceError }}</p>
                            @if (count($missingRequirements) > 0)
                                <ul class="mt-2 list-disc pr-5">
                                    @foreach ($missingRequirements as $missing)
                                        <li>{{ $missing }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endif

                    @if ($advancedTo)
                        <div class="rounded-md bg-success/10 border border-success/25 p-4 text-success text-sm">
                            تم الانتقال إلى المحطة التالية بنجاح
                        </div>
                    @endif

                    @if ($isReturned)
                        <div class="rounded-md bg-warning/10 border border-warning/40 p-4 text-navy text-sm">
                            <p class="font-semibold">تم إرجاع هذا الملف من محطة المراجعة</p>
                            @if ($returnNote)
                                <p class="mt-2">ملاحظة الإرجاع: {{ $returnNote }}</p>
                            @endif
                            <div class="mt-3 flex items-center justify-end">
                                <x-primary-button wire:click="resubmit" :disabled="$hasMissing">
                                    {{ __('إرجاع إلى رفع البيانات') }}
                                </x-primary-button>
                            </div>
                        </div>
                    @elseif (! $advancedTo)
                        <div class="flex items-center justify-end">
                            <x-primary-button wire:click="advance" :disabled="$hasMissing">
                                {{ __('المحطة التالية') }}
                            </x-primary-button>
                        </div>
                    @endif

                    <x-station-summary
                        :currentStation="\App\Enums\Station::reception"
                        :case="$case"
                    />
                </div>
            @endif

            @unless ($case)
                <div class="mt-4 dga-card">
                    <div class="dga-card-header flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary">person_add</span>
                        <h3 class="font-bold text-ink">إنشاء ملف عامل جديد</h3>
                    </div>
                    <div class="dga-card-body text-ink">
                        <form wire:submit="create" class="space-y-6">
                            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <div>
                                <x-input-label for="full_name" value="اسم العامل" />
                                <x-text-input id="full_name" wire:model="fullName" type="text" class="mt-1 block w-full" />
                                <x-input-error class="mt-2" :messages="$errors->get('fullName')" />
                            </div>

                            <div>
                                <x-input-label for="occupation" value="المهنة" />
                                <select
                                    id="occupation"
                                    wire:model.live="occupation"
                                    class="mt-1 block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="">— اختر المهنة —</option>
                                    @foreach (config('wpdf.professions') as $profession)
                                        <option value="{{ $profession }}">{{ $profession }}</option>
                                    @endforeach
                                </select>
                                <x-input-error class="mt-2" :messages="$errors->get('occupation')" />
                            </div>

                            <div>
                                <x-input-label for="passport_number" value="رقم الجواز" />
                                <x-text-input id="passport_number" wire:model="passportNumber" type="text" class="mt-1 block w-full" />
                                <x-input-error class="mt-2" :messages="$errors->get('passportNumber')" />
                            </div>

                            <div>
                                <x-input-label for="ticket_number" value="رقم التذكرة" />
                                <div class="mt-1 flex gap-2">
                                    <x-text-input id="ticket_number" wire:model="ticketNumber" type="text" class="block w-full" />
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
            @endunless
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

                @if (false)
                @endif

                <p class="text-sm text-gray-600" x-show="!scanning && !error">جارٍ تجهيز الكاميرا…</p>
                <p class="text-sm font-medium text-red-600" x-show="error" x-text="error"></p>
                <p class="text-sm text-gray-500" x-show="scanning">وجّه الكاميرا نحو رمز التذكرة المربع</p>
            </div>
        </x-modal>
    </div>

