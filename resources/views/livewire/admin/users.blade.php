
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-ink leading-tight">
            إدارة المستخدمين
        </h2>
    </x-slot>

    <div class="py-2 sm:py-4" dir="rtl">
        <div class="mx-auto max-w-6xl space-y-6">
            <div class="dga-card">
                <div class="dga-card-header flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">manage_accounts</span>
                    <h3 class="font-bold text-ink">قائمة المستخدمين</h3>
                </div>
                <div class="dga-card-body">
                    @if (count($users) === 0)
                        <p class="text-sm text-muted">لا يوجد مستخدمون حاليًا.</p>
                    @else
                        <div class="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0">
                            <table class="w-full dga-table">
                                <thead>
                                    <tr class="text-right">
                                        <th class="whitespace-nowrap">الاسم</th>
                                        <th class="whitespace-nowrap">البريد الإلكتروني</th>
                                        <th class="whitespace-nowrap">الدور</th>
                                        <th class="whitespace-nowrap">الفرع</th>
                                        <th class="whitespace-nowrap">تاريخ الإنشاء</th>
                                        <th class="whitespace-nowrap">إجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($users as $user)
                                        <tr class="hover:bg-primary-pastel/15">
                                            <td class="whitespace-nowrap font-medium text-ink">{{ $user['name'] }}</td>
                                            <td class="whitespace-nowrap text-muted">{{ $user['email'] }}</td>
                                            <td>
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-primary-pastel text-navy">
                                                    {{ $user['role'] ?? 'غير محدد' }}
                                                </span>
                                            </td>
                                            <td class="whitespace-nowrap">{{ $user['branch'] ?? '—' }}</td>
                                            <td class="whitespace-nowrap text-muted">{{ $user['created_at'] }}</td>
                                            <td class="whitespace-nowrap">
                                                <div class="flex items-center gap-1">
                                                    <button
                                                        type="button"
                                                        wire:click="edit({{ $user['id'] }})"
                                                        title="تعديل"
                                                        class="p-1.5 rounded-md hover:bg-primary-pastel text-primary"
                                                    >
                                                        <span class="material-symbols-outlined text-lg">edit</span>
                                                    </button>
                                                    @if ($user['id'] !== auth()->id())
                                                        <button
                                                            type="button"
                                                            wire:click="delete({{ $user['id'] }})"
                                                            x-on:click="if (!confirm('هل أنت متأكد من حذف هذا المستخدم؟')) $event.preventDefault();"
                                                            title="حذف"
                                                            class="p-1.5 rounded-md hover:bg-error/10 text-error"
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

            <div class="dga-card">
                <div class="dga-card-header flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">
                        {{ $editingId === null ? 'person_add' : 'edit' }}
                    </span>
                    <h3 class="font-bold text-ink">
                        {{ $editingId === null ? 'إنشاء مستخدم جديد' : 'تعديل المستخدم' }}
                    </h3>
                </div>
                <div class="dga-card-body text-ink">
                    <form wire:submit="{{ $editingId === null ? 'create' : 'update' }}" class="space-y-6">
                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <div>
                                <x-input-label for="user_name" value="الاسم" />
                                <x-text-input id="user_name" wire:model="name" type="text" class="mt-1 block w-full" />
                                <x-input-error class="mt-2" :messages="$errors->get('name')" />
                            </div>

                            <div>
                                <x-input-label for="user_email" value="البريد الإلكتروني" />
                                <x-text-input id="user_email" wire:model="email" type="email" class="mt-1 block w-full" />
                                <x-input-error class="mt-2" :messages="$errors->get('email')" />
                            </div>

                            <div>
                                <x-input-label for="user_role" value="الدور" />
                                <select id="user_role" wire:model="role" class="mt-1 block w-full">
                                    <option value="">— اختر الدور —</option>
                                    @foreach (self::roles() as $r)
                                        <option value="{{ $r['value'] }}">{{ $r['label'] }}</option>
                                    @endforeach
                                </select>
                                <x-input-error class="mt-2" :messages="$errors->get('role')" />
                            </div>

                            <div>
                                <x-input-label for="user_password" :value="$editingId === null ? 'كلمة المرور' : 'كلمة المرور الجديدة '" />
                                <x-text-input id="user_password" wire:model="password" type="password" class="mt-1 block w-full" />
                                @if ($editingId !== null)
                                    <p class="mt-1 text-xs text-muted">اتركها فارغة للاحتفاظ بكلمة المرور الحالية</p>
                                @endif
                                <x-input-error class="mt-2" :messages="$errors->get('password')" />
                            </div>

                            <div>
                                <x-input-label for="user_password_confirmation" :value="$editingId === null ? 'تأكيد كلمة المرور' : 'تأكيد كلمة المرور الجديدة'" />
                                <x-text-input id="user_password_confirmation" wire:model="password_confirmation" type="password" class="mt-1 block w-full" />
                                <x-input-error class="mt-2" :messages="$errors->get('password_confirmation')" />
                            </div>

                            <div>
                                <x-input-label for="user_branch" value="الفرع " />
                                <select id="user_branch" wire:model="branchId" class="mt-1 block w-full">
                                    <option value="">— بدون فرع —</option>
                                    @foreach ($branches as $branchOption)
                                        <option value="{{ $branchOption->id }}">{{ $branchOption->name }}</option>
                                    @endforeach
                                </select>
                                <x-input-error class="mt-2" :messages="$errors->get('branchId')" />
                            </div>
                        </div>

                        @if ($editingId !== null)
                            <p class="text-xs text-muted">جاري التعديل على: {{ $email }}</p>
                        @endif

                        <div class="flex items-center justify-end gap-2">
                            @if ($editingId !== null)
                                <button type="button" wire:click="cancelEdit" class="text-sm text-muted hover:text-ink">
                                    إلغاء
                                </button>
                            @endif
                            <x-primary-button>
                                {{ $editingId === null ? 'إنشاء المستخدم' : 'حفظ التعديلات' }}
                            </x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
