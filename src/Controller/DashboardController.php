<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class DashboardController extends AbstractController
{
    #[Route('/', name: 'app_dashboard', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('dashboard/index.html.twig');
    }

    #[Route('/my-tasks', name: 'app_my_tasks', methods: ['GET'])]
    public function myTasks(): Response
    {
        return $this->render('task/my_tasks.html.twig');
    }

    #[Route('/projects', name: 'app_project_index', methods: ['GET'])]
    public function projects(): Response
    {
        return $this->render('project/index.html.twig');
    }

    #[Route('/workspace/settings', name: 'app_workspace_settings', methods: ['GET'])]
    public function workspaceSettings(): Response
    {
        return $this->render('workspace/settings.html.twig');
    }
}
