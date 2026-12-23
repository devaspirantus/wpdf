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
        @if ($cardProfessionId !== null)
            @php($activeCardProfession = $professions->firstWhere('id', $cardProfessionId))
            @php($activeCards = $activeCardProfession?->exists() ? ($cardsByProfession[$activeCardProfession->id] ?? collect()) : collect())
            @if ($activeCardProfession !== null)
                <div
                    id="task-cards-panel"
                    x-data
                    x-init="$nextTick(() => window.scrollTo({ top: $el.getBoundingClientRect().top + window.scrollY - 24, behavior: 'smooth' }))"
                    class="dga-card border-2 border-primary/40"
                >
                    <div class="dga-card-header">
                        <h3 class="inline-flex items-center gap-2 font-bold text-ink">
                            <span class="material-symbols-outlined text-primary">checklist</span>
                            بطاقات المهام العملية — {{ $activeCardProfession->name }}
                        </h3>
                        <button type="button" wire:click="closeCards" class="text-sm text-muted hover:text-ink">إغلاق</button>
                    </div>
                    <div class="dga-card-body space-y-6">
                        @if ($activeCards->isEmpty() && ! $cardFormOpen)
                            <div class="rounded-lg border-2 border-dashed border-line p-8 text-center">
                                <span class="material-symbols-outlined text-3xl text-muted">checklist</span>
                                <p class="mt-3 text-sm text-ink font-medium">لا توجد بطاقات مهام لهذه المهنة بعد</p>
                                <p class="mt-1 text-xs text-muted">البطاقة تحدد الموقف والمعدات والخطوات التي ينفذها العامل في المختبر العملي.</p>
                                <button
                                    type="button"
                                    wire:click="openCardForm"
                                    class="mt-4 inline-flex items-center gap-1 rounded-md bg-primary px-4 py-2 text-sm font-medium text-white hover:opacity-90"
                                >
                                    <span class="material-symbols-outlined text-base">add</span>
                                    إضافة أول بطاقة
                                </button>
                            </div>
                        @endif
                        @if ($activeCards->isNotEmpty())
                            <div class="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0">
                                <table class="w-full dga-table">
                                    <thead>
                                        <tr class="text-right">
                                            <th class="whitespace-nowrap">الموقف</th>
                                            <th class="whitespace-nowrap">مستوى الصعوبة</th>
                                            <th class="whitespace-nowrap">إجراءات</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($activeCards as $card)
                                            <tr
                                                wire:key="task-card-{{ $card->id }}"
                                                @class([
                                                    'hover:bg-primary-pastel/15',
                                                    'bg-amber-50' => $editingCardId === $card->id,
                                                    'bg-primary-pastel/30' => $editingCardId !== $card->id && $lastCreatedCardId === $card->id,
                                                ])
                                            >
                                                <td class="max-w-xs">
                                                    <p class="line-clamp-2 text-ink">{{ $card->scenario }}</p>
                                                    @if ($editingCardId === $card->id)
                                                        <p class="mt-1 text-xs font-medium text-amber-700">جارٍ التعديل الآن</p>
                                                    @elseif ($lastCreatedCardId === $card->id)
                                                        <p class="mt-1 text-xs font-medium text-primary-dark">أُضيفت الآن</p>
                                                    @endif
                                                </td>
                                                <td class="whitespace-nowrap text-center">
                                                    <span class="text-xs rounded-full bg-primary-pastel px-2 py-0.5 text-primary-dark font-medium">
                                                        {{ $card->difficulty->arabicName() }}
                                                    </span>
                                                </td>
                                                <td class="whitespace-nowrap">
                                                    <div class="flex items-center gap-1">
                                                        <button
                                                            type="button"
                                                            wire:click="editCard({{ $card->id }})"
                                                            title="تعديل البطاقة"
                                                            class="p-1.5 rounded-md hover:bg-primary-pastel text-primary"
                                                        >
                                                            <span class="material-symbols-outlined text-lg">edit</span>
                                                        </button>
                                                        <button
                                                            type="button"
                                                            wire:click="deleteCard({{ $card->id }})"
                                                            x-on:click="if (!confirm('هل أنت متأكد من حذف هذه البطاقة؟')) $event.preventDefault();"
                                                            title="حذف البطاقة"
                                                            class="p-1.5 rounded-md hover:bg-red-100 text-red-600"
                                                        >
                                                            <span class="material-symbols-outlined text-lg">delete</span>
                                                        </button>
                                                    </div>
                                                    @error('delete')
                                                        <p class="text-danger text-xs mt-1">{{ $message }}</p>
                                                    @enderror
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @if (! $cardFormOpen)
                                <button
                                    type="button"
                                    wire:click="openCardForm"
                                    class="inline-flex items-center gap-1 rounded-md bg-primary px-4 py-2 text-sm font-medium text-white hover:opacity-90"
                                >
                                    <span class="material-symbols-outlined text-base">add</span>
                                    إضافة بطاقة مهمة
                                </button>
                            @endif
                        @endif
                        @if ($cardFormOpen)
                            <div
                                id="card-form-panel"
                                x-data
                                x-init="$nextTick(() => {
                                    window.scrollTo({ top: $el.getBoundingClientRect().top + window.scrollY - 24, behavior: 'smooth' });
                                    @if (! $editingCardId)
                                        document.getElementById('card_equipment')?.focus();
                                    @endif
                                })"
                                class="space-y-4 rounded-lg border border-line bg-primary-pastel/20 p-4"
                            >
                                @if ($editingCardId)
                                    <div class="flex items-center justify-between rounded-md bg-amber-50 border border-amber-200 px-3 py-2">
                                        <span class="inline-flex items-center gap-1 text-xs font-medium text-amber-700">
                                            <span class="material-symbols-outlined text-base">edit</span>
                                            جارٍ تعديل بطاقة موجودة
                                        </span>
                                        <button type="button" wire:click="cancelEditCard" class="text-xs text-muted hover:text-ink">إلغاء التعديل</button>
                                    </div>
                                @endif
                                <form wire:submit="{{ $editingCardId ? 'updateCard' : 'createCard' }}" class="space-y-4">
                                    <div>
                                        <x-input-label for="card_equipment" value="المعدات والأدوات والمستلزمات" />
                                        <textarea id="card_equipment" wire:model="equipment" rows="3" class="mt-1 block w-full rounded-md border-line bg-white shadow-sm focus:ring focus:ring-primary resize-y"></textarea>
                                        <p class="mt-1 text-xs text-muted">مثال: مطرقة طوب، إزميل، معدات حماية شخصية.</p>
                                        <x-input-error class="mt-2" :messages="$errors->get('equipment')" />
                                    </div>
                                    <div>
                                        <x-input-label for="card_scenario" value="الموقف" />
                                        <textarea id="card_scenario" wire:model="scenario" rows="2" class="mt-1 block w-full rounded-md border-line bg-white shadow-sm focus:ring focus:ring-primary resize-y"></textarea>
                                        <p class="mt-1 text-xs text-muted">وصف الموقف الذي سينفذه العامل، مثال: «إظهار عملية اختيار الأدوات لقطع الطوب».</p>
                                        <x-input-error class="mt-2" :messages="$errors->get('scenario')" />
                                    </div>
                                    <div>
                                        <x-input-label for="card_steps" value="الخطوات الرئيسية" />
                                        <textarea id="card_steps" wire:model="steps" rows="5" class="mt-1 block w-full rounded-md border-line bg-white shadow-sm focus:ring focus:ring-primary resize-y"></textarea>
                                        <p class="mt-1 text-xs text-muted">اكتب كل خطوة في سطر مستقل.</p>
                                        <x-input-error class="mt-2" :messages="$errors->get('steps')" />
                                    </div>
                                    <div>
                                        <x-input-label value="مستوى الصعوبة" />
                                        <div class="mt-2 flex flex-wrap gap-2">
                                            @foreach (\App\Enums\Difficulty::cases() as $option)
                                                <button
                                                    type="button"
                                                    wire:click="setDifficulty('{{ $option->value }}')"
                                                    @class(['rounded-full px-4 py-1.5 text-sm font-medium border transition', 'border-primary bg-primary text-white' => $difficulty === $option->value, 'border-line bg-white text-ink hover:border-primary hover:text-primary' => $difficulty !== $option->value])
                                                >
                                                    {{ $option->arabicName() }}
                                                </button>
                                            @endforeach
                                        </div>
                                        <x-input-error class="mt-2" :messages="$errors->get('difficulty')" />
                                    </div>
                                    <div class="flex items-center gap-3 pt-1">
                                        <x-primary-button wire:loading.attr="disabled">{{ $editingCardId ? 'حفظ التعديلات' : 'إضافة البطاقة' }}</x-primary-button>
                                        @if (! $editingCardId)
                                            <button type="button" wire:click="closeCardForm" class="text-sm text-muted hover:text-ink">تمت الإضافة؟ أغلق النموذج</button>
                                        @endif
                                    </div>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        @endif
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
                                                         wire:click="toggleCards({{ $profession->id }})"
                                                         class="@class(['inline-flex items-center gap-1 rounded-md px-2.5 py-1 text-xs font-medium transition', 'bg-primary text-white' => $cardProfessionId === $profession->id, 'bg-primary-pastel text-primary-dark hover:bg-primary/30' => $cardProfessionId !== $profession->id])"
                                                     >
                                                         <span class="material-symbols-outlined text-base">checklist</span>
                                                         بطاقات المهام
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
