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
                            <x-input-label for="profession_branch" value="الفرع" />
                            <select id="profession_branch" wire:model="branchId" class="mt-1 block w-full">
                                <option value="">— اختر الفرع —</option>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                                @endforeach
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('branchId')" />
                        </div>
                    </div>
                    <p class="text-sm text-muted">تُربط المهنة الجديدة بنموذج التقييم الافتراضي تلقائياً.</p>
                    <x-primary-button
                        :disabled="$branchId === null"
                        wire:loading.attr="disabled"
                    >إضافة المهنة</x-primary-button>
                </form>
            </div>
        </div>
        <div class="dga-card">
            <div class="dga-card-header"><h3 class="font-bold text-ink">المهن المتاحة</h3></div>
            <div class="dga-card-body">
                <ul class="space-y-2">
                    @foreach ($professions as $profession)
                        <li wire:key="profession-{{ $profession->id }}" class="flex items-center justify-between gap-3">
                            <span>{{ $profession->name }}</span>
                            <span class="text-sm text-muted">{{ $profession->branch?->name ?? '—' }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</div>
