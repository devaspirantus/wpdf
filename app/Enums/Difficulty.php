<?php

namespace App\Enums;

enum Difficulty: string
{
    case easy = 'easy';
    case medium = 'medium';
    case hard = 'hard';

    public function arabicName(): string
    {
        return match ($this) {
            self::easy => 'سهل',
            self::medium => 'متوسط',
            self::hard => 'صعب',
        };
    }
}
