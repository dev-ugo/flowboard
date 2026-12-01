<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Security\Voter\WorkspaceVoter;
use App\Service\DashboardService;
use App\Service\WorkspaceContext;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class DashboardController extends AbstractController
{
    public function __construct(
        private readonly WorkspaceContext $workspaceContext,
        private readonly DashboardService $dashboardService,
    ) {
    }

    #[Route('/', name: 'app_dashboard', methods: ['GET'])]
    public function index(): Response
    {
        $workspace = $this->workspaceContext->getActiveWorkspace();
        if ($workspace === null) {
            return $this->render('dashboard/index.html.twig', [
                'workspace' => null,
            ]);
        }

        $this->denyAccessUnlessGranted(WorkspaceVoter::VIEW, $workspace);

        /** @var User $user */
        $user = $this->getUser();

        return $this->render('dashboard/index.html.twig', [
            'workspace' => $workspace,
            ...$this->dashboardService->getOverview($user, $workspace),
        ]);
    }
}
