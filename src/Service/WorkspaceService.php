<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Membership;
use App\Entity\User;
use App\Entity\Workspace;
use App\Enum\WorkspaceRole;
use App\Repository\MembershipRepository;
use App\Repository\TaskRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;

final readonly class WorkspaceService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private MembershipRepository $membershipRepository,
        private UserRepository $userRepository,
        private TaskRepository $taskRepository,
    ) {
    }

    public function createWorkspace(Workspace $workspace, User $owner): Workspace
    {
        $workspace->touch();
        $membership = new Membership($owner, $workspace, WorkspaceRole::OWNER);

        $this->entityManager->persist($workspace);
        $this->entityManager->persist($membership);
        $this->entityManager->flush();

        return $workspace;
    }

    public function updateWorkspace(Workspace $workspace): void
    {
        $workspace->touch();
        $this->entityManager->flush();
    }

    public function deleteWorkspace(Workspace $workspace): void
    {
        $this->entityManager->remove($workspace);
        $this->entityManager->flush();
    }

    public function addMemberByEmail(
        Workspace $workspace,
        string $email,
        WorkspaceRole $role,
        User $actor,
    ): Membership {
        $actorMembership = $this->membershipRepository->findOneByUserAndWorkspace($actor, $workspace);
        if ($actorMembership === null || !$actorMembership->getRole()->canManageMembers()) {
            throw new \DomainException('You are not authorized to manage members in this workspace.');
        }

        if ($role->isOwner() && !$actorMembership->getRole()->isOwner()) {
            throw new \DomainException('Only workspace owners can assign the Owner role.');
        }

        $normalizedEmail = mb_strtolower(trim($email));
        $targetUser = $this->userRepository->findOneBy(['email' => $normalizedEmail]);
        if (!$targetUser instanceof User) {
            throw new \DomainException('No user account was found with that email address.');
        }

        if ($this->membershipRepository->isMember($targetUser, $workspace)) {
            throw new \DomainException('This user is already a member of the workspace.');
        }

        $membership = new Membership($targetUser, $workspace, $role);
        $this->entityManager->persist($membership);
        $this->entityManager->flush();

        return $membership;
    }

    public function updateMemberRole(
        Membership $membership,
        WorkspaceRole $newRole,
        User $actor,
    ): void {
        $workspace = $membership->getWorkspace();
        $actorMembership = $this->membershipRepository->findOneByUserAndWorkspace($actor, $workspace);

        if ($actorMembership === null || !$actorMembership->getRole()->canManageMembers()) {
            throw new \DomainException('You are not authorized to manage members in this workspace.');
        }

        if (($membership->getRole()->isOwner() || $newRole->isOwner()) && !$actorMembership->getRole()->isOwner()) {
            throw new \DomainException('Only workspace owners can manage the Owner role.');
        }

        if ($membership->getRole()->isOwner() && !$newRole->isOwner()) {
            if ($this->membershipRepository->countOwners($workspace) <= 1) {
                throw new \DomainException('A workspace must have at least one owner.');
            }
        }

        $membership->setRole($newRole);
        $this->entityManager->flush();
    }

    public function removeMember(Membership $membership, User $actor): void
    {
        $workspace = $membership->getWorkspace();
        $actorMembership = $this->membershipRepository->findOneByUserAndWorkspace($actor, $workspace);

        if ($actorMembership === null || !$actorMembership->getRole()->canManageMembers()) {
            throw new \DomainException('You are not authorized to manage members in this workspace.');
        }

        if ($membership->getRole()->isOwner() && !$actorMembership->getRole()->isOwner()) {
            throw new \DomainException('Only workspace owners can remove an owner.');
        }

        if ($membership->getRole()->isOwner() && $this->membershipRepository->countOwners($workspace) <= 1) {
            throw new \DomainException('Cannot remove the last owner of the workspace.');
        }

        $this->taskRepository->unassignUserInWorkspace($membership->getUser(), $workspace);
        $this->entityManager->remove($membership);
        $this->entityManager->flush();
    }
}
