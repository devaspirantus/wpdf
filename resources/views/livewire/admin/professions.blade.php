<div dir="rtl" class="py-2 sm:py-4">
    <x-slot name="header"><h2 class="font-semibold text-xl text-ink">إدارة المهن</h2></x-slot>
    <div class="mx-auto max-w-6xl space-y-6">
        <div class="dga-card">
            <div class="dga-card-header"><h3 class="font-bold text-ink">إضافة مهنة</h3></div>
            <div class="dga-card-body">
                <form wire:submit="create" class="space-y-4">
                    <div>
                        <x-input-label for="profession_name" value="اسم المهنة" />
                        <x-text-input id="profession_name" wire:model="name" type="text" class="mt-1 block w-full" />
                        <x-input-error class="mt-2" :messages="$errors->get('name')" />
                    </div>
                    <p class="text-sm text-muted">تُربط المهنة الجديدة بنموذج التقييم الافتراضي تلقائياً.</p>
                    <x-primary-button>إضافة المهنة</x-primary-button>
                </form>
            </div>
        </div>
        <div class="dga-card">
            <div class="dga-card-header"><h3 class="font-bold text-ink">المهن المتاحة</h3></div>
            <div class="dga-card-body">
                <ul class="space-y-2">
                    @foreach ($professions as $profession)
                        <li wire:key="profession-{{ $profession->id }}">{{ $profession->name }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</div>
