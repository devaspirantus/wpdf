<div class="dga-card">
    <div class="dga-card-body text-ink">
        <div class="flex items-center gap-3 mb-4">
            <h3 class="font-semibold text-ink">طلبات المعمل النظري</h3>
            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-primary-pastel text-primary-dark">{{ $summary['pending'] }} قيد المعالجة</span>
            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-warning/20 text-navy">{{ $summary['returned'] }} مُرجع</span>
        </div>

        <div class="mb-4">
            <label for="theory-pending-search" class="sr-only">بحث بالاسم أو رقم التذكرة أو رقم الجواز</label>
            <input
                id="theory-pending-search"
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="ابحث بالاسم أو رقم التذكرة أو رقم الجواز..."
                class="w-full rounded-lg border border-line px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20"
            />
        </div>

        @if ($pendingCases->isEmpty())
            <p class="text-sm text-muted">لا توجد طلبات محولة حالياً من الاستقبال.</p>
        @else
            <div class="overflow-x-auto">
                <table class="dga-table min-w-full text-sm">
                    <thead>
                        <tr>
                            <th class="py-2 pr-0 pl-3 font-medium">رقم التذكرة</th>
                            <th class="py-2 pl-3 font-medium">اسم العامل</th>
                            <th class="py-2 pl-3 font-medium">المهنة</th>
                            <th class="py-2 pl-3 font-medium">رقم الجواز</th>
                            <th class="py-2 pl-3 font-medium">حالة النظري</th>
                            <th class="py-2 pl-3 font-medium">الإجراء التالي</th>
                            <th class="py-2 pl-0 font-medium"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pendingCases as $item)
                            <tr class="hover:bg-primary-pastel/15 {{ $item->latestReturn ? 'bg-warning/10' : '' }}">
                                <td class="py-3 pr-0 pl-3 whitespace-nowrap">{{ $item->ticket_number }}</td>
                                <td class="py-3 pl-3">
                                    <div>
                                        <span class="font-medium text-ink">{{ $item->full_name }}</span>
                                        @if ($item->latestReturn)
                                            <span class="mr-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-warning/20 text-navy">
                                                مُرجع من المراجعة
                                            </span>
                                        @endif
                                    </div>
                                    @if ($item->latestReturn?->note)
                                        <p class="mt-1 text-xs text-muted">ملاحظة الإرجاع: {{ $item->latestReturn->note }}</p>
                                    @endif
                                    @if ($item->latestReturn?->returnedBy)
                                        <p class="mt-0.5 text-xs text-muted">بواسطة: {{ $item->latestReturn->returnedBy->name }}</p>
                                    @endif
                                    @if ($item->latestReturn?->assignedTo)
                                        <p class="mt-0.5 text-xs text-muted">المُكلَّف: {{ $item->latestReturn->assignedTo->name }}</p>
                                    @endif
                                </td>
                                <td class="py-3 pl-3 whitespace-nowrap text-muted">{{ $item->occupation }}</td>
                                <td class="py-3 pl-3 whitespace-nowrap">{{ $item->passport_number }}</td>
                                <td class="py-3 pl-3">
                                    @if ($item->has_theory_photo)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-success/10 text-success">تم</span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-surface text-muted">لم يتم</span>
                                    @endif
                                </td>
                                <td class="py-3 pl-3 whitespace-nowrap text-sm text-muted">
                                    @if ($item->latestReturn)
                                        إعادة الالتقاط بعد الإرجاع
                                    @elseif ($item->has_theory_photo)
                                        التقدم للمحطة التالية
                                    @else
                                        التقاط صورة النظرية
                                    @endif
                                </td>
                                <td class="py-3 pl-0 text-left">
                                    @if ($item->latestReturn && ! $item->latestReturn->canBeOpenedBy(auth()->user()))
                                        <span
                                            class="inline-flex items-center px-4 py-2 rounded-md font-semibold text-xs text-muted bg-surface cursor-not-allowed"
                                            title="هذه الحالة موكَّلة إلى موظف آخر"
                                        >
                                            فتح المعمل
                                        </span>
                                    @else
                                        <a
                                            href="{{ route('theory', $item) }}"
                                            class="inline-flex items-center px-4 py-2 bg-primary border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-primary-dark focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2"
                                        >
                                            فتح المعمل
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">
                {{ $pendingCases->links() }}
            </div>
        @endif
    </div>
</div>
