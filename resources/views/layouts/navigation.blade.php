@php
    $roleLabel = match (auth()->user()->role?->value) {
        'reception' => 'موظف الاستقبال',
        'theory' => 'موظف المختبر النظري',
        'practical' => 'موظف المختبر العملي',
        'review' => 'موظف المراجعة',
        'admin' => 'مدير النظام',
        'auditor' => 'مدقق النظام',
        default => 'موظف',
    };
@endphp
<aside
    x-bind:class="sidebarOpen ? 'translate-x-0' : 'translate-x-full'"
    class="fixed bottom-0 right-0 top-0 z-40 flex w-[18rem] max-w-[86vw] flex-col border-l border-outline-variant bg-surface-container-lowest shadow-xl transition-transform duration-200 lg:w-72 lg:translate-x-0 lg:shadow-none"
>
    <!-- Brand -->
    <div class="flex h-16 items-center gap-3 border-b border-outline-variant px-4">
        <button
            type="button"
            class="flex h-10 w-10 items-center justify-center rounded-full text-on-surface hover:bg-surface-container-high lg:hidden"
            @click="sidebarOpen = false"
            aria-label="إغلاق القائمة"
        >
            <span class="material-symbols-outlined">close</span>
        </button>
        <x-application-logo class="h-9 w-9 fill-current text-primary" />
        <div class="min-w-0">
            <div class="truncate text-sm font-bold text-on-surface">منصة اختبارات العمالة</div>
        </div>
    </div>

    <!-- Main navigation -->
    <nav class="flex-1 space-y-1 overflow-y-auto p-3">
        <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" icon="dashboard">
            لوحة التحكم
        </x-nav-link>
        <x-nav-link :href="route('case.search')" :active="request()->routeIs('case.search')" icon="search">
            بحث
        </x-nav-link>
        @if(in_array(auth()->user()->role?->value, ['review', 'admin', 'auditor'], true))
            <x-nav-link :href="route('review')" :active="request()->routeIs('review')" icon="fact_check">
                محطة المراجعة
            </x-nav-link>
        @endif
        @if(auth()->user()->role?->value === 'admin')
            <x-nav-link :href="route('admin.users')" :active="request()->routeIs('admin.users')" icon="manage_accounts">
                إدارة المستخدمين
            </x-nav-link>
            <x-nav-link :href="route('admin.branches')" :active="request()->routeIs('admin.branches')" icon="storefront">
                إدارة الفروع
            </x-nav-link>
            <x-nav-link :href="route('admin.lab-types')" :active="request()->routeIs('admin.lab-types')" icon="science">
                أنواع المختبر
            </x-nav-link>
            <x-nav-link :href="route('admin.projects')" :active="request()->routeIs('admin.projects')" icon="construction">
                إدارة المشاريع
            </x-nav-link>
            <x-nav-link :href="route('admin.evaluation-templates')" :active="request()->routeIs('admin.evaluation-templates')" icon="fact_check">
                إنشاء نماذج الاختبار
            </x-nav-link>
            <x-nav-link :href="route('admin.professions')" :active="request()->routeIs('admin.professions')" icon="work">
                إدارة المهن
            </x-nav-link>
            <x-nav-link :href="route('admin.pdfs')" :active="request()->routeIs('admin.pdfs')" icon="picture_as_pdf">
                ملفات PDF المولّدة
            </x-nav-link>
            <x-nav-link :href="route('admin.cases')" :active="request()->routeIs('admin.cases')" icon="delete_forever">
                حذف ملفات العمال
            </x-nav-link>
        @endif
    </nav>

    <!-- User -->
    <div class="border-t border-outline-variant p-3">
        <div class="flex items-center gap-3 rounded-xl bg-surface-container px-3 py-2.5">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary text-on-primary">
                <span class="material-symbols-outlined text-[22px]">person</span>
            </span>
            <div class="min-w-0 flex-1">
                <div class="truncate text-sm font-bold text-on-surface">{{ Auth::user()->name }}</div>
                <div class="truncate text-xs text-on-surface-variant">
                    {{ $roleLabel }}
                    @if (auth()->user()->branch !== null) · {{ auth()->user()->branch->name }} @endif
                </div>
            </div>
        </div>

        <form method="POST" action="{{ route('logout') }}" class="mt-2">
            @csrf
            <button type="submit" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-error transition hover:bg-error-container/40 focus:outline-none">
                <span class="material-symbols-outlined text-[22px]">logout</span>
                تسجيل الخروج
            </button>
        </form>
    </div>
</aside>
