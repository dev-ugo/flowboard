<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Project;
use App\Enum\TaskPriority;
use App\Enum\TaskStatus;
use App\Filter\TaskFilter;
use App\Form\ProjectFormType;
use App\Repository\MembershipRepository;
use App\Repository\ProjectRepository;
use App\Repository\TaskRepository;
use App\Security\Voter\ProjectVoter;
use App\Security\Voter\WorkspaceVoter;
use App\Service\ProjectService;
use App\Service\WorkspaceContext;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class ProjectController extends AbstractController
{
    private const string VIEW_LIST = 'list';
    private const string VIEW_BOARD = 'board';

    public function __construct(
        private readonly WorkspaceContext $workspaceContext,
        private readonly ProjectRepository $projectRepository,
        private readonly TaskRepository $taskRepository,
        private readonly MembershipRepository $membershipRepository,
        private readonly ProjectService $projectService,
    ) {
    }

    #[Route('/projects', name: 'app_project_index', methods: ['GET'])]
    public function index(): Response
    {
        $workspace = $this->workspaceContext->getActiveWorkspace();
        if ($workspace === null) {
            return $this->render('project/index.html.twig', [
                'workspace' => null,
                'projectSummaries' => [],
            ]);
        }

        $this->denyAccessUnlessGranted(WorkspaceVoter::VIEW, $workspace);

        return $this->render('project/index.html.twig', [
            'workspace' => $workspace,
            'projectSummaries' => $this->projectRepository->findByWorkspaceWithProgress($workspace),
        ]);
    }

    #[Route('/projects/new', name: 'app_project_create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $workspace = $this->workspaceContext->getActiveWorkspace();
        if ($workspace === null) {
            $this->addFlash('info', 'Create a workspace before creating a project.');

            return $this->redirectToRoute('app_workspace_create');
        }

        $this->denyAccessUnlessGranted(WorkspaceVoter::CREATE_PROJECT, $workspace);

        $project = new Project();
        $form = $this->createForm(ProjectFormType::class, $project);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->projectService->createProject($project, $workspace);
            $this->addFlash('success', sprintf('Project "%s" has been created.', $project->getName()));

            return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
        }

        return $this->render('project/form.html.twig', [
            'workspace' => $workspace,
            'project' => null,
            'form' => $form,
            'isEdit' => false,
        ]);
    }

    #[Route('/projects/{id}', name: 'app_project_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Project $project, Request $request): Response
    {
        $this->denyAccessUnlessGranted(ProjectVoter::VIEW, $project);

        // Keep active workspace synced when navigating directly to a project URL
        $this->workspaceContext->setActiveWorkspace($project->getWorkspace());

        $view = $request->query->getString('view') === self::VIEW_BOARD ? self::VIEW_BOARD : self::VIEW_LIST;
        $filter = TaskFilter::fromQuery($request->query);
        $tasks = $this->taskRepository->findByProject($project, $filter);

        // Progress always reflects the whole project, regardless of active filters
        $counts = $this->taskRepository->countProgressByProject($project);
        $progress = $counts['total'] > 0 ? (int) round(($counts['completed'] / $counts['total']) * 100) : 0;

        $tasksByStatus = [];
        foreach (TaskStatus::cases() as $status) {
            $tasksByStatus[$status->value] = [];
        }
        foreach ($tasks as $task) {
            $tasksByStatus[$task->getStatus()->value][] = $task;
        }

        return $this->render('project/show.html.twig', [
            'project' => $project,
            'tasks' => $tasks,
            'tasksByStatus' => $tasksByStatus,
            'totalTasks' => $counts['total'],
            'completedTasks' => $counts['completed'],
            'progress' => $progress,
            'memberships' => $this->membershipRepository->findByWorkspace($project->getWorkspace()),
            'statuses' => TaskStatus::cases(),
            'priorities' => TaskPriority::cases(),
            'view' => $view,
            'filter' => $filter,
        ]);
    }

    #[Route('/projects/{id}/edit', name: 'app_project_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Project $project, Request $request): Response
    {
        $this->denyAccessUnlessGranted(ProjectVoter::EDIT, $project);

        $form = $this->createForm(ProjectFormType::class, $project);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->projectService->updateProject($project);
                $this->addFlash('success', 'Project details have been updated.');

                return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
            } catch (\DomainException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }
        }

        return $this->render('project/form.html.twig', [
            'workspace' => $project->getWorkspace(),
            'project' => $project,
            'form' => $form,
            'isEdit' => true,
        ]);
    }

    #[Route('/projects/{id}/archive', name: 'app_project_archive', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function archive(Project $project, Request $request): Response
    {
        $this->denyAccessUnlessGranted(ProjectVoter::MANAGE, $project);

        if (!$this->isCsrfTokenValid('project_archive_'.$project->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $this->projectService->archiveProject($project);
        $this->addFlash('info', sprintf('Project "%s" has been archived.', $project->getName()));

        return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
    }

    #[Route('/projects/{id}/restore', name: 'app_project_restore', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function restore(Project $project, Request $request): Response
    {
        $this->denyAccessUnlessGranted(ProjectVoter::MANAGE, $project);

        if (!$this->isCsrfTokenValid('project_restore_'.$project->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $this->projectService->restoreProject($project);
        $this->addFlash('success', sprintf('Project "%s" has been restored.', $project->getName()));

        return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
    }

    #[Route('/projects/{id}/delete', name: 'app_project_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Project $project, Request $request): Response
    {
        $this->denyAccessUnlessGranted(ProjectVoter::MANAGE, $project);

        if (!$this->isCsrfTokenValid('project_delete_'.$project->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $name = $project->getName();
        $this->projectService->deleteProject($project);
        $this->addFlash('success', sprintf('Project "%s" has been deleted.', $name));

        return $this->redirectToRoute('app_project_index');
    }
}
