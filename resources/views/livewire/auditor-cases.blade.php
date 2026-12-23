@php
    $isAuditor = auth()->user()?->role === \App\Enums\Role::auditor;
    $canExport = auth()->user()?->role === \App\Enums\Role::auditor;
    $exportUrl = route('cases.export', array_filter([
        'search' => $search !== '' ? $search : null,
        'status' => $status !== null && $status !== '' ? $status : null,
    ]));
@endphp

<div class="dga-card">
    <div class="dga-card-header flex items-center gap-2">
        <span class="material-symbols-outlined text-primary">assignment</span>
        <h3 class="font-bold text-ink">جميع حالات العمال (اطلاع فقط)</h3>
        @if ($canExport)
            <a
                href="{{ $exportUrl }}"
                title="تصدير جميع حالات العمال إلى ملف CSV"
                class="inline-flex items-center gap-1 rounded-md px-2.5 py-1.5 text-xs font-medium text-primary hover:bg-primary-pastel"
            >
                <span class="material-symbols-outlined text-base">download</span>
                تصدير CSV
            </a>
        @endif
    </div>
    <div class="dga-card-body text-ink">
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="flex-1">
                <label for="auditor-cases-search" class="sr-only">بحث بالاسم أو رقم التذكرة أو رقم الجواز</label>
                <input
                    id="auditor-cases-search"
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="ابحث بالاسم أو رقم التذكرة أو رقم الجواز أو المهنة..."
                    class="w-full rounded-lg border border-line px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20"
                />
            </div>
            <div class="sm:w-56">
                <label for="auditor-cases-status" class="sr-only">تصفية حسب الحالة</label>
                <select
                    id="auditor-cases-status"
                    wire:model.live="status"
                    class="w-full rounded-lg border border-line px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20"
                >
                    <option value="">كل الحالات</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}">{{ $status->arabicName() }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <p class="mb-3 rounded-md bg-info/10 border border-info/25 p-3 text-sm text-navy">
            <span class="material-symbols-outlined align-middle text-base">visibility</span>
            صلاحيات الدور الحالية: <strong>اطلاع فقط</strong> — لا يمكنك إنشاء أو تعديل أو التقاط مستندات أو تقييم أو توقيع أو إرجاع ملفات أو توليد PDF.
        </p>

        @if ($cases->isEmpty())
            <p class="text-sm text-muted">لا توجد حالات مطابقة.</p>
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
                            <th class="py-2 pl-3 font-medium">آخر تحديث</th>
                            <th class="py-2 pl-3 font-medium">بداية التسجيل</th>
                            <th class="py-2 pl-3 font-medium">توقيت المحطات</th>
                            <th class="py-2 pl-3 font-medium">المستخدم</th>
                            <th class="py-2 pl-3 font-medium">المدة</th>
                            <th class="py-2 pl-0 font-medium">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($cases as $caseItem)
                            @php
                                $openUrl = match ($caseItem->status) {
                                    \App\Enums\CaseStatus::review, \App\Enums\CaseStatus::completed => route('review').'?case='.$caseItem->id,
                                    \App\Enums\CaseStatus::theory => route('theory').'?case='.$caseItem->id,
                                    \App\Enums\CaseStatus::practical => route('practical', $caseItem),
                                    default => route('dashboard').'?case='.$caseItem->id,
                                };

                                $timeline = $timelines[$caseItem->id] ?? ['start' => $caseItem->created_at, 'stations' => []];
                            @endphp
                            <tr class="hover:bg-primary-pastel/15">
                                <td class="py-3 pr-0 pl-3 font-medium text-ink">{{ $caseItem->full_name }}</td>
                                <td class="py-3 pl-3 whitespace-nowrap">{{ $caseItem->occupation }}</td>
                                <td class="py-3 pl-3 whitespace-nowrap">{{ $caseItem->passport_number }}</td>
                                <td class="py-3 pl-3 whitespace-nowrap">{{ $caseItem->ticket_number }}</td>
                                <td class="py-3 pl-3">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-primary-pastel text-navy">
                                        {{ $caseItem->status->arabicName() }}
                                    </span>
                                </td>
                                <td class="py-3 pl-3 whitespace-nowrap text-muted">
                                    {{ $caseItem->updated_at?->format('d/m/Y H:i') }}
                                </td>
                                <td class="py-3 pl-3 whitespace-nowrap text-muted">
                                    {{ \App\Services\CaseStationTimeline::formatAt($timeline['start']) }}
                                </td>
                                <td class="py-3 pl-3 text-xs">
                                    @forelse ($timeline['stations'] as $stage)
                                        <div class="whitespace-nowrap">
                                            <span class="font-medium text-ink">{{ $stage['label'] }}:</span>
                                            <span class="text-muted">{{ \App\Services\CaseStationTimeline::formatAt($stage['at']) }}</span>
                                        </div>
                                    @empty
                                        <span class="text-muted">—</span>
                                    @endforelse
                                </td>
                                <td class="py-3 pl-3 text-xs">
                                    @forelse ($timeline['stations'] as $stage)
                                        <div class="whitespace-nowrap">
                                            <span class="text-ink">{{ $stage['user'] ?? '—' }}</span>
                                        </div>
                                    @empty
                                        <span class="text-muted">—</span>
                                    @endforelse
                                </td>
                                <td class="py-3 pl-3 text-xs">
                                    @forelse ($timeline['stations'] as $stage)
                                        <div class="whitespace-nowrap">
                                            <span class="font-medium text-ink">{{ $stage['label'] }}:</span>
                                            <span class="text-muted">{{ \App\Services\CaseStationTimeline::formatDuration($stage['seconds']) }}</span>
                                        </div>
                                    @empty
                                        <span class="text-muted">—</span>
                                    @endforelse
                                </td>
                                <td class="py-3 pl-0 whitespace-nowrap">
                                    <div class="flex items-center gap-1">
                                        <a
                                            href="{{ $openUrl }}"
                                            title="فتح في محطة المعالجة"
                                            class="inline-flex items-center gap-1 rounded-md px-2 py-1 text-xs font-medium text-primary hover:bg-primary-pastel"
                                        >
                                            <span class="material-symbols-outlined text-base">folder_open</span>
                                            فتح المحطة
                                        </a>
                                        @if ($caseItem->status === \App\Enums\CaseStatus::completed || $caseItem->status === \App\Enums\CaseStatus::review)
                                            @if (in_array($caseItem->id, $pdfCaseIds, true))
                                                <a
                                                    href="{{ route('pdf.print', $caseItem) }}"
                                                    target="_blank"
                                                    rel="noopener"
                                                    title="طباعة PDF الموجود"
                                                    class="inline-flex items-center gap-1 rounded-md px-2 py-1 text-xs font-medium text-primary hover:bg-primary-pastel"
                                                >
                                                    <span class="material-symbols-outlined text-base">print</span>
                                                    PDF
                                                </a>
                                            @endif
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
