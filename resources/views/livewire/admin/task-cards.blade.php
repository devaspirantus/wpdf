<div dir="rtl" class="py-2 sm:py-4">
    <x-slot name="header"><h2 class="font-semibold text-xl text-ink">بطاقات المهام العملية</h2></x-slot>
    <div class="mx-auto max-w-6xl space-y-6">
        @if ($editingId === null)
            <div class="dga-card">
                <div class="dga-card-header"><h3 class="font-bold text-ink">إضافة بطاقة مهمة</h3></div>
                <div class="dga-card-body">
                    <form wire:submit="create" class="space-y-4">
                        <div>
                            <x-input-label for="card_equipment" value="المعدات والأدوات والمستلزمات" />
                            <textarea id="card_equipment" wire:model="equipment" rows="3" class="mt-1 block w-full rounded-md border-line shadow-sm focus:ring focus:ring-primary"></textarea>
                            <x-input-error class="mt-2" :messages="$errors->get('equipment')" />
                        </div>
                        <div>
                            <x-input-label for="card_scenario" value="الموقف" />
                            <textarea id="card_scenario" wire:model="scenario" rows="2" class="mt-1 block w-full rounded-md border-line shadow-sm focus:ring focus:ring-primary"></textarea>
                            <x-input-error class="mt-2" :messages="$errors->get('scenario')" />
                        </div>
                        <div>
                            <x-input-label for="card_steps" value="الخطوات الرئيسية" />
                            <textarea id="card_steps" wire:model="steps" rows="4" class="mt-1 block w-full rounded-md border-line shadow-sm focus:ring focus:ring-primary"></textarea>
                            <x-input-error class="mt-2" :messages="$errors->get('steps')" />
                        </div>
                        <div>
                            <x-input-label for="card_difficulty" value="مستوى الصعوبة" />
                            <select id="card_difficulty" wire:model="difficulty" class="mt-1 block w-full rounded-md border-line shadow-sm focus:ring focus:ring-primary">
                                <option value="easy">سهل</option>
                                <option value="medium">متوسط</option>
                                <option value="hard">صعب</option>
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('difficulty')" />
                        </div>
                        <div>
                            <x-input-label value="المهن المرتبطة بالبطاقة" />
                            <div class="mt-2 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                                @foreach ($availableProfessions as $profession)
                                    <label class="flex items-center gap-2">
                                        <input type="checkbox" wire:model="professions" value="{{ $profession }}" class="rounded" />
                                        <span class="text-sm">{{ $profession }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <x-input-error class="mt-2" :messages="$errors->get('professions')" />
                        </div>
                        <x-primary-button wire:loading.attr="disabled">إضافة البطاقة</x-primary-button>
                    </form>
                </div>
            </div>
        @else
            <div class="dga-card">
                <div class="dga-card-header"><h3 class="font-bold text-ink">تعديل بطاقة مهمة</h3></div>
                <div class="dga-card-body">
                    <form wire:submit="update" class="space-y-4">
                        <div>
                            <x-input-label for="edit_card_equipment" value="المعدات والأدوات والمستلزمات" />
                            <textarea id="edit_card_equipment" wire:model="equipment" rows="3" class="mt-1 block w-full rounded-md border-line shadow-sm focus:ring focus:ring-primary"></textarea>
                            <x-input-error class="mt-2" :messages="$errors->get('equipment')" />
                        </div>
                        <div>
                            <x-input-label for="edit_card_scenario" value="الموقف" />
                            <textarea id="edit_card_scenario" wire:model="scenario" rows="2" class="mt-1 block w-full rounded-md border-line shadow-sm focus:ring focus:ring-primary"></textarea>
                            <x-input-error class="mt-2" :messages="$errors->get('scenario')" />
                        </div>
                        <div>
                            <x-input-label for="edit_card_steps" value="الخطوات الرئيسية" />
                            <textarea id="edit_card_steps" wire:model="steps" rows="4" class="mt-1 block w-full rounded-md border-line shadow-sm focus:ring focus:ring-primary"></textarea>
                            <x-input-error class="mt-2" :messages="$errors->get('steps')" />
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <x-input-label for="edit_card_difficulty" value="مستوى الصعوبة" />
                                <select id="edit_card_difficulty" wire:model="difficulty" class="mt-1 block w-full rounded-md border-line shadow-sm focus:ring focus:ring-primary">
                                    <option value="easy">سهل</option>
                                    <option value="medium">متوسط</option>
                                    <option value="hard">صعب</option>
                                </select>
                                <x-input-error class="mt-2" :messages="$errors->get('difficulty')" />
                            </div>
                        </div>
                        <div>
                            <x-input-label value="المهن المرتبطة بالبطاقة" />
                            <div class="mt-2 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                                @foreach ($availableProfessions as $profession)
                                    <label class="flex items-center gap-2">
                                        <input type="checkbox" wire:model="professions" value="{{ $profession }}" class="rounded" />
                                        <span class="text-sm">{{ $profession }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <x-input-error class="mt-2" :messages="$errors->get('professions')" />
                        </div>
                        <div class="flex items-center gap-3">
                            <x-primary-button wire:loading.attr="disabled">حفظ التعديلات</x-primary-button>
                            <button type="button" wire:click="cancelEdit" class="text-sm text-muted hover:text-ink">إلغاء</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        <div class="dga-card">
            <div class="dga-card-header"><h3 class="font-bold text-ink">البطاقات المتاحة</h3></div>
            <div class="dga-card-body">
                @if ($cards->isEmpty())
                    <p class="text-sm text-muted">لا توجد بطاقات مهام حاليًا.</p>
                @endif
                @if ($cards->isNotEmpty())
                    <div class="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0">
                        <table class="w-full dga-table">
                            <thead>
                                <tr class="text-right">
                                    <th class="whitespace-nowrap">الموقف</th>
                                    <th class="whitespace-nowrap">مستوى الصعوبة</th>
                                    <th class="whitespace-nowrap">المهن المرتبطة</th>
                                    <th class="whitespace-nowrap">إجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($cards as $card)
                                    <tr wire:key="task-card-{{ $card->id }}" class="hover:bg-primary-pastel/15">
                                        <td class="max-w-xs">
                                            <p class="line-clamp-2 text-ink">{{ $card->scenario }}</p>
                                        </td>
                                        <td class="whitespace-nowrap text-center">
                                            <span class="text-xs rounded-full bg-primary-pastel px-2 py-0.5 text-primary-dark font-medium">
                                                {{ $card->difficulty->arabicName() }}
                                            </span>
                                        </td>
                                        <td class="whitespace-nowrap">
                                            {{ implode('، ', $professionNames->get($card->id, [])) ?: '—' }}
                                        </td>
                                        <td class="whitespace-nowrap">
                                            <div class="flex items-center gap-1">
                                                <button
                                                    type="button"
                                                    wire:click="edit({{ $card->id }})"
                                                    title="تعديل البطاقة"
                                                    class="p-1.5 rounded-md hover:bg-primary-pastel text-primary"
                                                >
                                                    <span class="material-symbols-outlined text-lg">edit</span>
                                                </button>
                                                <button
                                                    type="button"
                                                    wire:click="delete({{ $card->id }})"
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
                @endif
            </div>
        </div>
    </div>
</div>
