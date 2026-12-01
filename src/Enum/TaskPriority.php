<?php

declare(strict_types=1);

namespace App\Enum;

enum TaskPriority: string
{
    case LOW = 'low';
    case MEDIUM = 'medium';
    case HIGH = 'high';
    case URGENT = 'urgent';

    public function label(): string
    {
        return match ($this) {
            self::LOW => 'Low',
            self::MEDIUM => 'Medium',
            self::HIGH => 'High',
            self::URGENT => 'Urgent',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::LOW => 'bg-slate-100 text-slate-700 ring-slate-500/25',
            self::MEDIUM => 'bg-blue-50 text-blue-800 ring-blue-600/25',
            self::HIGH => 'bg-orange-50 text-orange-800 ring-orange-600/25',
            self::URGENT => 'bg-red-50 text-red-800 ring-red-600/25',
        };
    }
}
