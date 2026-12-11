
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-ink leading-tight">
            الملفات المَرجعة إلى الاستقبال
        </h2>
    </x-slot>

    <div class="py-2 sm:py-4" dir="rtl">
        <div class="mx-auto max-w-6xl space-y-6">
            <div class="dga-card">
                <div class="dga-card-header flex items-center gap-2">
                    <span class="material-symbols-outlined text-warning">undo</span>
                    <h3 class="font-bold text-ink">ملفات مَرجعة إلى الاستقبال</h3>
                </div>
                <div class="dga-card-body text-ink">
                    <div class="mb-4">
                        <label for="returned-cases-search" class="sr-only">بحث بالاسم أو رقم التذكرة أو رقم الجواز</label>
                        <input
                            id="returned-cases-search"
                            type="text"
                            wire:model.live.debounce.300ms="search"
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
                                        <th class="w-[30%] py-2 pl-3 font-medium">اسم العامل</th>
                                        <th class="w-[16%] py-2 pl-3 font-medium">رقم الجواز</th>
                                        <th class="w-[22%] py-2 pl-3 font-medium">ملاحظة الإرجاع</th>
                                        <th class="w-[16%] py-2 pl-0 font-medium"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($returnedCases as $item)
                                        <tr class="bg-warning/10 hover:bg-primary-pastel/15">
                                            <td class="py-3 pr-0 pl-3 whitespace-nowrap">{{ $item->ticket_number }}</td>
                                            <td class="py-3 pl-3">
                                                <div>
                                                    <span class="font-medium text-ink">{{ $item->full_name }}</span>
                                                    @if ($item->latestReturn?->returnedBy)
                                                        <p class="mt-0.5 text-xs text-muted">بواسطة: {{ $item->latestReturn->returnedBy->name }}</p>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="py-3 pl-3 whitespace-nowrap">{{ $item->passport_number }}</td>
                                            <td class="py-3 pl-3 text-muted">{{ $item->latestReturn?->note }}</td>
                                            <td class="py-3 pl-0 text-left">
                                                <a
                                                    href="/reception?case={{ $item->id }}"
                                                    class="inline-flex items-center px-4 py-2 bg-primary border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-primary-dark focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2"
                                                >
                                                    فتح الملف
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
