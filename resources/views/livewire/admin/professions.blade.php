<div dir="rtl" class="py-2 sm:py-4">
    <x-slot name="header"><h2 class="font-semibold text-xl text-ink">إدارة المهن</h2></x-slot>
    <div class="mx-auto max-w-6xl space-y-6">
        <div class="dga-card">
            <div class="dga-card-header"><h3 class="font-bold text-ink">إضافة مهنة</h3></div>
            <div class="dga-card-body">
                <form wire:submit="create" class="space-y-4">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <x-input-label for="profession_name" value="اسم المهنة" />
                            <x-text-input id="profession_name" wire:model="name" type="text" class="mt-1 block w-full" />
                            <x-input-error class="mt-2" :messages="$errors->get('name')" />
                        </div>
                        <div>
                            <x-input-label for="profession_branches" value="الفروع" />
                            <select id="profession_branches" wire:model="branchIds" multiple size="5" class="mt-1 block w-full">
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-xs text-muted">اختر فرعاَ أو أكثر (استمر مع النقر للاختيار المتعدد)</p>
                            <x-input-error class="mt-2" :messages="$errors->get('branchIds')" />
                        </div>
                    </div>
                    <div>
                        <x-input-label for="profession_stations" value="محطات الاختبار" />
                        <div class="mt-2 flex flex-wrap items-center gap-4">
                            <label class="flex items-center gap-2">
                                <input type="checkbox" id="profession_requires_theory" wire:model="requiresTheory" class="rounded" />
                                <span>نظري</span>
                            </label>
                            <label class="flex items-center gap-2">
                                <input type="checkbox" wire:model="requiresPractical" class="rounded" />
                                <span>عملي</span>
                            </label>
                        </div>
                        <x-input-error class="mt-2" :messages="$errors->get('requiresTheory')" />
                    </div>
                    <p class="text-sm text-muted">تُربط المهنة الجديدة بنموذج التقييم الافتراضي تلقائاَ، وتُحدد المحطات المطلوبة عند إنشاء أي ملف عامل عليها. يمكن ربط المهنة بعدة فروع.</p>
                    <x-primary-button
                        wire:loading.attr="disabled"
                    >إضافة المهنة</x-primary-button>
                </form>
            </div>
        </div>
        <div class="dga-card">
            <div class="dga-card-header"><h3 class="font-bold text-ink">المهن المتاحة</h3></div>
            <div class="dga-card-body">
                @if ($professions->isEmpty())
                    <p class="text-sm text-muted">لا توجد مهن حاليًا.</p>
                @endif
                @if ($professions->isNotEmpty())
                    <div class="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0">
                        <table class="w-full dga-table">
                            <thead>
                                <tr class="text-right">
                                    <th class="whitespace-nowrap">المهنة</th>
                                    <th class="whitespace-nowrap">الفروع</th>
                                    <th class="text-center whitespace-nowrap">نظري</th>
                                    <th class="text-center whitespace-nowrap">عملي</th>
                                    <th class="whitespace-nowrap">إجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($professions as $profession)
                                    @php($isEditing = $editingId === $profession->id)
                                    <tr wire:key="profession-{{ $profession->id }}" class="hover:bg-primary-pastel/15">
                                        <td class="whitespace-nowrap font-medium text-ink">{{ $profession->name }}</td>
                                        @if ($isEditing)
                                            <td class="min-w-44">
                                                <select wire:model="editingBranchIds" multiple size="4" class="block w-full">
                                                    @foreach ($branches as $branch)
                                                        <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                                                    @endforeach
                                                </select>
                                                <x-input-error class="mt-1 text-xs" :messages="$errors->get('editingBranchIds')" />
                                            </td>
                                        @else
                                            <td class="whitespace-nowrap">
                                                <span class="inline-flex flex-wrap gap-1">
                                                    @forelse ($profession->branches as $branch)
                                                        <span class="inline-block rounded-md bg-primary-pastel px-2 py-0.5 text-xs font-medium text-ink">{{ $branch->name }}</span>
                                                    @empty
                                                        <span class="text-muted">—</span>
                                                    @endforelse
                                                </span>
                                            </td>
                                        @endif
                                        <td class="text-center">
                                            @if ($isEditing)
                                                <input type="checkbox" wire:model="requiresTheory" class="rounded" />
                                                <x-input-error class="mt-1 text-xs text-center" :messages="$errors->get('requiresTheory')" />
                                            @elseif ($profession->requires_theory)
                                                <span class="material-symbols-outlined text-base text-primary">check_circle</span>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if ($isEditing)
                                                <input type="checkbox" wire:model="requiresPractical" class="rounded" />
                                            @elseif ($profession->requires_practical)
                                                <span class="material-symbols-outlined text-base text-primary">check_circle</span>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap">
                                            <div class="flex items-center gap-1">
                                                @if ($isEditing)
                                                    <button type="button" wire:click="update" class="text-sm text-primary hover:underline">حفظ</button>
                                                    <button type="button" wire:click="cancelEdit" class="text-sm text-muted hover:text-ink">إلغاء</button>
                                                @else
                                                    <button
                                                        type="button"
                                                        wire:click="edit({{ $profession->id }})"
                                                        title="تعديل"
                                                        class="p-1.5 rounded-md hover:bg-primary-pastel text-primary"
                                                    >
                                                        <span class="material-symbols-outlined text-lg">edit</span>
                                                    </button>
                                                    <button
                                                        type="button"
                                                        wire:click="delete({{ $profession->id }})"
                                                        x-on:click="if (!confirm('هل أنت متأكد من حذف هذه المهنة؟')) $event.preventDefault();"
                                                        title="حذف المهنة"
                                                        class="p-1.5 rounded-md hover:bg-red-100 text-red-600"
                                                    >
                                                        <span class="material-symbols-outlined text-lg">delete</span>
                                                    </button>
                                                @endif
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
    </div>
</div>
