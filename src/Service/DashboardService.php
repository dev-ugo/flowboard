<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Project;
use App\Entity\Task;
use App\Entity\User;
use App\Entity\Workspace;
use App\Repository\ProjectRepository;
use App\Repository\TaskRepository;

final readonly class DashboardService
{
    public const int UPCOMING_DAYS = 7;

    public function __construct(
        private ProjectRepository $projectRepository,
        private TaskRepository $taskRepository,
    ) {
    }

    /**
     * @return array{
     *     activeProjects: list<array{project: Project, totalTasks: int, completedTasks: int, progress: int}>,
     *     assignedTasks: list<Task>,
     *     upcomingTasks: list<Task>,
     *     overdueTasks: list<Task>,
     *     upcomingDays: int,
     * }
     */
    public function getOverview(User $user, Workspace $workspace, ?\DateTimeImmutable $today = null): array
    {
        $today = ($today ?? new \DateTimeImmutable())->setTime(0, 0);

        $activeProjects = array_values(array_filter(
            $this->projectRepository->findByWorkspaceWithProgress($workspace),
            static fn (array $summary): bool => !$summary['project']->isArchived(),
        ));

        return [
            'activeProjects' => $activeProjects,
            'assignedTasks' => $this->taskRepository->findOpenAssignedInWorkspace($user, $workspace),
            'upcomingTasks' => $this->taskRepository->findUpcomingInWorkspace(
                $workspace,
                $today,
                $today->modify(sprintf('+%d days', self::UPCOMING_DAYS)),
            ),
            'overdueTasks' => $this->taskRepository->findOverdueInWorkspace($workspace, $today),
            'upcomingDays' => self::UPCOMING_DAYS,
        ];
    }
}
