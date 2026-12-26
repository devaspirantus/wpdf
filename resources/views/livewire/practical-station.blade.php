<x-slot name="header">
        <h2 class="font-semibold text-xl text-ink leading-tight">
            {{ __('المختبر العملي') }}
        </h2>
    </x-slot>

    <div class="py-12" dir="rtl">
        <script>
            window.signaturePad = () => ({
                drawing: false,
                ctx: null,
                last: null,

                coordinates(e) {
                    const canvas = this.$refs.canvas;
                    const rect = canvas.getBoundingClientRect();
                    return {
                        x: (e.clientX - rect.left) * (canvas.width / rect.width),
                        y: (e.clientY - rect.top) * (canvas.height / rect.height),
                    };
                },

                start(e) {
                    const canvas = this.$refs.canvas;
                    if (! this.ctx) {
                        this.ctx = canvas.getContext('2d');
                    }
                    this.drawing = true;
                    canvas.setPointerCapture(e.pointerId);
                    this.last = this.coordinates(e);
                },

                move(e) {
                    if (! this.drawing || ! this.ctx) {
                        return;
                    }
                    const point = this.coordinates(e);
                    this.ctx.strokeStyle = '#1F2937';
                    this.ctx.lineWidth = 2;
                    this.ctx.lineCap = 'round';
                    this.ctx.beginPath();
                    this.ctx.moveTo(this.last.x, this.last.y);
                    this.ctx.lineTo(point.x, point.y);
                    this.ctx.stroke();
                    this.last = point;
                },

                end() {
                    if (! this.drawing) {
                        return;
                    }
                    this.drawing = false;
                    this.commit();
                },

                clear() {
                    const canvas = this.$refs.canvas;
                    canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);
                    this.$refs.input.value = '';
                    this.$refs.input.dispatchEvent(new Event('input'));
                },

                commit() {
                    this.$refs.input.value = this.$refs.canvas.toDataURL('image/png');
                    this.$refs.input.dispatchEvent(new Event('input'));
                },
            });
        </script>

        <div class="max-w-xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <div class="flex items-center gap-4">
                <a
                    href="{{ route('dashboard') }}"
                    class="text-sm text-primary-dark hover:text-ink"
                >
                    &larr; رجوع للوحة التحكم
                </a>
            </div>

            <div class="dga-card">
                <div class="dga-card-body">
                    <h3 class="font-semibold text-ink mb-3">بيانات العامل</h3>
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        <div>
                            <dt class="text-muted">الاسم</dt>
                            <dd class="mt-1 font-medium text-ink">{{ $case->full_name }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted">المهنة</dt>
                            <dd class="mt-1 font-medium text-ink">{{ $case->occupation }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted">رقم الجواز</dt>
                            <dd class="mt-1 font-medium text-ink">{{ $case->passport_number }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted">رقم التذكرة</dt>
                            <dd class="mt-1 font-medium text-ink">{{ $case->ticket_number }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted">الحالة الحالية</dt>
                            <dd class="mt-1 font-medium text-ink">{{ $case->status->arabicName() }}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            @if (auth()->user()?->role !== \App\Enums\Role::auditor)
                <livewire:camera-capture
                    :case-id="$case->id"
                    :station="\App\Enums\Station::practical"
                    type="practical_photo"
                    label="صورة الاختبار العملي"
                />
            @else
                @if ($practicalPhoto !== null)
                    <div class="dga-card">
                        <div class="dga-card-body">
                            <h3 class="font-semibold text-ink mb-3">صورة الاختبار العملي</h3>
                            <img
                                src="{{ route('documents.show', $practicalPhoto) }}"
                                alt="صورة الاختبار العملي"
                                class="w-full max-w-md border border-line rounded-md bg-white"
                            >
                        </div>
                    </div>
                @else
                    <div class="dga-card p-4 text-sm text-muted">لم يتم التقاط صورة الاختبار العملي بعد.</div>
                @endif
            @endif

            <div class="dga-card">
                <div class="dga-card-body">
                    <h3 class="font-semibold text-ink mb-1">بطاقات المهام المرجعية</h3>

                    @if (! $hasProfessionTaskCards)
                        <p class="text-sm text-muted mt-3">لا توجد بطاقات مرجعية لهذه المهنة.</p>
                    @else
                        @php $isAuditor = auth()->user()?->role === \App\Enums\Role::auditor; @endphp
                        <p class="text-sm text-muted mb-4">
                            @if ($isAuditor)
                                بطاقات مهنة العامل — للاطلاع فقط.
                            @else
                                اختر بطاقة المهمة المرجعية التي نُفِّذت لهذا العامل (اختيار واحد).
                            @endif
                        </p>
                        <div class="space-y-3">
                            @foreach ($availableTaskCards as $card)
                                @php $isSelected = ((int) $this->selectedTaskCardId === (int) $card->id); @endphp
                                <div
                                    @class([
                                        'rounded-md border p-3 cursor-pointer transition-colors' => ! $isAuditor,
                                        'border-primary bg-primary-pastel/40' => $isSelected && ! $isAuditor,
                                        'border-line' => ! $isSelected && ! $isAuditor,
                                        'border-line cursor-default' => $isAuditor,
                                    ])
                                    @if (! $isAuditor)
                                        wire:click="selectTaskCard({{ $card->id }})"
                                    @endif
                                >
                                    <div class="flex items-start gap-3">
                                        @if (! $isAuditor)
                                            <span @class(['material-symbols-outlined mt-0.5', 'text-primary-dark' => $isSelected, 'text-muted' => ! $isSelected])>
                                                {{ $isSelected ? 'radio_button_checked' : 'radio_button_unchecked' }}
                                            </span>
                                        @endif
                                        <div class="flex-1 space-y-2 text-sm">
                                            <div class="flex items-center gap-2">
                                                <p class="font-medium text-ink flex-1">{{ $card->scenario }}</p>
                                                <span class="text-xs rounded-full bg-primary-pastel px-2 py-0.5 text-primary-dark font-medium">
                                                    {{ $card->difficulty->arabicName() }}
                                                </span>
                                            </div>
                                            <div>
                                                <p class="text-xs text-muted mb-1">المعدات والأدوات والمستلزمات</p>
                                                <p class="text-ink whitespace-pre-line">{{ $card->equipment }}</p>
                                            </div>
                                            <div>
                                                <p class="text-xs text-muted mb-1">الخطوات الرئيسية</p>
                                                <p class="text-ink whitespace-pre-line">{{ $card->steps }}</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        @if (! $isAuditor && $this->selectedTaskCardId === null)
                            @error('task_card_id')
                                <p class="mt-2 text-sm text-danger">{{ $message }}</p>
                            @enderror
                        @endif
                    @endif
                    </div>
                </div>
            </div>

            <div class="dga-card">
                <div class="dga-card-body">
                    <h3 class="font-semibold text-ink mb-4">نموذج التقييم العملي</h3>

                    @if (auth()->user()?->role !== \App\Enums\Role::auditor && empty($evaluationTemplateId))
                        <div class="mb-6">
                            <label for="evaluation_template_id" class="block text-sm font-medium text-muted mb-1">
                                نموذج التقييم
                            </label>
                            <select
                                id="evaluation_template_id"
                                wire:model="evaluationTemplateId"
                                wire:change="selectTemplate"
                                class="mt-1 block w-full rounded-md border-line shadow-sm focus:ring focus:ring-primary"
                            >
                                <option value="">— النموذج الافتراضي —</option>
                                @foreach ($availableTemplates as $template)
                                    <option value="{{ $template->id }}">{{ $template->name }}</option>
                                @endforeach
                            </select>
                            @if ($availableTemplates->isEmpty())
                                <p class="mt-2 text-sm text-danger">لا يوجد نموذج مرتبط بهذه المهنة، سيتم استخدام النموذج الافتراضي.</p>
                            @endif
                        </div>
                    @else
                        <p class="mb-4 text-sm text-muted">النموذج المحدد: <span class="font-semibold text-ink">{{ $templateName }}</span></p>
                    @endif

                    @if (auth()->user()?->role === \App\Enums\Role::auditor && $case->evaluation === null)
                        <div class="rounded-md bg-info/10 border border-info/25 p-4 text-navy text-sm">
                            <p class="font-semibold">لم يُحفظ نموذج التقييم بعد.</p>
                        </div>
                    @endif

                    @if ($isSigned)
                        <div class="rounded-md bg-success/10 border border-success/25 p-4 text-success text-sm">
                            <p class="font-semibold">تم توقيع النموذج من المقيّم والعامل — النموذج مقفل</p>
                            <p class="mt-1">توقيت التوقيع: {{ $signedAt }}</p>
                            <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <p class="text-xs text-muted mb-1">توقيع المقيّم</p>
                                    <img src="{{ $evaluatorSignature }}" alt="توقيع المقيّم" class="w-full h-24 border border-line rounded-md bg-white">
                                </div>
                                <div>
                                    <p class="text-xs text-muted mb-1">توقيع العامل</p>
                                    <img src="{{ $workerSignature }}" alt="توقيع العامل" class="w-full h-24 border border-line rounded-md bg-white">
                                </div>
                            </div>
                        </div>
                    @else
                        @if ($evaluationSaved)
                            <div class="rounded-md bg-success/10 border border-success/25 p-3 text-success text-sm mb-4">
                                تم حفظ التقييم بنجاح
                            </div>
                        @endif

                        @if (auth()->user()?->role === \App\Enums\Role::auditor)
                            @if ($case->evaluation !== null)
                                @php $evaluation = $case->evaluation; @endphp
                                @foreach ($sections as $sectionTitle => $criteria)
                                    <fieldset class="mb-4">
                                        <legend class="font-semibold text-ink mb-2">{{ $sectionTitle }}</legend>
                                        <ol class="divide-y divide-line">
                                            @foreach ($criteria as $key => $criterionText)
                                                @php $score = $evaluation->scores[$key] ?? null; @endphp
                                                <li class="py-3">
                                                    <div class="flex items-start justify-between gap-4">
                                                        <p class="text-sm text-muted">
                                                            <span class="font-medium text-ink">{{ $key }}. </span>
                                                            {{ $criterionText }}
                                                        </p>
                                                        <span class="shrink-0 font-semibold text-sm text-ink whitespace-nowrap">
                                                            {{ $score === null ? '— لم يتم التقييم —' : (($scale[$score] ?? null).' ('.$score.')') }}
                                                        </span>
                                                    </div>
                                                </li>
                                            @endforeach
                                        </ol>
                                    </fieldset>
                                @endforeach
                                <div class="rounded-md bg-warning/10 border border-warning/25 p-4 text-navy text-sm">
                                    <p class="font-semibold">النموذج محفوظ لكنه غير موقّع بعد.</p>
                                </div>
                            @else
                                <div class="rounded-md bg-info/10 border border-info/25 p-4 text-navy text-sm">
                                    <p class="font-semibold">لم يُحفظ نموذج التقييم بعد.</p>
                                </div>
                            @endif
                        @endif

                    <form wire:submit="saveEvaluation" class="space-y-6" @class(['hidden' => auth()->user()?->role === \App\Enums\Role::auditor])>
                        @if ($case->evaluation === null)
                            <div class="rounded-md bg-info/10 border border-info/25 p-4 text-navy text-sm">
                                <p class="font-semibold">لم يتم حفظ التقييم بعد.</p>
                            </div>
                        @endif

                        <p class="text-sm text-muted mb-2">يجب تقييم جميع المعايير (اختيار درجة من 0 إلى 5) قبل حفظ النموذج.</p>

                        @if ($unrated)
                            <div class="rounded-md bg-danger/10 border border-danger/25 p-4 text-danger text-sm">
                                <p class="font-semibold mb-2">الرجاء تقييم المعايير التالية قبل الحفظ:</p>
                                <ul class="space-y-1">
                                    @foreach ($unrated as $unratedKey => $unratedText)
                                        <li>
                                            <span class="font-medium">{{ $unratedKey }}. </span>
                                            {{ $unratedText }}
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @foreach ($sections as $sectionTitle => $criteria)
                            <fieldset>
                                <legend class="font-semibold text-ink mb-2">{{ $sectionTitle }}</legend>
                                <ol class="divide-y divide-line">
                                    @foreach ($criteria as $key => $criterionText)
                                        <li class="py-3">
                                            <div class="flex items-start justify-between gap-4">
                                                <p class="text-sm text-muted">
                                                    <span class="font-medium text-ink">{{ $key }}. </span>
                                                    {{ $criterionText }}
                                                </p>
                                                @error("scores.{$key}")
                                                    <p class="text-danger text-sm">{{ $message }}</p>
                                                @enderror
                                                <select
                                                    wire:model="scores.{{ $key }}"
                                                    class="shrink-0 rounded-md border-line text-sm shadow-sm focus:ring focus:ring-primary"
                                                >
                                                    <option value="" disabled selected>— لم يتم التقييم —</option>
                                                    @foreach ($scale as $value => $label)
                                                        <option value="{{ $value }}">{{ $label }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </li>
                                    @endforeach
                                </ol>
                            </fieldset>
                        @endforeach

                        <div class="flex items-center justify-end">
                            <div class="text-end">
                                <x-primary-button type="submit">
                                    حفظ التقييم
                                </x-primary-button>
                            </div>
                        </div>
                    </form>

                    @if ($case->evaluation && auth()->user()?->role !== \App\Enums\Role::auditor)
                        <div class="mt-8 border-t border-line pt-6 space-y-4">
                            <h4 class="font-semibold text-ink">التوقيع على النموذج</h4>
                            <p class="text-sm text-muted">يرجى من المقيّم والعامل التوقيع على النموذج لإقفاله.</p>

                            @include('livewire.partials.signature-pad', [
                                'name' => 'evaluatorSignature',
                                'error_key' => 'evaluator_signature',
                                'label' => 'توقيع المقيّم',
                            ])

                            @include('livewire.partials.signature-pad', [
                                'name' => 'workerSignature',
                                'error_key' => 'worker_signature',
                                'label' => 'توقيع العامل',
                            ])

                            <div class="flex items-center justify-end">
                                <x-primary-button wire:click="signEvaluation">
                                    توقيع النموذج وإقفاله
                                </x-primary-button>
                            </div>
                        </div>
                    @endif
                    @endif
                </div>
            </div>

            <div class="dga-card p-4">
                <h3 class="font-semibold text-ink mb-3">متطلبات استكمال المحطة</h3>
                <ul class="space-y-2 text-sm">
                    @foreach ($requirements as $requirement)
                        @if (in_array($requirement['label'], $photoRetakingLabels, true))
                            <li class="flex items-center gap-2 text-warning">
                                <span>⏳</span>
                                <span>{{ $requirement['label'] }} — قم بالتقاط صورة جديدة</span>
                            </li>
                        @else
                            <li class="flex items-center gap-2 {{ $requirement['met'] ? 'text-success' : 'text-muted' }}">
                                <span>{{ $requirement['met'] ? '✓' : '○' }}</span>
                                <span>{{ $requirement['label'] }}</span>
                            </li>
                        @endif
                    @endforeach
                </ul>
            </div>

            @if ($advanceError)
                <div class="rounded-md bg-danger/10 border border-danger/25 p-4 text-danger text-sm">
                    <p class="font-semibold">{{ $advanceError }}</p>
                    @if (count($missingRequirements) > 0)
                        <ul class="mt-2 list-disc pr-5">
                            @foreach ($missingRequirements as $missing)
                                <li>{{ $missing }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endif

            @if ($advancedTo)
                <div class="rounded-md bg-success/10 border border-success/25 p-4 text-success text-sm">
                    تم إرسال الملف إلى محطة المراجعة بنجاح
                </div>
            @endif

            @if ($isReturned)
                <div class="rounded-md bg-warning/10 border border-warning/40 p-4 text-navy text-sm">
                    <p class="font-semibold">تم إرجاع هذا الملف من محطة المراجعة</p>
                    @if ($returnNote)
                        <p class="mt-2">ملاحظة الإرجاع: {{ $returnNote }}</p>
                    @endif
                    @if (auth()->user()?->role !== \App\Enums\Role::auditor)
                        <div class="mt-3 flex items-center justify-end">
                            <x-primary-button wire:click="resubmit" :disabled="$hasMissing || ! empty($retakingPhotoTypes)">
                                {{ __('إرجاع إلى رفع البيانات') }}
                            </x-primary-button>
                        </div>
                    @endif
                </div>
            @elseif (! $advancedTo && auth()->user()?->role !== \App\Enums\Role::auditor)
                <div class="flex items-center justify-end">
                    <x-primary-button wire:click="advance" :disabled="$hasMissing || ! empty($retakingPhotoTypes)">
                        {{ __('المحطة التالية') }}
                    </x-primary-button>
                </div>
            @endif

            <x-station-summary
                :currentStation="\App\Enums\Station::practical"
                :case="$case"
                :retakingLabels="$photoRetakingLabels"
            />
        </div>
    </div>

