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
            self::OWNER => 'bg-blue-50 text-blue-800 ring-blue-600/25',
            self::MANAGER => 'bg-teal-50 text-teal-800 ring-teal-600/25',
            self::MEMBER => 'bg-slate-100 text-slate-700 ring-slate-500/25',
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
