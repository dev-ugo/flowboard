<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Membership;
use App\Entity\User;
use App\Entity\Workspace;
use App\Repository\MembershipRepository;
use App\Repository\WorkspaceRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;

final readonly class WorkspaceContext
{
    private const string SESSION_KEY = 'active_workspace_id';

    public function __construct(
        private RequestStack $requestStack,
        private Security $security,
        private WorkspaceRepository $workspaceRepository,
        private MembershipRepository $membershipRepository,
    ) {
    }

    public function getActiveWorkspace(): ?Workspace
    {
        $user = $this->getAuthenticatedUser();
        if ($user === null) {
            return null;
        }

        $session = $this->requestStack->getSession();
        $activeId = $session->get(self::SESSION_KEY);

        if (is_int($activeId)) {
            $workspace = $this->workspaceRepository->find($activeId);
            if ($workspace instanceof Workspace && $this->membershipRepository->isMember($user, $workspace)) {
                return $workspace;
            }
        }

        $workspaces = $this->workspaceRepository->findForUser($user);
        if ($workspaces === []) {
            $session->remove(self::SESSION_KEY);

            return null;
        }

        $fallback = $workspaces[0];
        $session->set(self::SESSION_KEY, $fallback->getId());

        return $fallback;
    }

    public function setActiveWorkspace(Workspace $workspace): void
    {
        $this->requestStack->getSession()->set(self::SESSION_KEY, $workspace->getId());
    }

    public function clearActiveWorkspace(): void
    {
        $this->requestStack->getSession()->remove(self::SESSION_KEY);
    }

    /**
     * @return list<Workspace>
     */
    public function getUserWorkspaces(): array
    {
        $user = $this->getAuthenticatedUser();
        if ($user === null) {
            return [];
        }

        return $this->workspaceRepository->findForUser($user);
    }

    public function getActiveMembership(): ?Membership
    {
        $user = $this->getAuthenticatedUser();
        $workspace = $this->getActiveWorkspace();

        if ($user === null || $workspace === null) {
            return null;
        }

        return $this->membershipRepository->findOneByUserAndWorkspace($user, $workspace);
    }

    private function getAuthenticatedUser(): ?User
    {
        $user = $this->security->getUser();

        return $user instanceof User ? $user : null;
    }
}
