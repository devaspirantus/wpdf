<x-slot name="header">
    <h2 class="font-semibold text-xl text-ink leading-tight">
        حذف ملفات العمال
    </h2>
</x-slot>

<div class="py-2 sm:py-4" dir="rtl">
    <div class="mx-auto max-w-6xl space-y-6">
        <p class="text-sm text-muted">
            هذه الصفحة متاحة لمدير النظام فقط. الحذف نهائي ولا يمكن التراجع عنه، وسيتم محو جميع بيانات الملف (الوثائق، التقييم، الزيارات، الملاحظات، وملفات PDF) من النظام.
        </p>

        <div class="dga-card">
            <div class="dga-card-header flex flex-wrap items-center gap-3">
                <span class="material-symbols-outlined text-primary">delete_forever</span>
                <h3 class="font-bold text-ink">بحث عن ملف عامل</h3>
                <div class="ms-auto w-full sm:w-80">
                    <input
                        type="search"
                        wire:model.live.debounce.400ms="search"
                        placeholder="بحث برقم التذكرة أو الاسم أو الجواز أو المهنة..."
                        class="w-full rounded-lg border border-outline-variant bg-white px-3 py-2 text-sm focus:border-primary focus:outline-none"
                    />
                </div>
            </div>
            <div class="dga-card-body">
                @if ($cases->isEmpty())
                    <p class="text-sm text-muted">لا توجد ملفات مطابقة للبحث.</p>
                @else
                    <div class="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0">
                        <table class="w-full dga-table">
                            <thead>
                                <tr class="text-right">
                                    <th class="whitespace-nowrap">رقم التذكرة</th>
                                    <th class="whitespace-nowrap">الاسم</th>
                                    <th class="whitespace-nowrap">المهنة</th>
                                    <th class="whitespace-nowrap">الفرع</th>
                                    <th class="whitespace-nowrap">الحالة</th>
                                    <th class="whitespace-nowrap">الحذف</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($cases as $case)
                                    <tr class="hover:bg-primary-pastel/15">
                                        <td class="whitespace-nowrap font-medium text-ink">{{ $case->ticket_number }}</td>
                                        <td class="whitespace-nowrap text-muted">{{ $case->full_name }}</td>
                                        <td class="whitespace-nowrap text-muted">{{ $case->occupation }}</td>
                                        <td class="whitespace-nowrap text-muted">{{ $case->branch?->name ?? '—' }}</td>
                                        <td>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-primary-pastel text-navy">
                                                {{ $statusArabic($case->status) }}
                                            </span>
                                        </td>
                                        <td class="whitespace-nowrap">
                                            <button
                                                type="button"
                                                wire:click="confirmDelete({{ $case->id }})"
                                                title="حذف الملف"
                                                class="p-1.5 rounded-md hover:bg-error/10 text-error"
                                            >
                                                <span class="material-symbols-outlined text-lg">delete</span>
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
    </div>

    <x-modal name="confirm-case-deletion" :show="$deleteId === null ? false : true" focusable x-on:close="cancelDelete()">
        <div class="p-6">
            <h2 class="text-lg font-bold text-ink">
                هل أنت متأكد من حذف ملف {{ $deleteName ?? '' }}؟
            </h2>
            <p class="mt-2 text-sm text-muted">
                سيتم حذف هذا الملف وكل بياناته نهائيًا (الوثائق، التقييم، الزيارات، والملاحظات). لا يمكن التراجع عن هذا الإجراء.
                أدخل رقم التذكرة <b>{{ $deleteTicket ?? '' }}</b> للمتابعة.
            </p>

            <div class="mt-4">
                <x-input-label for="deleteTicket" value="رقم التذكرة" />
                <x-text-input id="deleteTicket" wire:model="ticketNumberConfirm" class="mt-1 block w-full" placeholder="أدخل رقم التذكرة" />
                <x-input-error :messages="$errors->get('deleteTicket')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <x-secondary-button wire:click="cancelDelete">إلغاء</x-secondary-button>
                <x-danger-button wire:click="delete">حذف نهائي</x-danger-button>
            </div>
        </div>
    </x-modal>
</div>
