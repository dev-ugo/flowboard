<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Project;
use App\Entity\Task;
use App\Entity\User;
use App\Entity\Workspace;
use App\Enum\TaskStatus;
use App\Filter\TaskFilter;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Task>
 */
class TaskRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Task::class);
    }

    /**
     * @return list<Task>
     */
    public function findByProject(Project $project, ?TaskFilter $filter = null): array
    {
        $queryBuilder = $this->createQueryBuilder('t')
            ->leftJoin('t.assignee', 'a')
            ->addSelect('a')
            ->andWhere('t.project = :project')
            ->setParameter('project', $project)
            ->orderBy('t.createdAt', 'DESC');

        if ($filter?->status !== null) {
            $queryBuilder->andWhere('t.status = :status')->setParameter('status', $filter->status);
        }

        if ($filter?->priority !== null) {
            $queryBuilder->andWhere('t.priority = :priority')->setParameter('priority', $filter->priority);
        }

        if ($filter?->unassigned === true) {
            $queryBuilder->andWhere('t.assignee IS NULL');
        } elseif ($filter?->assigneeId !== null) {
            $queryBuilder->andWhere('a.id = :assigneeId')->setParameter('assigneeId', $filter->assigneeId);
        }

        /** @var list<Task> $results */
        $results = $queryBuilder->getQuery()->getResult();

        return $results;
    }

    /**
     * @return array{total: int, completed: int}
     */
    public function countProgressByProject(Project $project): array
    {
        /** @var array{total: int|string, completed: int|string|null} $row */
        $row = $this->createQueryBuilder('t')
            ->select('COUNT(t.id) AS total')
            ->addSelect('SUM(CASE WHEN t.status = :doneStatus THEN 1 ELSE 0 END) AS completed')
            ->andWhere('t.project = :project')
            ->setParameter('project', $project)
            ->setParameter('doneStatus', TaskStatus::DONE)
            ->getQuery()
            ->getSingleResult();

        return [
            'total' => (int) $row['total'],
            'completed' => (int) ($row['completed'] ?? 0),
        ];
    }

    /**
     * @return list<Task>
     */
    public function findAssignedToUser(User $user): array
    {
        /** @var list<Task> $results */
        $results = $this->createQueryBuilder('t')
            ->innerJoin('t.project', 'p')
            ->addSelect('p')
            ->innerJoin('p.workspace', 'w')
            ->addSelect('w')
            ->innerJoin('w.memberships', 'm')
            ->andWhere('t.assignee = :user')
            ->andWhere('m.user = :user')
            ->setParameter('user', $user)
            ->orderBy('t.dueDate', 'ASC')
            ->addOrderBy('t.createdAt', 'DESC')
            ->getQuery()
            ->getResult();

        return $results;
    }

    public function unassignUserInWorkspace(User $user, Workspace $workspace): int
    {
        $projectIds = $this->getEntityManager()
            ->createQuery('SELECT p.id FROM App\Entity\Project p WHERE p.workspace = :workspace')
            ->setParameter('workspace', $workspace)
            ->getSingleColumnResult();

        if ($projectIds === []) {
            return 0;
        }

        return (int) $this->createQueryBuilder('t')
            ->update()
            ->set('t.assignee', ':null')
            ->set('t.updatedAt', ':now')
            ->where('t.assignee = :user')
            ->andWhere('t.project IN (:projectIds)')
            ->setParameter('null', null)
            ->setParameter('now', new \DateTimeImmutable())
            ->setParameter('user', $user)
            ->setParameter('projectIds', $projectIds)
            ->getQuery()
            ->execute();
    }

    /**
     * Open tasks assigned to the user in active projects of the workspace, earliest due date first.
     *
     * @return list<Task>
     */
    public function findOpenAssignedInWorkspace(User $user, Workspace $workspace): array
    {
        /** @var list<Task> $results */
        $results = $this->createOpenTasksInWorkspaceQueryBuilder($workspace)
            ->andWhere('t.assignee = :user')
            ->setParameter('user', $user)
            ->getQuery()
            ->getResult();

        return $results;
    }

    /**
     * Open tasks of active projects due between the two dates (inclusive).
     *
     * @return list<Task>
     */
    public function findUpcomingInWorkspace(Workspace $workspace, \DateTimeImmutable $from, \DateTimeImmutable $until): array
    {
        /** @var list<Task> $results */
        $results = $this->createOpenTasksInWorkspaceQueryBuilder($workspace)
            ->andWhere('t.dueDate >= :from')
            ->andWhere('t.dueDate <= :until')
            ->setParameter('from', $from->setTime(0, 0), 'date_immutable')
            ->setParameter('until', $until->setTime(0, 0), 'date_immutable')
            ->getQuery()
            ->getResult();

        return $results;
    }

    /**
     * Open tasks of active projects whose due date is before the reference date.
     *
     * @return list<Task>
     */
    public function findOverdueInWorkspace(Workspace $workspace, \DateTimeImmutable $today): array
    {
        /** @var list<Task> $results */
        $results = $this->createOpenTasksInWorkspaceQueryBuilder($workspace)
            ->andWhere('t.dueDate < :today')
            ->setParameter('today', $today->setTime(0, 0), 'date_immutable')
            ->getQuery()
            ->getResult();

        return $results;
    }

    private function createOpenTasksInWorkspaceQueryBuilder(Workspace $workspace): QueryBuilder
    {
        return $this->createQueryBuilder('t')
            ->innerJoin('t.project', 'p')
            ->addSelect('p')
            ->leftJoin('t.assignee', 'a')
            ->addSelect('a')
            ->andWhere('p.workspace = :workspace')
            ->andWhere('p.archivedAt IS NULL')
            ->andWhere('t.status != :doneStatus')
            ->setParameter('workspace', $workspace)
            ->setParameter('doneStatus', TaskStatus::DONE)
            ->orderBy('t.dueDate', 'ASC')
            ->addOrderBy('t.createdAt', 'DESC');
    }
}
