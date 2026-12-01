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
    ) {
    }

    public function createTask(Task $task, Project $project): Task
    {
        $this->assertProjectModifiable($project);
        $this->assertValidAssignee($task->getAssignee(), $project);

        $task->setProject($project);
        $task->touch();

        $this->entityManager->persist($task);
        $this->entityManager->flush();

        return $task;
    }

    public function updateTask(Task $task): void
    {
        $project = $task->getProject();
        $this->assertProjectModifiable($project);
        $this->assertValidAssignee($task->getAssignee(), $project);

        $task->touch();
        $this->entityManager->flush();
    }

    public function updateStatus(Task $task, TaskStatus $status): void
    {
        $this->assertProjectModifiable($task->getProject());

        $task->setStatus($status);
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
