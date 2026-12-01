<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\ActivityType;
use App\Repository\ActivityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Immutable history record of an important task modification.
 */
#[ORM\Entity(repositoryClass: ActivityRepository::class)]
#[ORM\Table(name: 'activity')]
class Activity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Task $task;

    /** Null when the action was not performed by a user or the account has been deleted. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $actor;

    #[ORM\Column(length: 30, enumType: ActivityType::class)]
    private ActivityType $type;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $field;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $oldValue;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $newValue;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        Task $task,
        ?User $actor,
        ActivityType $type,
        ?string $field = null,
        ?string $oldValue = null,
        ?string $newValue = null,
    ) {
        $this->task = $task;
        $this->actor = $actor;
        $this->type = $type;
        $this->field = $field;
        $this->oldValue = self::truncate($oldValue);
        $this->newValue = self::truncate($newValue);
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTask(): Task
    {
        return $this->task;
    }

    public function getActor(): ?User
    {
        return $this->actor;
    }

    public function getType(): ActivityType
    {
        return $this->type;
    }

    public function getField(): ?string
    {
        return $this->field;
    }

    public function getOldValue(): ?string
    {
        return $this->oldValue;
    }

    public function getNewValue(): ?string
    {
        return $this->newValue;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    private static function truncate(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return mb_strlen($value) > 255 ? mb_substr($value, 0, 252).'...' : $value;
    }
}
