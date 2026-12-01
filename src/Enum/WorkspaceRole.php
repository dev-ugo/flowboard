<?php

declare(strict_types=1);

namespace App\Enum;

enum WorkspaceRole: string
{
    case OWNER = 'owner';
    case MANAGER = 'manager';
    case MEMBER = 'member';

    public function label(): string
    {
        return match ($this) {
            self::OWNER => 'Owner',
            self::MANAGER => 'Manager',
            self::MEMBER => 'Member',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::OWNER => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
            self::MANAGER => 'bg-sky-50 text-sky-700 ring-sky-600/20',
            self::MEMBER => 'bg-slate-100 text-slate-700 ring-slate-500/20',
        };
    }

    public function isOwner(): bool
    {
        return $this === self::OWNER;
    }

    public function canManageProjects(): bool
    {
        return $this === self::OWNER || $this === self::MANAGER;
    }

    public function canManageMembers(): bool
    {
        return $this === self::OWNER || $this === self::MANAGER;
    }
}
