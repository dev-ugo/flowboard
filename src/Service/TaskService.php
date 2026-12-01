<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Project;
use App\Entity\Task;
use App\Entity\User;
use App\Enum\TaskStatus;
use App\Repository\MembershipRepository;
use Doctrine\ORM\EntityManagerInterface;

final readonly class TaskService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private MembershipRepository $membershipRepository,
        private ActivityLogger $activityLogger,
    ) {
    }

    public function createTask(Task $task, Project $project, ?User $actor = null): Task
    {
        $this->assertProjectModifiable($project);
        $this->assertValidAssignee($task->getAssignee(), $project);

        $task->setProject($project);
        $task->touch();

        $this->entityManager->persist($task);
        $this->activityLogger->logTaskCreated($task, $actor);
        $this->entityManager->flush();

        return $task;
    }

    public function updateTask(Task $task, ?User $actor = null): void
    {
        $project = $task->getProject();
        $this->assertProjectModifiable($project);
        $this->assertValidAssignee($task->getAssignee(), $project);

        if ($this->activityLogger->logTaskChanges($task, $actor) > 0) {
            $task->touch();
        }
        $this->entityManager->flush();
    }

    public function updateStatus(Task $task, TaskStatus $status, ?User $actor = null): void
    {
        $this->assertProjectModifiable($task->getProject());

        if ($task->getStatus() === $status) {
            return;
        }

        $task->setStatus($status);
        $this->activityLogger->logTaskChanges($task, $actor);
        $task->touch();
        $this->entityManager->flush();
    }

    public function deleteTask(Task $task): void
    {
        $this->assertProjectModifiable($task->getProject());

        $this->entityManager->remove($task);
        $this->entityManager->flush();
    }

    private function assertProjectModifiable(Project $project): void
    {
        if ($project->isArchived()) {
            throw new \DomainException('Archived projects cannot be modified until restored.');
        }
    }

    private function assertValidAssignee(?User $assignee, Project $project): void
    {
        if ($assignee === null) {
            return;
        }

        if (!$this->membershipRepository->isMember($assignee, $project->getWorkspace())) {
            throw new \DomainException('Tasks can only be assigned to members of the corresponding workspace.');
        }
    }
}
