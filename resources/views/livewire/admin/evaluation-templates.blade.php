<div class="py-2 sm:py-4" dir="rtl">
    <div class="mx-auto max-w-6xl space-y-6">
        <h2 class="font-semibold text-xl text-ink leading-tight">إنشاء نماذج الاختبار</h2>

        @if ($flash !== '')
            <div class="rounded-md bg-success/10 border border-success/25 p-3 text-success text-sm" role="status">
                {{ $flash }}
            </div>
        @endif

        <div class="dga-card">
            <div class="dga-card-header">
                <h3 class="font-bold text-ink">النماذج المتاحة</h3>
            </div>
            <div class="dga-card-body">
                @foreach ($templates as $template)
                    <div class="border-b border-line py-3 last:border-0">
                        <h4 class="font-semibold text-ink">{{ $template->name }}</h4>
                        <p class="mt-1 text-sm text-muted">
                            المهن: {{ implode('، ', $professionNames->get($template->id, [])) }}
                            <span class="mx-1">·</span>
                            عدد المعايير: {{ collect($template->criteria)->sum(fn ($section) => count($section['criteria'])) }}
                        </p>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="dga-card">
            <div class="dga-card-header">
                <h3 class="font-bold text-ink">إضافة نموذج تقييم عملي</h3>
            </div>
            <div class="dga-card-body text-ink">
                <form wire:submit="create" class="space-y-6">
                    <div>
                        <x-input-label for="template_name" value="اسم النموذج" />
                        <x-text-input id="template_name" wire:model="name" type="text" class="mt-1 block w-full" />
                        <x-input-error class="mt-2" :messages="$errors->get('name')" />
                    </div>

                    <fieldset>
                        <legend class="text-sm font-medium text-ink">المهن المرتبطة بالنموذج</legend>
                        <div class="mt-2 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($availableProfessions as $profession)
                                <label wire:key="profession-{{ $loop->index }}" class="flex items-center gap-2">
                                    <input type="checkbox" wire:model="professions" value="{{ $profession }}" />
                                    <span class="text-sm">{{ $profession }}</span>
                                </label>
                            @endforeach
                        </div>
                        <x-input-error class="mt-2" :messages="$errors->get('professions')" />
                        <x-input-error class="mt-2" :messages="$errors->get('professions.0')" />
                    </fieldset>

                    <div class="space-y-4">
                        <div class="flex items-center justify-between gap-3">
                            <h4 class="font-semibold text-ink">أقسام ومعايير التقييم</h4>
                            <button type="button" wire:click="addSection" class="text-sm font-medium text-primary">
                                إضافة قسم
                            </button>
                        </div>
                        <x-input-error class="mt-2" :messages="$errors->get('sections')" />

                        @foreach ($sections as $sectionIndex => $section)
                            <fieldset wire:key="section-{{ $sectionIndex }}" class="rounded-md border border-line p-4">
                                <div class="flex items-end gap-3">
                                    <div class="flex-1">
                                        <x-input-label for="section-title-{{ $sectionIndex }}" value="اسم القسم" />
                                        <x-text-input
                                            id="section-title-{{ $sectionIndex }}"
                                            wire:model="sections.{{ $sectionIndex }}.title"
                                            type="text"
                                            class="mt-1 block w-full"
                                        />
                                        <x-input-error class="mt-2" :messages="$errors->get('sections.'.$sectionIndex.'.title')" />
                                    </div>
                                    @if (count($sections) > 1)
                                        <button type="button" wire:click="removeSection({{ $sectionIndex }})" class="text-sm text-danger">
                                            حذف القسم
                                        </button>
                                    @endif
                                </div>

                                <ol class="mt-4 space-y-3">
                                    @foreach ($section['criteria'] as $criterionIndex => $criterion)
                                        <li wire:key="criterion-{{ $sectionIndex }}-{{ $criterionIndex }}" class="flex items-start gap-3">
                                            <div class="flex-1">
                                                <x-input-label for="criterion-{{ $sectionIndex }}-{{ $criterionIndex }}" value="نص المعيار" />
                                                <x-text-input
                                                    id="criterion-{{ $sectionIndex }}-{{ $criterionIndex }}"
                                                    wire:model="sections.{{ $sectionIndex }}.criteria.{{ $criterionIndex }}"
                                                    type="text"
                                                    class="mt-1 block w-full"
                                                />
                                                <x-input-error class="mt-2" :messages="$errors->get('sections.'.$sectionIndex.'.criteria.'.$criterionIndex)" />
                                            </div>
                                            @if (count($section['criteria']) > 1)
                                                <button type="button" wire:click="removeCriterion({{ $sectionIndex }}, {{ $criterionIndex }})" class="mt-7 text-sm text-danger">
                                                    حذف
                                                </button>
                                            @endif
                                        </li>
                                    @endforeach
                                </ol>
                                <button type="button" wire:click="addCriterion({{ $sectionIndex }})" class="mt-3 text-sm font-medium text-primary">
                                    إضافة معيار
                                </button>
                            </fieldset>
                        @endforeach

                        <p class="text-xs text-muted">يدعم النموذج حتى 4 أقسام و13 معياراً كحد أقصى لضمان عرضه كاملاً في PDF من صفحتين.</p>
                    </div>

                    <div class="flex justify-end">
                        <x-primary-button>حفظ النموذج</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
