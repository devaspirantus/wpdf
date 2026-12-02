
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-ink leading-tight">
            قائمة حالات العمال
        </h2>
    </x-slot>

    <div class="py-2 sm:py-4" dir="rtl">
        <div class="mx-auto max-w-6xl space-y-6">
            @if ($flash !== '')
                <div class="rounded-md bg-success/10 border border-success/25 p-3 text-success text-sm" role="status">
                    {{ $flash }}
                </div>
            @endif

            <div class="dga-card">
                <div class="dga-card-header flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">group</span>
                    <h3 class="font-bold text-ink">حالات العمال</h3>
                </div>
                <div class="dga-card-body">
                    @if (count($cases) === 0)
                        <p class="text-sm text-muted">لا توجد حالات عمال حاليًا.</p>
                    @else
                        <div class="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0">
                            <table class="w-full dga-table">
                                <thead>
                                    <tr class="text-right">
                                        <th class="whitespace-nowrap">اسم العامل</th>
                                        <th class="whitespace-nowrap">المهنة</th>
                                        <th class="whitespace-nowrap">رقم الجواز</th>
                                        <th class="whitespace-nowrap">رقم التذكرة</th>
                                        <th class="whitespace-nowrap">الحالة</th>
                                        <th class="whitespace-nowrap">تاريخ الإنشاء</th>
                                        <th class="whitespace-nowrap">إجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($cases as $case)
                                        <tr class="hover:bg-primary-pastel/15">
                                            <td class="whitespace-nowrap font-medium text-ink">{{ $case['full_name'] }}</td>
                                            <td class="whitespace-nowrap">{{ $case['occupation'] }}</td>
                                            <td class="whitespace-nowrap">{{ $case['passport_number'] }}</td>
                                            <td class="whitespace-nowrap">{{ $case['ticket_number'] }}</td>
                                            <td>
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-primary-pastel text-navy">
                                                    {{ $case['status'] }}
                                                </span>
                                            </td>
                                            <td class="whitespace-nowrap text-muted">{{ $case['created_at'] }}</td>
                                            <td class="whitespace-nowrap">
                                                <button
                                                    type="button"
                                                    wire:click="edit({{ $case['id'] }})"
                                                    title="تعديل"
                                                    class="p-1.5 rounded-md hover:bg-primary-pastel text-primary"
                                                >
                                                    <span class="material-symbols-outlined text-lg">edit</span>
                                                </button>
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
                        {{ $editingId === null ? 'person_add' : 'edit' }}
                    </span>
                    <h3 class="font-bold text-ink">
                        {{ $editingId === null ? 'إنشاء حالة عامل جديدة' : 'تعديل حالة العامل' }}
                    </h3>
                </div>
                <div class="dga-card-body text-ink">
                    <form wire:submit="{{ $editingId === null ? 'create' : 'update' }}" class="space-y-6">
                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            <div>
                                <x-input-label for="case_full_name" value="اسم العامل" />
                                <x-text-input id="case_full_name" wire:model="fullName" type="text" class="mt-1 block w-full" />
                                <x-input-error class="mt-2" :messages="$errors->get('fullName')" />
                            </div>

                            <div>
                                <x-input-label for="case_occupation" value="المهنة" />
                                <select id="case_occupation" wire:model.live="occupation" class="mt-1 block w-full" @disabled($editingId !== null && ! $canChangeTemplate)>
                                    <option value="">— اختر المهنة —</option>
                                    @foreach (\App\Livewire\Reception\WorkerCases::occupations() as $occupation)
                                        <option value="{{ $occupation }}">{{ $occupation }}</option>
                                    @endforeach
                                </select>
                                <x-input-error class="mt-2" :messages="$errors->get('occupation')" />
                            </div>

                            @if ($hasPractical)
                                <div>
                                    <x-input-label for="case_evaluation_template_id" value="نموذج التقييم العملي" />
                                    <select
                                        id="case_evaluation_template_id"
                                        wire:model="evaluationTemplateId"
                                        class="mt-1 block w-full"
                                        @disabled(($editingId !== null && ! $canChangeTemplate) || $occupation === '' || $evaluationTemplates->isEmpty())
                                    >
                                        <option value="">— اختر النموذج المناسب للمهنة —</option>
                                        @foreach ($evaluationTemplates as $template)
                                            <option value="{{ $template->id }}">{{ $template->name }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error class="mt-2" :messages="$errors->get('evaluationTemplateId')" />
                                    @if ($occupation !== '' && $evaluationTemplates->isEmpty())
                                        <p class="mt-2 text-sm text-danger">لا يوجد نموذج مرتبط بهذه المهنة. يرجى التواصل مع الإدارة.</p>
                                    @endif
                                    @if ($editingId !== null && ! $canChangeTemplate)
                                        <p class="mt-1 text-xs text-muted">تم قفل المهنة ونموذج التقييم بعد مغادرة الاستقبال.</p>
                                    @endif
                                </div>
                            @endif

                            <div>
                                <x-input-label for="case_passport_number" value="رقم الجواز" />
                                <x-text-input id="case_passport_number" wire:model="passportNumber" type="text" class="mt-1 block w-full" />
                                <x-input-error class="mt-2" :messages="$errors->get('passportNumber')" />
                            </div>

                            <div>
                                <x-input-label for="case_ticket_number" value="رقم التذكرة" />
                                <x-text-input id="case_ticket_number" wire:model="ticketNumber" type="text" class="mt-1 block w-full" />
                                <x-input-error class="mt-2" :messages="$errors->get('ticketNumber')" />
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2">
                            @if ($editingId !== null)
                                <button type="button" wire:click="cancelEdit" class="text-sm text-muted hover:text-ink">
                                    إلغاء
                                </button>
                            @endif
                            <x-primary-button>
                                {{ $editingId === null ? 'إنشاء الحالة' : 'حفظ التعديلات' }}
                            </x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
