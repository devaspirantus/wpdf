<<<<<<< HEAD
<x-slot name="header">
    <h2 class="font-bold text-xl text-ink leading-tight">
        {{ __('لوحة التحكم') }}
    </h2>
</x-slot>

<div class="mx-auto max-w-7xl space-y-6" dir="rtl">
    <section class="relative overflow-hidden rounded-2xl bg-navy px-5 py-6 text-white shadow-sm sm:px-8 sm:py-8">
        <div class="absolute left-0 top-0 h-full w-1/2 bg-gradient-to-r from-transparent to-primary/25"></div>
        <div class="relative">
            <p class="text-sm text-white/70">مرحباً بعودتك</p>
            <h3 class="mt-1 text-2xl font-bold sm:text-3xl">{{ auth()->user()->name }}</h3>
            <div class="mt-4 flex flex-wrap items-center gap-3">
                <span class="dga-badge bg-white/10 text-white">
                    <span class="material-symbols-outlined me-1 text-lg">badge</span>
                    {{ auth()->user()->role?->label() ?? __('غير محدد') }}
                </span>
                @if (filled(auth()->user()->branch))
                    <span class="dga-badge bg-white/10 text-white">
                        <span class="material-symbols-outlined me-1 text-lg">location_on</span>
                        {{ auth()->user()->branch }}
                    </span>
                @endif
            </div>
        </div>
    </section>

    @if ($isAdmin)
        <section class="grid gap-4 sm:grid-cols-2">
            <a href="{{ route('admin.users') }}" class="dga-card flex items-center gap-3 p-5 text-ink transition hover:bg-primary-pastel/20">
                <span class="material-symbols-outlined text-primary">manage_accounts</span>
                <span class="font-semibold">إدارة المستخدمين</span>
            </a>
            <a href="{{ route('admin.evaluation-templates') }}" class="dga-card flex items-center gap-3 p-5 text-ink transition hover:bg-primary-pastel/20">
                <span class="material-symbols-outlined text-primary">fact_check</span>
                <span class="font-semibold">نماذج التقييم</span>
            </a>
        </section>
    @endif

    @if ($canCreateCase)
        <section id="worker-case-form" class="dga-card scroll-mt-24">
            <div class="dga-card-header flex items-center gap-2">
                <span class="material-symbols-outlined text-primary">{{ $editingId === null ? 'person_add' : 'edit' }}</span>
                <h3 class="font-bold text-ink">{{ $editingId === null ? 'إنشاء اختبار عامل جديد' : 'تعديل ملف العامل' }}</h3>
            </div>
            <div class="dga-card-body">
                @if ($successMessage)
                    <div class="mb-4 rounded-md border border-success/25 bg-success/10 p-3 text-sm text-success" role="status">
                        {{ $successMessage }}
                    </div>
                @endif

                <form wire:submit="{{ $editingId === null ? 'create' : 'updateCase' }}" class="space-y-5">
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div>
                            <x-input-label for="dashboard_full_name" value="اسم العامل" />
                            <x-text-input id="dashboard_full_name" wire:model="fullName" type="text" class="mt-1 block w-full" />
                            <x-input-error class="mt-2" :messages="$errors->get('fullName')" />
                        </div>

                        <div>
                            <x-input-label for="dashboard_occupation" value="المهنة" />
                            <select
                                id="dashboard_occupation"
                                wire:model.live="occupation"
                                class="mt-1 block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                @disabled(! $canChangeTemplate)
                            >
                                <option value="">— اختر المهنة —</option>
                                @foreach ($professions as $profession)
                                    <option value="{{ $profession }}">{{ $profession }}</option>
                                @endforeach
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('occupation')" />
                        </div>

                        @if ($hasPractical)
                            <div>
                                <x-input-label for="dashboard_evaluation_template_id" value="نموذج التقييم العملي" />
                                <select
                                    id="dashboard_evaluation_template_id"
                                    wire:model="evaluationTemplateId"
                                    class="mt-1 block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                    @disabled(! $canChangeTemplate || $occupation === '' || $evaluationTemplates->isEmpty())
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
                            </div>
                        @endif
                        @if (! $canChangeTemplate)
                            <p class="text-xs text-muted">تم قفل المهنة ونموذج التقييم بعد مغادرة الاستقبال.</p>
                        @endif

                        <div>
                            <x-input-label for="dashboard_passport_number" value="رقم الجواز" />
                            <x-text-input id="dashboard_passport_number" wire:model="passportNumber" type="text" class="mt-1 block w-full" />
                            <x-input-error class="mt-2" :messages="$errors->get('passportNumber')" />
                        </div>

                        <div>
                            <x-input-label for="dashboard_ticket_number" value="رقم التذكرة" />
                            <x-text-input id="dashboard_ticket_number" wire:model="ticketNumber" type="text" class="mt-1 block w-full" />
                            <x-input-error class="mt-2" :messages="$errors->get('ticketNumber')" />
                        </div>
                    </div>

                    <div>
                        <x-input-label value="محطات الاختبار" />
                        <p class="mt-1 text-xs text-muted">{{ $editingId === null ? 'حدّد المحطات التي يمرّ بها العامل (محطة واحدة على الأقل)' : 'لا يمكن تعديل محطات الاختبار من هذه الشاشة.' }}</p>
                        <div class="mt-2 flex flex-wrap gap-4">
                            <label class="flex cursor-pointer select-none items-center gap-2">
                                <input
                                    type="checkbox"
                                    wire:model="hasTheory"
                                    @disabled($editingId !== null)
                                    class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                />
                                <span class="text-sm text-ink">المختبر النظري</span>
                            </label>
                            <label class="flex cursor-pointer select-none items-center gap-2">
                                <input
                                    type="checkbox"
                                    wire:model.live="hasPractical"
                                    @disabled($editingId !== null)
                                    class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                />
                                <span class="text-sm text-ink">المختبر العملي</span>
                            </label>
                        </div>
                        <x-input-error class="mt-2" :messages="$errors->get('hasTheory')" />
                    </div>

                    <div class="flex justify-end gap-3">
                        @if ($editingId !== null)
                            <button type="button" wire:click="cancelEdit" class="text-sm text-muted hover:text-ink">إلغاء</button>
                        @endif
                        <x-primary-button>
                            {{ $editingId === null ? 'إنشاء الملف' : 'حفظ التعديلات' }}
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </section>
    @endif

    <section class="dga-card">
        <div class="dga-card-header flex items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-primary">folder_open</span>
                <h3 class="font-bold text-ink">حالات العمال</h3>
            </div>
            <span class="text-sm text-muted">إجمالي الحالات: {{ $cases->total() }}</span>
        </div>
        <div class="dga-card-body">
            @if ($cases->isEmpty())
                <p class="text-sm text-muted">لا توجد حالات عمال حالياً.</p>
            @else
                <div class="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0">
                    <table class="w-full min-w-[42rem] dga-table">
                        <thead>
                            <tr class="text-right">
                                <th>رقم التذكرة</th>
                                <th>اسم العامل</th>
                                <th>المهنة</th>
                                <th>الحالة</th>
                                <th>تاريخ الإنشاء</th>
                                <th class="text-left">الإجراء</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cases as $case)
                                <tr wire:key="worker-case-{{ $case->id }}">
                                    <td class="whitespace-nowrap">{{ $case->ticket_number }}</td>
                                    <td>{{ $case->full_name }}</td>
                                    <td>{{ $case->occupation }}</td>
                                    <td>
                                        <span>{{ $case->status->arabicName() }}</span>
                                        @if ($case->status === \App\Enums\CaseStatus::returned)
                                            <span class="mt-1 inline-flex rounded bg-warning/20 px-2 py-0.5 text-xs font-medium text-navy">
                                                مُرجع من رفع البيانات
                                            </span>
                                            @if ($this->isReturnedToCurrentStation($case) && $case->latestReturn)
                                                <p class="mt-1 text-xs text-muted">ملاحظة الإرجاع: {{ $case->latestReturn->note }}</p>
                                                <p class="mt-0.5 text-xs text-muted">بواسطة: {{ $case->latestReturn->returnedBy?->name }}</p>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap">{{ $case->created_at?->format('d/m/Y') }}</td>
                                    <td class="text-left">
                                        @if ($stationUrl = $this->stationUrlFor($case))
                                            <a href="{{ $stationUrl }}" class="dga-btn-primary min-h-10 px-4 py-2">
                                                فتح المحطة
                                            </a>
                                        @elseif (! $canCreateCase)
                                            <span class="text-sm text-muted">—</span>
                                        @endif
                                        @if ($canCreateCase)
                                            <button
                                                type="button"
                                                wire:click="editCase({{ $case->id }})"
                                                x-on:click="document.getElementById('worker-case-form').scrollIntoView({ behavior: 'smooth' })"
                                                class="dga-btn min-h-10 px-4 py-2 text-primary hover:bg-primary-pastel"
                                            >
                                                تعديل
                                            </button>
                                        @endif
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
    </section>
</div>
=======
@php
    $station = match (auth()->user()->role?->value) {
        'reception' => null,
        'theory' => ['route' => route('theory'), 'label' => 'بدء الاختبار النظري'],
        'practical' => null,
        'review' => ['route' => route('review'), 'label' => 'محطة المراجعة'],
        default => null,
    };
@endphp
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-xl text-ink leading-tight">
            {{ __('لوحة التحكم') }}
        </h2>
    </x-slot>

    <div class="mx-auto max-w-6xl space-y-6">
        <section class="relative overflow-hidden rounded-2xl bg-navy px-5 py-6 text-white shadow-sm sm:px-8 sm:py-8">
            <div class="absolute left-0 top-0 h-full w-1/2 bg-gradient-to-r from-transparent to-primary/25"></div>
            <div class="relative">
                <p class="text-sm text-white/70">مرحباً بعودتك</p>
                <h3 class="mt-1 text-2xl font-bold sm:text-3xl">{{ auth()->user()->name }}</h3>
                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <span class="dga-badge bg-white/10 text-white">
                        <span class="material-symbols-outlined me-1 text-lg">badge</span>
                        {{ auth()->user()->role?->label() ?? __('غير محدد') }}
                    </span>
                    @if (filled(auth()->user()->branch))
                        <span class="dga-badge bg-white/10 text-white">
                            <span class="material-symbols-outlined me-1 text-lg">location_on</span>
                            {{ auth()->user()->branch }}
                        </span>
                    @endif
                    @if($station)
                        <a href="{{ $station['route'] }}" class="dga-btn bg-white text-navy hover:bg-primary-pastel">
                            {{ __($station['label']) }}
                            <span class="material-symbols-outlined text-lg">arrow_back</span>
                        </a>
                    @elseif (! in_array(auth()->user()->role?->value, ['theory', 'practical', 'reception', 'admin'], true))
                        <p class="text-sm font-semibold text-warning">{{ __('لم يتم تحديد محطة لمستخدمك بعد. تواصل مع الإدارة.') }}</p>
                    @endif
                </div>
            </div>
        </section>

        @if (auth()->user()->role?->value === 'theory')
            <livewire:theory-pending-cases />
        @elseif (auth()->user()->role?->value === 'practical')
            <livewire:practical-pending-cases />
        @elseif (auth()->user()->role?->value === 'reception')
            <livewire:reception.dashboard-cases />
        @endif
    </div>
</x-app-layout>
>>>>>>> origin/master
