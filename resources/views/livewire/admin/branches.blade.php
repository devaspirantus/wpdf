
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-ink leading-tight">
            إدارة الفروع
        </h2>
    </x-slot>

    <div class="py-2 sm:py-4" dir="rtl">
        <div class="mx-auto max-w-6xl space-y-6">
            <div class="dga-card">
                <div class="dga-card-header flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">storefront</span>
                    <h3 class="font-bold text-ink">قائمة الفروع</h3>
                </div>
                <div class="dga-card-body">
                    @if (count($branches) === 0)
                        <p class="text-sm text-muted">لا توجد فروع حاليًا.</p>
                    @else
                        <div class="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0">
                            <table class="w-full dga-table">
                                <thead>
                                    <tr class="text-right">
                                        <th class="whitespace-nowrap">الاسم</th>
                                        <th class="whitespace-nowrap">المهن المرتبطة</th>
                                        <th class="whitespace-nowrap">ملفات العمال</th>
                                        <th class="whitespace-nowrap">المستخدمون</th>
                                        <th class="whitespace-nowrap">إجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($branches as $branch)
                                        <tr class="hover:bg-primary-pastel/15">
                                            <td class="whitespace-nowrap font-medium text-ink">{{ $branch['name'] }}</td>
                                            <td class="whitespace-nowrap">{{ $branch['professions_count'] }}</td>
                                            <td class="whitespace-nowrap">{{ $branch['cases_count'] }}</td>
                                            <td class="whitespace-nowrap">{{ $branch['users_count'] }}</td>
                                            <td class="whitespace-nowrap">
                                                <div class="flex items-center gap-1">
                                                    <button
                                                        type="button"
                                                        wire:click="edit({{ $branch['id'] }})"
                                                        title="تعديل"
                                                        class="p-1.5 rounded-md hover:bg-primary-pastel text-primary"
                                                    >
                                                        <span class="material-symbols-outlined text-lg">edit</span>
                                                    </button>
                                                    <button
                                                        type="button"
                                                        wire:click="delete({{ $branch['id'] }})"
                                                        x-on:click="if (!confirm('هل أنت متأكد من حذف هذا الفرع؟')) $event.preventDefault();"
                                                        title="حذف"
                                                        class="p-1.5 rounded-md hover:bg-error/10 text-error"
                                                    >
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
                        {{ $editingId === null ? 'إنشاء فرع جديد' : 'تعديل الفرع' }}
                    </h3>
                </div>
                <div class="dga-card-body text-ink">
                    <form wire:submit="{{ $editingId === null ? 'create' : 'update' }}" class="space-y-6">
                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <div>
                                <x-input-label for="branch_name" value="اسم الفرع" />
                                <x-text-input id="branch_name" wire:model="name" type="text" class="mt-1 block w-full" />
                                <x-input-error class="mt-2" :messages="$errors->get('name')" />
                            </div>
                        </div>

                        @if ($editingId !== null)
                            <p class="text-xs text-muted">جاري التعديل على الفرع المحدد.</p>
                        @endif

                        <div class="flex items-center justify-end gap-2">
                            @if ($editingId !== null)
                                <button type="button" wire:click="cancelEdit" class="text-sm text-muted hover:text-ink">
                                    إلغاء
                                </button>
                            @endif
                            <x-primary-button>
                                {{ $editingId === null ? 'إنشاء الفرع' : 'حفظ التعديلات' }}
                            </x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
