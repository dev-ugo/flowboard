<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\WorkspaceRole;
use App\Repository\MembershipRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

#[ORM\Entity(repositoryClass: MembershipRepository::class)]
#[ORM\Table(name: 'membership')]
#[ORM\UniqueConstraint(name: 'UNIQ_MEMBERSHIP_USER_WORKSPACE', fields: ['user', 'workspace'])]
#[UniqueEntity(fields: ['user', 'workspace'], message: 'This user is already a member of the workspace.')]
class Membership
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'memberships')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\ManyToOne(inversedBy: 'memberships')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Workspace $workspace;

    #[ORM\Column(length: 20, enumType: WorkspaceRole::class)]
    private WorkspaceRole $role;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(User $user, Workspace $workspace, WorkspaceRole $role)
    {
        $this->user = $user;
        $this->workspace = $workspace;
        $this->role = $role;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getWorkspace(): Workspace
    {
        return $this->workspace;
    }

    public function getRole(): WorkspaceRole
    {
        return $this->role;
    }

    public function setRole(WorkspaceRole $role): static
    {
        $this->role = $role;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
