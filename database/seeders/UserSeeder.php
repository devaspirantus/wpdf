<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * بيانات الدخول الافتراضية لكل المستخدمين
     */
    private const DEFAULT_PASSWORD = 'password';

    /**
     * قائمة المستخدمين الافتراضيين
     */
    private function getUsers(): array
    {
        return [

            // 2. موظف الاستقبال
            [
                'name' => 'موظف الاستقبال',
                'email' => 'reception@wpdf.test',
                'role' => Role::reception,
                'description' => 'يستقبل العمال ويصوّر مستنداتهم',
            ],

            // 3. موظف المعمل النظري
            [
                'name' => 'موظف المعمل النظري',
                'email' => 'theory@wpdf.test',
                'role' => Role::theory,
                'description' => 'يصوّر العامل في المعمل النظري',
            ],

            // 4. مقيّم المعمل العملي
            [
                'name' => 'مقيّم المعمل العملي',
                'email' => 'practical@wpdf.test',
                'role' => Role::practical,
                'description' => 'يقيّم العامل ويوقّع النموذج',
            ],

            // 5. موظف رفع البيانات
            [
                'name' => 'موظف رفع البيانات',
                'email' => 'review@wpdf.test',
                'role' => Role::review,
                'description' => 'يراجع الملفات ويولّد الـ PDF',
            ],

            // 6. مدقق النظام
            [
                'name' => 'مدقق النظام',
                'email' => 'auditor@wpdf.test',
                'role' => Role::auditor,
                'description' => 'يفحص جميع الملفات والمحطات فقط للاطلاع',
            ],

        ];
    }

    public function run(): void
    {
        $this->command->info('🌱 جاري إنشاء المستخدمين الافتراضيين...');

        foreach ($this->getUsers() as $userData) {
            $user = User::updateOrCreate(
                ['email' => $userData['email']],
                [
                    'name' => $userData['name'],
                    'password' => Hash::make(self::DEFAULT_PASSWORD),
                    'role' => $userData['role'],
                    'email_verified_at' => now(),
                ]
            );

            $this->command->line(sprintf(
                '  ✅ <info>%s</info> | <comment>%s</comment> | الدور: %s',
                $userData['name'],
                $userData['email'],
                $userData['role']->value ?? $userData['role']
            ));
        }

        $this->command->newLine();
        $this->command->info('✅ تم إنشاء جميع المستخدمين بنجاح!');
        $this->command->newLine();
        $this->command->warn('🔑 كلمة المرور الافتراضية لكل المستخدمين: '.self::DEFAULT_PASSWORD);
        $this->command->newLine();
    }
}
