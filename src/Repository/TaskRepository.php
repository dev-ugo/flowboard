<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Project;
use App\Entity\Task;
use App\Entity\User;
use App\Entity\Workspace;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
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
    public function findByProject(Project $project): array
    {
        /** @var list<Task> $results */
        $results = $this->createQueryBuilder('t')
            ->leftJoin('t.assignee', 'a')
            ->addSelect('a')
            ->andWhere('t.project = :project')
            ->setParameter('project', $project)
            ->orderBy('t.createdAt', 'DESC')
            ->getQuery()
            ->getResult();

        return $results;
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
}
