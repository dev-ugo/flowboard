<?php

declare(strict_types=1);

namespace App\Filter;

use App\Enum\TaskPriority;
use App\Enum\TaskStatus;
use Symfony\Component\HttpFoundation\InputBag;

/**
 * Task list criteria built from untrusted query parameters: invalid values are ignored.
 */
final readonly class TaskFilter
{
    public const string UNASSIGNED = 'none';

    public function __construct(
        public ?TaskStatus $status = null,
        public ?TaskPriority $priority = null,
        public ?int $assigneeId = null,
        public bool $unassigned = false,
    ) {
    }

    /**
     * @param InputBag<string> $query
     */
    public static function fromQuery(InputBag $query): self
    {
        $assignee = self::scalarString($query, 'assignee');
        $assigneeId = null;
        $unassigned = false;

        if ($assignee === self::UNASSIGNED) {
            $unassigned = true;
        } elseif ($assignee !== '' && ctype_digit($assignee) && strlen($assignee) <= 10) {
            $assigneeId = (int) $assignee;
        }

        return new self(
            TaskStatus::tryFrom(self::scalarString($query, 'status')),
            TaskPriority::tryFrom(self::scalarString($query, 'priority')),
            $assigneeId,
            $unassigned,
        );
    }

    public function isActive(): bool
    {
        return $this->status !== null || $this->priority !== null || $this->assigneeId !== null || $this->unassigned;
    }

    /**
     * Query parameters representing this filter, used to preserve it across links.
     *
     * @return array<string, string>
     */
    public function toQuery(): array
    {
        return array_filter([
            'status' => $this->status?->value,
            'priority' => $this->priority?->value,
            'assignee' => $this->unassigned ? self::UNASSIGNED : ($this->assigneeId !== null ? (string) $this->assigneeId : null),
        ], static fn (?string $value): bool => $value !== null);
    }

    /**
     * @param InputBag<string> $query
     */
    private static function scalarString(InputBag $query, string $key): string
    {
        $value = $query->all()[$key] ?? '';

        return is_string($value) ? trim($value) : '';
    }
}
