<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Project;
use App\Entity\Workspace;
use App\Enum\TaskStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Project>
 */
class ProjectRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Project::class);
    }

    /**
     * @return list<array{project: Project, totalTasks: int, completedTasks: int, progress: int}>
     */
    public function findByWorkspaceWithProgress(Workspace $workspace): array
    {
        /** @var list<array{0: Project, totalTasks: string|int, completedTasks: string|int}> $rows */
        $rows = $this->createQueryBuilder('p')
            ->leftJoin('p.tasks', 't')
            ->addSelect('COUNT(t.id) AS totalTasks')
            ->addSelect('SUM(CASE WHEN t.status = :doneStatus THEN 1 ELSE 0 END) AS completedTasks')
            ->andWhere('p.workspace = :workspace')
            ->setParameter('workspace', $workspace)
            ->setParameter('doneStatus', TaskStatus::DONE)
            ->groupBy('p.id')
            ->orderBy('p.archivedAt', 'DESC')
            ->addOrderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();

        $result = [];
        foreach ($rows as $row) {
            $total = (int) $row['totalTasks'];
            $completed = (int) ($row['completedTasks'] ?? 0);
            $progress = $total > 0 ? (int) round(($completed / $total) * 100) : 0;

            $result[] = [
                'project' => $row[0],
                'totalTasks' => $total,
                'completedTasks' => $completed,
                'progress' => $progress,
            ];
        }

        // Put active projects first, then archived projects
        usort(
            $result,
            static function (array $a, array $b): int {
                $aArchived = $a['project']->isArchived() ? 1 : 0;
                $bArchived = $b['project']->isArchived() ? 1 : 0;
                if ($aArchived !== $bArchived) {
                    return $aArchived <=> $bArchived;
                }

                return $b['project']->getCreatedAt() <=> $a['project']->getCreatedAt();
            },
        );

        return $result;
    }
}
