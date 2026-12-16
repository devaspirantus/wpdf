<?php

namespace App\Enums;

enum Role: string
{
    case reception = 'reception';
    case theory = 'theory';
    case practical = 'practical';
    case review = 'review';
    case admin = 'admin';
    case auditor = 'auditor';

    public function label(): string
    {
        return match ($this) {
            self::reception => 'الاستقبال',
            self::theory => 'المعمل النظري',
            self::practical => 'المعمل العملي',
            self::review => 'رفع البيانات',
            self::admin => 'الإدارة',
            self::auditor => 'مدقق النظام',
        };
    }

    /**
     * Roles that may open any case in any station (admin for full control,
     * auditor strictly read-only — callers must block their mutations).
     */
    public function allowsAllStations(): bool
    {
        return match ($this) {
            self::admin, self::auditor => true,
            default => false,
        };
    }

    /**
     * Route name the user lands on after login. Theory and practical labs
     * land on the dashboard (which shows their pending queue).
     */
    public function landRoute(): ?string
    {
        return match ($this) {
            self::reception => 'dashboard',
            self::theory => 'dashboard',
            self::practical => 'dashboard',
            self::review => 'review',
            self::admin => 'admin.users',
            self::auditor => 'dashboard',
        };
    }
}
