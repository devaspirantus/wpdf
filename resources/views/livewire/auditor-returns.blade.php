<div class="dga-card">
    <div class="dga-card-header flex items-center gap-2">
        <span class="material-symbols-outlined text-primary">history</span>
        <h3 class="font-bold text-ink">سجل الإرجاعات (اطلاع فقط)</h3>
        @if ($totalReturns > 0)
            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-primary-pastel text-navy">
                {{ $totalReturns }}
            </span>
        @endif
    </div>
    <div class="dga-card-body text-ink">
        @if ($returns->isEmpty())
            <p class="text-sm text-muted">لا توجد إرجاعات مسجلة.</p>
        @else
            <div class="overflow-x-auto">
                <table class="dga-table min-w-full text-sm">
                    <thead>
                        <tr>
                            <th class="py-2 pr-0 pl-3 font-medium">العامل</th>
                            <th class="py-2 pl-3 font-medium">رقم التذكرة</th>
                            <th class="py-2 pl-3 font-medium">محطة الإرجاع</th>
                            <th class="py-2 pl-3 font-medium">مُرجَع إلى</th>
                            <th class="py-2 pl-3 font-medium">سبب الإرجاع</th>
                            <th class="py-2 pl-3 font-medium">بواسطة</th>
                            <th class="py-2 pl-0 font-medium">التاريخ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($returns as $ret)
                            <tr class="hover:bg-primary-pastel/15">
                                <td class="py-3 pr-0 pl-3 font-medium text-ink">{{ $ret->workerCase?->full_name ?? '—' }}</td>
                                <td class="py-3 pl-3 whitespace-nowrap">{{ $ret->workerCase?->ticket_number ?? '—' }}</td>
                                <td class="py-3 pl-3 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-primary-pastel text-navy">
                                        {{ $ret->returned_to_station->arabicName() }}
                                    </span>
                                </td>
                                <td class="py-3 pl-3 whitespace-nowrap">
                                    {{ $ret->assignedTo?->name ?? '—' }}
                                </td>
                                <td class="py-3 pl-3 text-muted">{{ $ret->note ?: '—' }}</td>
                                <td class="py-3 pl-3 whitespace-nowrap text-muted">
                                    {{ $ret->returnedBy?->name ?? '—' }}
                                </td>
                                <td class="py-3 pl-0 whitespace-nowrap text-muted">
                                    {{ $ret->created_at?->format('d/m/Y H:i') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">
                {{ $returns->links() }}
            </div>
        @endif
    </div>
</div>
