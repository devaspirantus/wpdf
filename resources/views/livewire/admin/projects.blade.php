<x-slot name="header">
    <h2 class="font-semibold text-xl text-ink leading-tight">
        إدارة المشاريع
    </h2>
</x-slot>

<div class="py-2 sm:py-4" dir="rtl">
    <div class="mx-auto max-w-6xl space-y-6">
        <div class="dga-card">
            <div class="dga-card-header flex items-center gap-2">
                <span class="material-symbols-outlined text-primary">construction</span>
                <h3 class="font-bold text-ink">قائمة المشاريع</h3>
            </div>
            <div class="dga-card-body">
                @if (count($projects) === 0)
                <p class="text-sm text-muted">لا توجد مشاريع حاليًا.</p>
                @else
                <div class="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0">
                    <table class="w-full dga-table">
                        <thead>
                            <tr class="text-right">
                                <th class="whitespace-nowrap">الاسم</th>
                                <th class="whitespace-nowrap">ملفات العمال</th>
                                <th class="whitespace-nowrap">إجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($projects as $project)
                            <tr class="hover:bg-primary-pastel/15">
                                <td class="whitespace-nowrap font-medium text-ink">{{ $project['name'] }}</td>
                                <td class="whitespace-nowrap">{{ $project['cases_count'] ? 'يوجد' : 'لا يوجد' }}</td>
                                <td class="whitespace-nowrap">
                                    <div class="flex items-center gap-1">
                                        <button type="button" wire:click="edit({{ $project['id'] }})" title="تعديل"
                                            class="p-1.5 rounded-md hover:bg-primary-pastel text-primary">
                                            <span class="material-symbols-outlined text-lg">edit</span>
                                        </button>
                                        <button type="button" wire:click="delete({{ $project['id'] }})"
                                            x-on:click="if (!confirm('هل أنت متأكد من حذف هذا المشروع؟')) $event.preventDefault();"
                                            title="حذف" class="p-1.5 rounded-md hover:bg-error/10 text-error">
                                            <span class="material-symbols-outlined text-lg">delete</span>
                                        </button>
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

        <div class="dga-card">
            <div class="dga-card-header flex items-center gap-2">
                <span class="material-symbols-outlined text-primary">
                    {{ $editingId === null ? 'add' : 'edit' }}
                </span>
                <h3 class="font-bold text-ink">
                    {{ $editingId === null ? 'إنشاء مشروع جديد' : 'تعديل المشروع' }}
                </h3>
            </div>
            <div class="dga-card-body text-ink">
                <form wire:submit="{{ $editingId === null ? 'create' : 'update' }}" class="space-y-6">
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div>
                            <x-input-label for="project_name" value="اسم المشروع" />
                            <x-text-input id="project_name" wire:model="name" type="text" class="mt-1 block w-full" />
                            <x-input-error class="mt-2" :messages="$errors->get('name')" />
                        </div>
                    </div>

                    @if ($editingId !== null)
                    <p class="text-xs text-muted">جاري التعديل على المشروع المحدد.</p>
                    @endif

                    <div class="flex items-center justify-end gap-2">
                        @if ($editingId !== null)
                        <button type="button" wire:click="cancelEdit" class="text-sm text-muted hover:text-ink">
                            إلغاء
                        </button>
                        @endif
                        <x-primary-button>
                            {{ $editingId === null ? 'إنشاء المشروع' : 'حفظ التعديلات' }}
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
