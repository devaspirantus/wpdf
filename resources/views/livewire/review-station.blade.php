@php
    $labels = [
        'worker_photo' => 'صورة العامل',
        'passport' => 'صورة جواز السفر',
        'ticket' => 'صورة التذكرة',
        'theory_photo' => 'صورة الاختبار النظري',
        'practical_photo' => 'صورة الاختبار العملي',
    ];
@endphp

<x-slot name="header">
    <h2 class="font-semibold text-xl text-ink leading-tight">
        {{ __('مراجعة البيانات') }}
    </h2>
</x-slot>

<div class="py-12" dir="rtl">
    <div class="mx-auto max-w-6xl space-y-4 px-4 sm:px-6">
        @if ($returnSuccess !== null)
            <div class="rounded-md bg-success/10 border border-success/25 p-4 text-success text-sm">
                <p class="font-semibold">{{ $returnSuccess }}</p>
                @if ($pdfPath === null)
                    <p class="mt-1">انتقل إلى المحطة المستهدفة لاستكمال المعالجة.</p>
                @else
                    <p class="mt-1">يمكنك الآن تحميل ملف الـPDF من الزر أدناه.</p>
                @endif
            </div>
        @endif

        @if ($case === null)
            <div class="dga-card" wire:poll.30s>
                <div class="dga-card-header flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">fact_check</span>
                    <h3 class="font-bold text-ink">الحالات قيد المراجعة</h3>
                </div>
                <div class="dga-card-body">
                    <div class="mb-4">
                        <label for="review-search" class="sr-only">بحث برقم التذكرة أو اسم العامل أو رقم الجواز</label>
                        <input
                            id="review-search"
                            type="text"
                            wire:model.live.debounce.300ms="search"
                            placeholder="ابحث برقم التذكرة أو اسم العامل أو رقم الجواز..."
                            class="w-full rounded-md border border-line px-3 py-2 text-sm shadow-sm focus:border-primary focus:ring-2 focus:ring-primary/20"
                        />
                    </div>

                    @if ($cases->isEmpty())
                        <p class="text-sm text-muted">
                            @if (trim($search) !== '')
                                لا توجد حالات مطابقة للبحث.
                            @else
                                لا توجد حالات بانتظار المراجعة.
                            @endif
                        </p>
                    @else
                        <div class="space-y-4 md:hidden">
                            @foreach ($cases as $item)
                                <article wire:key="review-card-{{ $item->id }}" class="rounded-lg border border-line p-4">
                                    <dl class="space-y-3 text-sm">
                                        <div>
                                            <dt class="text-muted">اسم العامل</dt>
                                            <dd class="break-words font-medium text-ink">{{ $item->full_name }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-muted">رقم التذكرة</dt>
                                            <dd class="break-all font-medium text-ink">{{ $item->ticket_number }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-muted">رقم الجواز</dt>
                                            <dd class="break-all">{{ $item->passport_number }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-muted">الحالة</dt>
                                            <dd class="mt-1">
                                                @if (($item->returns_count ?? 0) > 0)
                                                    <span class="inline-flex items-center rounded-full bg-warning/20 border border-warning/40 px-2 py-0.5 text-xs font-medium text-navy">عاد بعد التصحيح</span>
                                                @else
                                                    <span class="dga-badge border border-info/30 bg-info/10 text-navy">قيد المراجعة</span>
                                                @endif
                                            </dd>
                                        </div>
                                    </dl>
                                    <button
                                        type="button"
                                        wire:click="selectCase({{ $item->id }})"
                                        class="dga-btn-primary mt-4 min-h-10 w-full px-4 py-2"
                                    >
                                        <span class="material-symbols-outlined text-lg">visibility</span>
                                        عرض
                                    </button>
                                </article>
                            @endforeach
                        </div>
                        <div class="hidden overflow-x-auto md:block">
                            <table class="w-full table-fixed dga-table">
                                <thead>
                                    <tr>
                                        <th class="w-[16%]">رقم التذكرة</th>
                                        <th class="w-[28%]">اسم العامل</th>
                                        <th class="w-[20%]">رقم الجواز</th>
                                        <th class="w-[20%]">الحالة</th>
                                        <th class="w-[16%] text-left">الإجراء</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($cases as $item)
                                        <tr wire:key="review-row-{{ $item->id }}" class="hover:bg-primary-pastel/15">
                                            <td class="w-0 break-all font-medium text-ink">{{ $item->ticket_number }}</td>
                                            <td class="w-0">
                                                <span class="break-words font-medium text-ink">{{ $item->full_name }}</span>
                                            </td>
                                            <td class="w-0 break-all">{{ $item->passport_number }}</td>
                                            <td>
                                            @if (($item->returns_count ?? 0) > 0)
                                                <span class="inline-flex items-center rounded-full bg-warning/20 border border-warning/40 px-2 py-0.5 text-xs font-medium text-navy">
                                                    عاد بعد التصحيح
                                                </span>
                                            @else
                                                <span class="dga-badge border border-info/30 bg-info/10 text-navy">قيد المراجعة</span>
                                            @endif
                                            </td>
                                            <td class="text-left">
                                                <button
                                                    type="button"
                                                    wire:click="selectCase({{ $item->id }})"
                                                    class="dga-btn-primary min-h-10 px-4 py-2"
                                                >
                                                    <span class="material-symbols-outlined text-lg">visibility</span>
                                                    عرض
                                                </button>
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

            <div class="dga-card">
                <div class="dga-card-header flex items-center gap-2">
                    <span class="material-symbols-outlined text-success">task_alt</span>
                    <h3 class="font-bold text-ink">ملفات PDF المولّدة</h3>
                </div>
                <div class="dga-card-body">
                    <div class="mb-4">
                        <label for="review-pdfs-search" class="sr-only">بحث برقم التذكرة أو اسم العامل أو رقم الجواز</label>
                        <input
                            id="review-pdfs-search"
                            type="text"
                            wire:model.live.debounce.300ms="search"
                            placeholder="ابحث برقم التذكرة أو اسم العامل أو رقم الجواز..."
                            class="w-full rounded-md border border-line px-3 py-2 text-sm shadow-sm focus:border-primary focus:ring-2 focus:ring-primary/20"
                        />
                    </div>

                    @if ($completedCases->isEmpty())
                        <p class="text-sm text-muted">
                            @if (trim($search) !== '')
                                لا توجد حالات مكتملة مطابقة للبحث.
                            @else
                                لا توجد حالات مكتملة بعد.
                            @endif
                        </p>
                    @else
                        <div class="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0">
                            <table class="w-full table-fixed dga-table">
                                <thead>
                                    <tr>
                                        <th class="w-[16%]">رقم التذكرة</th>
                                        <th class="w-[28%]">اسم العامل</th>
                                        <th class="w-[16%]">رقم الجواز</th>
                                        <th class="w-[20%]">تاريخ الإكمال</th>
                                        <th class="w-[20%] text-left">ملف PDF</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($completedCases as $item)
                                        <tr class="hover:bg-primary-pastel/15">
                                            <td class="w-0 break-all font-medium text-ink">{{ $item->ticket_number }}</td>
                                            <td class="w-0">
                                                <span class="break-words">{{ $item->full_name }}</span>
                                            </td>
                                            <td class="w-0 break-all">{{ $item->passport_number }}</td>
                                            <td class="w-0 whitespace-nowrap text-muted">{{ $item->updated_at?->format('d/m/Y H:i') }}</td>
                                            <td>
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <a
                                                        href="{{ route('pdf.download', $item) }}"
                                                        class="dga-btn-outline px-3 py-2"
                                                    >
                                                        تحميل
                                                    </a>
                                                    <a
                                                        href="{{ route('pdf.print', $item) }}"
                                                        target="_blank"
                                                        rel="noopener"
                                                        class="dga-btn-primary px-3 py-2"
                                                    >
                                                        طباعة
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        @else
            <div class="flex items-center justify-between">
                <button
                    type="button"
                    wire:click="backToList"
                    class="text-sm text-primary-dark hover:text-ink"
                >
                    &larr; رجوع إلى القائمة
                </button>
            </div>

            <div class="dga-card">
                <div class="dga-card-body">
                    <h3 class="font-semibold text-ink mb-3">بيانات العامل</h3>
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        <div>
                            <dt class="text-muted">الاسم</dt>
                            <dd class="mt-1 font-medium text-ink">{{ $case->full_name }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted">رقم الجواز</dt>
                            <dd class="mt-1 font-medium text-ink">{{ $case->passport_number }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted">رقم التذكرة</dt>
                            <dd class="mt-1 font-medium text-ink">{{ $case->ticket_number }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted">الحالة الحالية</dt>
                            <dd class="mt-1 flex items-center gap-2">
                                <span class="font-medium text-ink">{{ $case->status->arabicName() }}</span>
                                @if ($case->returns->isNotEmpty())
                                    <span class="inline-flex items-center rounded-full bg-warning/20 border border-warning/40 px-2 py-0.5 text-xs font-medium text-navy">
                                        عاد بعد التصحيح
                                    </span>
                                @endif
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>

            <div class="dga-card">
                <div class="dga-card-body">
                    <h3 class="font-semibold text-ink mb-3">التحقق من هوية العامل</h3>
                    <p class="text-sm text-muted mb-4">قارن صورة العامل مع صورة جواز السفر للتحقق من تطابق الهوية.</p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @foreach (['worker_photo', 'passport'] as $type)
                            <div>
                                <p class="text-xs text-muted mb-1">{{ $labels[$type] }}</p>
                                @if ($documents->has($type) && in_array($type, $availableDocumentTypes, true))
                                    <img
                                        src="{{ route('documents.show', $documents->get($type)) }}"
                                        alt="{{ $labels[$type] }}"
                                        class="w-full border border-line rounded-md bg-white object-cover"
                                    >
                                @else
                                    <div class="w-full h-40 flex items-center justify-center border border-dashed border-line rounded-md text-sm text-muted">
                                        غير مكتمل
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="dga-card">
                <div class="dga-card-body">
                    <h3 class="font-semibold text-ink mb-4">صور المستندات</h3>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        @foreach ($documents as $document)
                            @if (in_array($document->type, $availableDocumentTypes, true))
                                <div>
                                    <p class="text-xs text-muted mb-1">{{ $labels[$document->type] }}</p>
                                    <img
                                        src="{{ route('documents.show', $document) }}"
                                        alt="{{ $labels[$document->type] }}"
                                        class="w-full h-40 object-cover border border-line rounded-md bg-white"
                                    >
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>

            @if ($case->has_practical)
            <div class="dga-card">
                <div class="dga-card-body">
                    <h3 class="font-semibold text-ink mb-4">نموذج التقييم العملي</h3>
                    <p class="mb-4 text-sm text-muted">النموذج المرتبط بالمهنة: <span class="font-semibold text-ink">{{ $templateName }}</span></p>

                    @if ($case->evaluation === null)
                        <div class="rounded-md bg-danger/10 border border-danger/25 p-4 text-danger text-sm">
                            <p class="font-semibold">نموذج التقييم غير مكتمل</p>
                        </div>
                    @else
                        @php $evaluation = $case->evaluation; @endphp

                        @if ($evaluation->signed_at !== null)
                            <div class="rounded-md bg-success/10 border border-success/25 p-4 text-success text-sm mb-4">
                                <p class="font-semibold">تم توقيع النموذج من المقيّم والعامل — النموذج مقفل</p>
                                <p class="mt-1">توقيت التوقيع: {{ $evaluation->signed_at->format('Y-m-d H:i') }}</p>
                                <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    @if ($evaluation->evaluator_signature)
                                        <div>
                                            <p class="text-xs text-muted mb-1">توقيع المقيّم</p>
                                            <img src="{{ $evaluation->evaluator_signature }}" alt="توقيع المقيّم" class="w-full h-24 border border-line rounded-md bg-white">
                                        </div>
                                    @endif
                                    @if ($evaluation->worker_signature)
                                        <div>
                                            <p class="text-xs text-muted mb-1">توقيع العامل</p>
                                            <img src="{{ $evaluation->worker_signature }}" alt="توقيع العامل" class="w-full h-24 border border-line rounded-md bg-white">
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @else
                            <div class="rounded-md bg-danger/10 border border-danger/25 p-4 text-danger text-sm mb-4">
                                <p class="font-semibold">النموذج غير موقّع بعد</p>
                            </div>
                        @endif

                        @if ($taskCards->isNotEmpty())
                            <div class="mb-4">
                                <h4 class="text-sm font-semibold text-ink mb-2">بطاقات المهام المرجعية</h4>
                                <div class="space-y-3">
                                    @foreach ($taskCards as $card)
                                        <div class="rounded-md border border-line p-3 space-y-2 text-sm">
                                            <div class="flex items-center justify-between gap-2">
                                                <p class="font-medium text-ink">{{ $card->scenario }}</p>
                                                <span class="text-xs rounded-full bg-primary-pastel px-2 py-0.5 text-primary-dark font-medium shrink-0">
                                                    {{ $card->difficulty->arabicName() }}
                                                </span>
                                            </div>
                                            <div>
                                                <p class="text-xs text-muted mb-1">المعدات والأدوات والمستلزمات</p>
                                                <p class="text-ink whitespace-pre-line">{{ $card->equipment }}</p>
                                            </div>
                                            <div>
                                                <p class="text-xs text-muted mb-1">الموقف</p>
                                                <p class="text-ink whitespace-pre-line">{{ $card->scenario }}</p>
                                            </div>
                                            <div>
                                                <p class="text-xs text-muted mb-1">الخطوات الرئيسية</p>
                                                <p class="text-ink whitespace-pre-line">{{ $card->steps }}</p>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @foreach ($sections as $sectionTitle => $criteria)
                            <fieldset class="mb-4">
                                <legend class="font-semibold text-ink mb-2">{{ $sectionTitle }}</legend>
                                <ol class="divide-y divide-line">
                                    @foreach ($criteria as $key => $criterionText)
                                        @php $score = $evaluation->scores[$key] ?? null; @endphp
                                        <li class="py-3">
                                            <div class="flex items-start justify-between gap-4">
                                                <p class="text-sm text-muted">
                                                    <span class="font-medium text-ink">{{ $key }}. </span>
                                                    {{ $criterionText }}
                                                </p>
                                                <span class="shrink-0 font-semibold text-sm text-ink">
                                                    {{ $score === null ? '—' : (($scale[$score] ?? null).' ('.$score.')') }}
                                                </span>
                                            </div>
                                        </li>
                                    @endforeach
                                </ol>
                            </fieldset>
                        @endforeach
                    @endif
                </div>
            </div>
            @endif

            @if (auth()->user()?->role !== \App\Enums\Role::auditor)
            <div class="dga-card">
                <div class="dga-card-body">
                    <h3 class="font-semibold text-ink mb-4">إرجاع الملف إلى محطة</h3>

                    @if ($latestReturn !== null)
                        <div class="rounded-md bg-warning/10 border border-warning/40 p-4 text-navy text-sm mb-4">
                            <p class="font-semibold">إرجاع سابق إلى: {{ $latestReturn->returned_to_station->arabicName() }}</p>
                            <p class="mt-1">ملاحظة: {{ $latestReturn->note }}</p>
                            <p class="mt-1 text-navy">تاريخ الإرجاع: {{ $latestReturn->created_at?->format('Y-m-d H:i') }}</p>
                        </div>
                    @endif

                      <form wire:submit="submitReturn" class="space-y-4">
                        <div>
                            <label for="return-station" class="block text-sm font-medium text-muted mb-1">المحطة المستهدفة</label>
                            <select
                                id="return-station"
                                wire:model="returnStation"
                                class="w-full text-sm"
                            >
                                <option value="">— اختر المحطة —</option>
                                <option value="reception">{{ \App\Enums\Station::reception->arabicName() }}</option>
                                @if ($case->has_theory)
                                    <option value="theory">{{ \App\Enums\Station::theory->arabicName() }}</option>
                                @endif
                                @if ($case->has_practical)
                                    <option value="practical">{{ \App\Enums\Station::practical->arabicName() }}</option>
                                @endif
                            </select>
                            @error('returnStation')
                                <p class="text-danger text-sm mt-1">{{ $message }}</p>
                            @enderror
                            @if ($case->has_practical)
                            <p
                                x-show="$wire.returnStation === 'practical'"
                                class="hidden mt-2 rounded-md bg-orange-50 border border-orange-200 p-3 text-orange-800 text-sm"
                            >
                                <span class="font-semibold">تنبيه:</span> الإرجاع إلى المختبر العملي سيؤدي إلى مسح التوقيعين (المقيّم والفني)، وسيكون من الضروري إعادة التوقيع بعد الإكمال.
                            </p>
                            @endif
                        </div>

                        <div>
                            <label for="return-note" class="block text-sm font-medium text-muted mb-1">ملاحظة الإرجاع</label>
                            <textarea
                                id="return-note"
                                wire:model="returnNote"
                                rows="3"
                                class="w-full text-sm"
                            ></textarea>
                            @error('returnNote')
                                <p class="text-danger text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        @if ($returnError !== null)
                            <div class="rounded-md bg-danger/10 border border-danger/25 p-3 text-danger text-sm">
                                {{ $returnError }}
                            </div>
                        @endif

                        <div class="flex items-center justify-end gap-3">
                            <button
                                type="submit"
                                class="inline-flex items-center px-4 py-2 bg-danger hover:bg-danger/90 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest"
                            >
                                إرجاع الملف
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            @else
                @if ($latestReturn !== null)
                    <div class="dga-card">
                        <div class="dga-card-body">
                            <p class="font-semibold text-navy mb-2">إرجاع سابق إلى: {{ $latestReturn->returned_to_station->arabicName() }}</p>
                            <p class="mt-1 text-sm">ملاحظة: {{ $latestReturn->note }}</p>
                            <p class="mt-1 text-sm text-navy">تاريخ الإرجاع: {{ $latestReturn->created_at?->format('Y-m-d H:i') }}</p>
                        </div>
                    </div>
                @endif
            @endif

            @if ($pdfError !== null)
                <div class="mb-3 rounded-md bg-danger/10 border border-danger/25 p-3 text-danger text-sm">
                    {{ $pdfError }}
                </div>
            @endif

            <div class="flex items-center justify-end gap-3">
                @if ($pdfPath !== null)
                    <a
                        href="{{ $pdfPath }}"
                        class="inline-flex items-center px-4 py-2 bg-secondary border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-secondary-dark"
                    >
                        تحميل PDF
                    </a>
                    <a
                        href="{{ $pdfPrintPath }}"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center px-4 py-2 bg-primary border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-primary-dark"
                    >
                        طباعة PDF
                    </a>
                @endif
                @if (auth()->user()?->role !== \App\Enums\Role::auditor)
                    <button
                        type="button"
                        wire:click="generatePdf"
                        wire:loading.attr="disabled"
                        class="inline-flex items-center px-4 py-2 bg-primary border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-primary-dark disabled:opacity-50"
                    >
                        <span wire:loading.remove style="backgound:black;">توليد PDF</span>
                        <span wire:loading wire:target="generatePdf" x-cloak>جارٍ التوليد...</span>
                    </button>
                @endif
            </div>

            <x-station-summary
                :currentStation="\App\Enums\Station::review"
                :case="$case"
            />
        @endif
    </div>
</div>
