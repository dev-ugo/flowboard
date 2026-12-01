<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Activity;
use App\Entity\Task;
use App\Entity\User;
use App\Enum\ActivityType;
use App\Enum\TaskPriority;
use App\Enum\TaskStatus;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Records task history entries. Entries are persisted but not flushed:
 * callers flush them in the same unit of work as the modification itself.
 */
final readonly class ActivityLogger
{
    /** Task fields tracked in the activity history. */
    public const array TRACKED_FIELDS = ['title', 'description', 'status', 'priority', 'assignee', 'dueDate'];

    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function logTaskCreated(Task $task, ?User $actor): void
    {
        $this->entityManager->persist(new Activity($task, $actor, ActivityType::TASK_CREATED));
    }

    public function logCommentAdded(Task $task, ?User $actor): void
    {
        $this->entityManager->persist(new Activity($task, $actor, ActivityType::COMMENT_ADDED));
    }

    /**
     * Compares the managed task with its original persisted state and logs one entry per changed tracked field.
     *
     * @return int Number of logged changes
     */
    public function logTaskChanges(Task $task, ?User $actor): int
    {
        $unitOfWork = $this->entityManager->getUnitOfWork();
        $originalData = $unitOfWork->getOriginalEntityData($task);
        if ($originalData === []) {
            return 0;
        }

        $currentData = [
            'title' => $task->getTitle(),
            'description' => $task->getDescription(),
            'status' => $task->getStatus(),
            'priority' => $task->getPriority(),
            'assignee' => $task->getAssignee(),
            'dueDate' => $task->getDueDate(),
        ];

        $logged = 0;
        foreach (self::TRACKED_FIELDS as $field) {
            $oldValue = $this->format($originalData[$field] ?? null);
            $newValue = $this->format($currentData[$field]);

            if ($oldValue === $newValue) {
                continue;
            }

            // Descriptions can be long: only record that the field changed
            if ($field === 'description') {
                $oldValue = null;
                $newValue = null;
            }

            $this->entityManager->persist(new Activity($task, $actor, ActivityType::TASK_UPDATED, $field, $oldValue, $newValue));
            ++$logged;
        }

        return $logged;
    }

    private function format(mixed $value): ?string
    {
        return match (true) {
            $value === null => null,
            $value instanceof TaskStatus, $value instanceof TaskPriority => $value->label(),
            $value instanceof User => $value->getFullName(),
            $value instanceof \DateTimeInterface => $value->format('Y-m-d'),
            is_string($value) => $value,
            default => null,
        };
    }
}
