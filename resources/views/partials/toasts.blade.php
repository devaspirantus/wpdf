@php
    $__status = session('status');
    $__statusMessages = [
        'password-updated' => 'تم تحديث كلمة المرور بنجاح.',
        'profile-updated' => 'تم تحديث الملف الشخصي بنجاح.',
        'verification-link-sent' => 'تم إرسال رابط تحقق جديد إلى بريدك الإلكتروني.',
    ];
@endphp
<div
    x-data="{
        toasts: [],
        _timers: {},
        init() {
            const __status = @json($__status ?? null, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE);
            const mapped = @json($__statusMessages, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE);
            window.__toastPush = (message, type) => this.push(message, type);

            if (__status) {
                this.push(mapped[__status] || __status, 'success');
            }

            if (window.Livewire) {
                Livewire.on('toast', ({ message, type } = {}) => {
                    if (message) this.push(message, type || 'success');
                });
            }
        },
        push(message, type = 'success') {
            const id = Date.now() + '-' + Math.random().toString(16).slice(2);
            this.toasts.push({ id, message, type });
            this._timers[id] = setTimeout(() => this.remove(id), 30000);
        },
        remove(id) {
            clearTimeout(this._timers[id]);
            delete this._timers[id];
            this.toasts = this.toasts.filter(t => t.id !== id);
        },
        icon(type) {
            return type === 'error' ? 'error' : type === 'info' ? 'info' : 'check_circle';
        },
        styles(type) {
            if (type === 'error') return 'border-error/30 bg-error-container text-on-error-container';
            if (type === 'info') return 'border-secondary/30 bg-secondary-container/50 text-on-secondary-container';
            return 'border-primary/25 bg-primary-pastel/50 text-on-primary-fixed';
        }
    }"
    class="pointer-events-none fixed bottom-4 start-4 z-50 flex w-[calc(100%-2rem)] max-w-sm flex-col gap-2"
    dir="rtl"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            :class="styles(toast.type)"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="translate-y-2 opacity-0"
            x-transition:enter-end="translate-y-0 opacity-100"
            class="pointer-events-auto flex items-start gap-2 rounded-lg border p-3 shadow-lg"
            role="alert"
        >
            <span class="material-symbols-outlined mt-0.5" x-text="icon(toast.type)"></span>
            <p class="flex-1 text-sm leading-5" x-text="toast.message"></p>
            <button
                type="button"
                @click="remove(toast.id)"
                class="shrink-0 rounded p-0.5 opacity-60 transition hover:opacity-100"
                aria-label="إغلاق"
            >
                <span class="material-symbols-outlined text-lg">close</span>
            </button>
        </div>
    </template>
</div>
