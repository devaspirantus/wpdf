<div class="space-y-6">
    @if ($case)
        <div class="space-y-4">
            <div class="flex items-center justify-end">
                <button
                    type="button"
                    wire:click="backToList"
                    class="inline-flex items-center gap-1 whitespace-nowrap rounded-md border border-line bg-white px-3 py-2 text-sm font-medium text-navy hover:bg-primary-pastel/30"
                >
                    <span class="material-symbols-outlined text-base">arrow_back</span>
                    <span>رجوع إلى القائمة</span>
                </button>
            </div>

            @if (auth()->user()?->role !== \App\Enums\Role::auditor)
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
            @else
                @php
                    $receptionLabels = [
                        'worker_photo' => 'صورة العامل',
                        'passport' => 'صورة جواز السفر',
                        'ticket' => 'صورة التذكرة',
                    ];
                @endphp
                <div class="grid gap-4 lg:grid-cols-3">
                    @foreach ($receptionLabels as $type => $receptionLabel)
                        <div class="dga-card">
                            <div class="dga-card-body">
                                <h3 class="font-semibold text-ink mb-3">{{ $receptionLabel }}</h3>
                                @if ($receptionDocuments[$type] ?? null)
                                    <img
                                        src="{{ route('documents.show', $receptionDocuments[$type]) }}"
                                        alt="{{ $receptionLabel }}"
                                        class="w-full h-48 object-cover border border-line rounded-md bg-white"
                                    >
                                @else
                                    <div class="w-full h-48 flex items-center justify-center border border-dashed border-line rounded-md text-sm text-muted">
                                        غير مكتمل
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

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
                        @if (in_array($requirement['label'], $photoRetakingLabels, true))
                            <li class="flex items-center gap-2 text-warning">
                                <span>⏳</span>
                                <span>{{ $requirement['label'] }} — قم بالتقاط صورة جديدة</span>
                            </li>
                        @else
                            <li class="flex items-center gap-2 {{ $requirement['met'] ? 'text-success' : 'text-muted' }}">
                                <span>{{ $requirement['met'] ? '✓' : '○' }}</span>
                                <span>{{ $requirement['label'] }}</span>
                            </li>
                        @endif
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
                    @if (auth()->user()?->role !== \App\Enums\Role::auditor)
                         <div class="mt-3 flex items-center justify-end">
                             <x-primary-button wire:click="resubmit" :disabled="$hasMissing || ! empty($retakingPhotoTypes)">
                                 {{ __('إرجاع إلى رفع البيانات') }}
                            </x-primary-button>
                        </div>
                    @endif
                </div>
            @elseif (! $advancedTo && auth()->user()?->role !== \App\Enums\Role::auditor)
                <div class="flex items-center justify-end">
                    <x-primary-button wire:click="advance" :disabled="$hasMissing || ! empty($retakingPhotoTypes)">
                        {{ __('المحطة التالية') }}
                    </x-primary-button>
                </div>
            @endif

            <x-station-summary
                :currentStation="\App\Enums\Station::reception"
                :case="$case"
                :retakingLabels="$photoRetakingLabels"
            />
        </div>
    @else
        @if (auth()->user()?->role !== \App\Enums\Role::auditor)
        <div class="dga-card">
            <div class="dga-card-header flex items-center gap-2">
                <span class="material-symbols-outlined text-primary">
                    {{ $editingId === null ? 'person_add' : 'edit' }}
                </span>
                <h3 class="font-bold text-ink">
                    {{ $editingId === null ? 'إنشاء ملف عامل جديد' : 'تعديل حالة العامل' }}
                </h3>
            </div>
            <div class="dga-card-body text-ink">
                <form wire:submit="{{ $editingId === null ? 'create' : 'update' }}" class="space-y-6">
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <x-input-label for="dashboard_case_full_name" value="اسم العامل" />
                            <x-text-input id="dashboard_case_full_name" wire:model="fullName" type="text" class="mt-1 block w-full" />
                            <x-input-error class="mt-2" :messages="$errors->get('fullName')" />
                        </div>

                        <div>
                            <x-input-label for="dashboard_case_branch" value="الفرع" />
                            @if (auth()->user()?->branch_id !== null)
                                <input
                                    id="dashboard_case_branch"
                                    type="text"
                                    value="{{ auth()->user()?->branch?->name ?? '' }}"
                                    disabled
                                    class="mt-1 block w-full cursor-not-allowed rounded-md border-gray-300 bg-gray-50"
                                />
                                <p class="mt-1 text-xs text-muted">الفرع محدد تلقائيا حسب حسابك ولا يمكن تغييره</p>
                            @else
                                <select
                                    id="dashboard_case_branch"
                                    wire:model.live="branchId"
                                    class="mt-1 block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                    @disabled($editingId !== null && ! $canChangeOccupation)
                                >
                                    <option value="">— اختر الفرع —</option>
                                    @foreach ($branches as $branch)
                                        <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                                    @endforeach
                                </select>
                                @if ($editingId !== null && ! $canChangeOccupation)
                                    <p class="mt-1 text-xs text-muted">لا يمكن تغيير الفرع بعد بدء التقييم العملي أو انتهاء المحطة.</p>
                                @endif
                            @endif
                            <x-input-error class="mt-2" :messages="$errors->get('branchId')" />
                        </div>

                        <div>
                            <x-input-label for="dashboard_case_occupation" value="المهنة" />
                            <select
                                id="dashboard_case_occupation"
                                wire:model.live="occupation"
                                class="mt-1 block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                @disabled($editingId !== null && ! $canChangeOccupation)
                            >
                                <option value="">— اختر المهنة —</option>
                                @foreach ($occupations as $occupationOption)
                                    <option value="{{ $occupationOption }}">{{ $occupationOption }}</option>
                                @endforeach
                            </select>
                            @if ($editingId !== null && ! $canChangeOccupation)
                                <p class="mt-1 text-xs text-muted">لا يمكن تغيير المهنة بعد بدء التقييم العملي أو انتهاء المحطة.</p>
                            @endif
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
                                @if (auth()->user()?->role !== \App\Enums\Role::auditor)
                                    <button
                                        type="button"
                                        x-on:click="$dispatch('open-modal', 'barcode-scanner')"
                                        class="inline-flex items-center gap-1 whitespace-nowrap rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                                    >
                                        <span class="material-symbols-outlined text-base">qr_code_scanner</span>
                                        <span>مسح</span>
                                    </button>
                                @endif
                            </div>
                            <x-input-error class="mt-2" :messages="$errors->get('ticketNumber')" />
                        </div>

                        <div>
                            <x-input-label for="dashboard_case_country_id_number" value="رقم الهوية في بلد الإقامة" />
                            <x-text-input id="dashboard_case_country_id_number" wire:model="countryIdNumber" type="text" inputmode="numeric" class="mt-1 block w-full" />
                            <x-input-error class="mt-2" :messages="$errors->get('countryIdNumber')" />
                        </div>

                        <div>
                            <x-input-label for="dashboard_case_has_participation" value="سبق المشاركة" />
                            <select
                                id="dashboard_case_has_participation"
                                wire:model="hasParticipation"
                                class="mt-1 block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">— اختر —</option>
                                <option value="1">نعم</option>
                                <option value="0">لا</option>
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('hasParticipation')" />
                        </div>

                        <div>
                            <x-input-label for="dashboard_case_lab_type" value="نوع المختبر" />
                            <select
                                id="dashboard_case_lab_type"
                                wire:model="labTypeId"
                                class="mt-1 block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">— اختر —</option>
                                @foreach ($labTypes as $labType)
                                <option value="{{ $labType->id }}">{{ $labType->name }}</option>
                                @endforeach
                            </select>
                             <x-input-error class="mt-2" :messages="$errors->get('labTypeId')" />
                        </div>

                        @if ($labTypeId !== null && $labTypeId !== '')
                        <div>
                            <x-input-label for="dashboard_case_previous_residency_number" value="رقم الإقامة السابقة" />
                            <x-text-input id="dashboard_case_previous_residency_number" wire:model="previousResidencyNumber" type="text" inputmode="numeric" class="mt-1 block w-full" />
                            <x-input-error class="mt-2" :messages="$errors->get('previousResidencyNumber')" />
                        </div>
                        @endif

                        <div>
                            <x-input-label for="dashboard_case_project" value="اسم المشروع" />
                            <select
                                id="dashboard_case_project"
                                wire:model="projectId"
                                class="mt-1 block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">— اختر —</option>
                                @foreach ($projects as $project)
                                <option value="{{ $project->id }}">{{ $project->name }}</option>
                                @endforeach
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('projectId')" />
                        </div>
                    </div>

                    @if ($editingId === null)
                        <div>
                            <x-input-label value="محطات الاختبار" />
                            @if (empty($stationLabels))
                                <p class="mt-1 text-xs text-muted">حدّد الفرع والمهنة لتحديد المحطات المطلوبة.</p>
                            @else
                                <p class="mt-1 text-xs text-muted">تُحدد المحطات تلقائياَ حسب المهنة المحددة.</p>
                                <div class="mt-2 flex flex-wrap gap-2">
                                    @foreach ($stationLabels as $label)
                                        <span class="rounded-full bg-primary-pastel/40 px-2 py-0.5 text-xs text-primary">{{ $label }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif

                    <div class="flex items-center justify-end gap-2">
                        @if ($editingId !== null)
                            <button type="button" wire:click="cancelEdit" class="text-sm text-muted hover:text-ink">
                                إلغاء
                            </button>
                        @endif
                        <x-primary-button>
                            {{ $editingId === null ? 'إنشاء' : 'حفظ التعديلات' }}
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </div>
        @endif

        <div class="dga-card">
            <div class="dga-card-header flex items-center gap-2">
                <span class="material-symbols-outlined text-primary">group</span>
                <h3 class="font-bold text-ink">حالات العمال</h3>
            </div>
            <div class="dga-card-body text-ink">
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
                                    <th class="py-2 pl-3 font-medium">تاريخ الإنشاء</th>
                                    <th class="py-2 pl-0 font-medium">إجراءات</th>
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
                                        <td class="py-3 pl-3 whitespace-nowrap text-muted">
                                            {{ $case->created_at?->format('d/m/Y') }}
                                        </td>
                                        <td class="py-3 pl-0 whitespace-nowrap">
                                            <div class="flex items-center gap-1">
                                                    <button
                                                        type="button"
                                                        wire:click="selectCase({{ $case->id }})"
                                                        title="فتح الملف"
                                                        class="inline-flex items-center gap-1 rounded-md px-2 py-1 text-xs font-medium text-primary hover:bg-primary-pastel"
                                                    >
                                                        <span class="material-symbols-outlined text-base">folder_open</span>
                                                        فتح الملف
                                                    </button>
                                                @if (auth()->user()?->role !== \App\Enums\Role::auditor)
                                                    <button
                                                        type="button"
                                                        wire:click="edit({{ $case->id }})"
                                                        title="تعديل"
                                                        class="p-1.5 rounded-md hover:bg-primary-pastel text-primary"
                                                    >
                                                        <span class="material-symbols-outlined text-lg">edit</span>
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4">
                        {{ $cases->links() }}
                    </div>
                @endif
            </div>
        </div>
    @endif

    <div class="dga-card">
        <div class="dga-card-header flex items-center gap-2">
            <span class="material-symbols-outlined text-warning">undo</span>
            <h3 class="font-bold text-ink">ملفات مَرجعة إلى الاستقبال</h3>
            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-warning/20 text-navy">{{ $returnedCount }}</span>
        </div>
        <div class="dga-card-body text-ink">
            <div class="mb-4">
                <label for="returned-cases-search" class="sr-only">بحث بالاسم أو رقم التذكرة أو رقم الجواز</label>
                <input
                    id="returned-cases-search"
                    type="text"
                    wire:model.live.debounce.300ms="returnedSearch"
                    placeholder="ابحث بالاسم أو رقم التذكرة أو رقم الجواز..."
                    class="w-full rounded-lg border border-line px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20"
                />
            </div>

            @if ($returnedCases->isEmpty())
                <p class="text-sm text-muted">لا توجد ملفات مَرجعة إلى الاستقبال حاليًا.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="dga-table min-w-full text-sm">
                        <thead>
                            <tr>
                                <th class="w-16 py-2 pr-0 pl-3 font-medium">رقم التذكرة</th>
                                <th class="w-[26%] py-2 pl-3 font-medium">اسم العامل</th>
                                <th class="w-[13%] py-2 pl-3 font-medium">رقم الجواز</th>
                                <th class="w-[20%] py-2 pl-3 font-medium">ملاحظة الإرجاع</th>
                                <th class="w-[16%] py-2 pl-3 font-medium">الإجراء التالي</th>
                                <th class="w-[15%] py-2 pl-0 font-medium"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($returnedCases as $item)
                                <tr class="bg-warning/10 hover:bg-primary-pastel/15">
                                    <td class="py-3 pr-0 pl-3 whitespace-nowrap">{{ $item->ticket_number }}</td>
                                    <td class="py-3 pl-3">
                                        <div>
                                            <span class="font-medium text-ink">{{ $item->full_name }}</span>
                                            <span class="mr-2 inline-flex items-center rounded bg-warning/20 px-2 py-0.5 text-xs font-medium text-navy">مُرجع من المراجعة</span>
                                            @if ($item->latestReturn?->returnedBy)
                                                <p class="mt-0.5 text-xs text-muted">بواسطة: {{ $item->latestReturn->returnedBy->name }}</p>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-3 pl-3 whitespace-nowrap">{{ $item->passport_number }}</td>
                                    <td class="py-3 pl-3 text-muted">ملاحظة الإرجاع: {{ $item->latestReturn?->note }}</td>
                                    <td class="py-3 pl-3 whitespace-nowrap text-sm text-muted">
                                        @if (! $item->has_reception_docs)
                                            التقاط مستندات الاستقبال
                                        @else
                                            الإرسال للمراجعة
                                        @endif
                                    </td>
                                    <td class="py-3 pl-0 text-left">
                                        <button
                                            type="button"
                                            wire:click="selectCase({{ $item->id }})"
                                            class="inline-flex items-center px-4 py-2 bg-primary border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-primary-dark focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2"
                                        >
                                            فتح الملف
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">
                    {{ $returnedCases->links() }}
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
            <p class="text-sm text-gray-500" x-show="scanning">وجّه الكاميرا نحو رمز التذكرة — ستُعبّأ البيانات تلقائيًا</p>
        </div>
    </x-modal>
</div>
