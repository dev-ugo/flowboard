<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Membership;
use App\Entity\User;
use App\Entity\Workspace;
use App\Enum\WorkspaceRole;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Membership>
 */
class MembershipRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Membership::class);
    }

    public function findOneByUserAndWorkspace(User $user, Workspace $workspace): ?Membership
    {
        /** @var Membership|null $membership */
        $membership = $this->findOneBy([
            'user' => $user,
            'workspace' => $workspace,
        ]);

        return $membership;
    }

    /**
     * @return list<Membership>
     */
    public function findByWorkspace(Workspace $workspace): array
    {
        /** @var list<Membership> $results */
        $results = $this->createQueryBuilder('m')
            ->innerJoin('m.user', 'u')
            ->addSelect('u')
            ->andWhere('m.workspace = :workspace')
            ->setParameter('workspace', $workspace)
            ->orderBy('m.createdAt', 'ASC')
            ->getQuery()
            ->getResult();

        return $results;
    }

    public function countOwners(Workspace $workspace): int
    {
        return (int) $this->createQueryBuilder('m')
            ->select('COUNT(m.id)')
            ->andWhere('m.workspace = :workspace')
            ->andWhere('m.role = :role')
            ->setParameter('workspace', $workspace)
            ->setParameter('role', WorkspaceRole::OWNER)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function isMember(User $user, Workspace $workspace): bool
    {
        return $this->findOneByUserAndWorkspace($user, $workspace) !== null;
    }
}
