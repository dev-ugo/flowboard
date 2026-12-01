<?php

declare(strict_types=1);

namespace App\Enum;

enum TaskStatus: string
{
    case BACKLOG = 'backlog';
    case TODO = 'todo';
    case IN_PROGRESS = 'in_progress';
    case IN_REVIEW = 'in_review';
    case DONE = 'done';

    public function label(): string
    {
        return match ($this) {
            self::BACKLOG => 'Backlog',
            self::TODO => 'To Do',
            self::IN_PROGRESS => 'In Progress',
            self::IN_REVIEW => 'In Review',
            self::DONE => 'Done',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::BACKLOG => 'bg-slate-100 text-slate-700 ring-slate-500/25',
            self::TODO => 'bg-sky-50 text-sky-800 ring-sky-600/25',
            self::IN_PROGRESS => 'bg-amber-50 text-amber-800 ring-amber-600/25',
            self::IN_REVIEW => 'bg-violet-50 text-violet-800 ring-violet-600/25',
            self::DONE => 'bg-emerald-50 text-emerald-800 ring-emerald-600/25',
        };
    }
}
