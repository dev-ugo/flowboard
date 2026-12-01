<?php

declare(strict_types=1);

namespace App\Twig;

use App\Entity\Membership;
use App\Entity\Workspace;
use App\Service\WorkspaceContext;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class WorkspaceTwigExtension extends AbstractExtension
{
    public function __construct(
        private readonly WorkspaceContext $workspaceContext,
    ) {
    }

    /**
     * @return list<TwigFunction>
     */
    public function getFunctions(): array
    {
        return [
            new TwigFunction('active_workspace', $this->getActiveWorkspace(...)),
            new TwigFunction('user_workspaces', $this->getUserWorkspaces(...)),
            new TwigFunction('active_membership', $this->getActiveMembership(...)),
        ];
    }

    public function getActiveWorkspace(): ?Workspace
    {
        return $this->workspaceContext->getActiveWorkspace();
    }

    /**
     * @return list<Workspace>
     */
    public function getUserWorkspaces(): array
    {
        return $this->workspaceContext->getUserWorkspaces();
    }

    public function getActiveMembership(): ?Membership
    {
        return $this->workspaceContext->getActiveMembership();
    }
}
