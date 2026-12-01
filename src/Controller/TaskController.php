<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Project;
use App\Entity\Task;
use App\Entity\User;
use App\Enum\TaskStatus;
use App\Form\TaskFormType;
use App\Repository\TaskRepository;
use App\Security\Voter\ProjectVoter;
use App\Security\Voter\TaskVoter;
use App\Service\TaskService;
use App\Service\WorkspaceContext;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class TaskController extends AbstractController
{
    public function __construct(
        private readonly TaskRepository $taskRepository,
        private readonly TaskService $taskService,
        private readonly WorkspaceContext $workspaceContext,
    ) {
    }

    #[Route('/my-tasks', name: 'app_my_tasks', methods: ['GET'])]
    public function myTasks(): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        return $this->render('task/my_tasks.html.twig', [
            'tasks' => $this->taskRepository->findAssignedToUser($user),
            'statuses' => TaskStatus::cases(),
        ]);
    }

    #[Route(
        '/projects/{projectId}/tasks/new',
        name: 'app_task_create',
        requirements: ['projectId' => '\d+'],
        methods: ['GET', 'POST'],
    )]
    public function create(
        #[MapEntity(id: 'projectId')] Project $project,
        Request $request,
    ): Response {
        $this->denyAccessUnlessGranted(ProjectVoter::CREATE_TASK, $project);

        $task = new Task();
        $form = $this->createForm(TaskFormType::class, $task, [
            'workspace' => $project->getWorkspace(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->taskService->createTask($task, $project);
                $this->addFlash('success', sprintf('Task "%s" has been created.', $task->getTitle()));

                return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
            } catch (\DomainException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }
        }

        return $this->render('task/form.html.twig', [
            'project' => $project,
            'task' => null,
            'form' => $form,
            'isEdit' => false,
        ]);
    }

    #[Route('/tasks/{id}', name: 'app_task_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Task $task): Response
    {
        $this->denyAccessUnlessGranted(TaskVoter::VIEW, $task);

        $this->workspaceContext->setActiveWorkspace($task->getProject()->getWorkspace());

        return $this->render('task/show.html.twig', [
            'task' => $task,
            'project' => $task->getProject(),
            'statuses' => TaskStatus::cases(),
        ]);
    }

    #[Route('/tasks/{id}/edit', name: 'app_task_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Task $task, Request $request): Response
    {
        $this->denyAccessUnlessGranted(TaskVoter::EDIT, $task);

        $project = $task->getProject();
        $form = $this->createForm(TaskFormType::class, $task, [
            'workspace' => $project->getWorkspace(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->taskService->updateTask($task);
                $this->addFlash('success', 'Task has been updated.');

                return $this->redirectToRoute('app_task_show', ['id' => $task->getId()]);
            } catch (\DomainException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }
        }

        return $this->render('task/form.html.twig', [
            'project' => $project,
            'task' => $task,
            'form' => $form,
            'isEdit' => true,
        ]);
    }

    #[Route('/tasks/{id}/status', name: 'app_task_status', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function updateStatus(Task $task, Request $request): Response
    {
        $this->denyAccessUnlessGranted(TaskVoter::EDIT, $task);

        if (!$this->isCsrfTokenValid('task_status_'.$task->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $status = TaskStatus::tryFrom($request->request->getString('status'));
        if ($status === null) {
            $this->addFlash('error', 'Invalid status selected.');

            return $this->redirectToRoute('app_task_show', ['id' => $task->getId()]);
        }

        try {
            $this->taskService->updateStatus($task, $status);
            $this->addFlash('success', sprintf('Task status updated to %s.', $status->label()));
        } catch (\DomainException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        $redirectTo = $request->request->getString('redirect_to', 'task');

        return match ($redirectTo) {
            'project' => $this->redirectToRoute('app_project_show', ['id' => $task->getProject()->getId()]),
            'my_tasks' => $this->redirectToRoute('app_my_tasks'),
            default => $this->redirectToRoute('app_task_show', ['id' => $task->getId()]),
        };
    }

    #[Route('/tasks/{id}/delete', name: 'app_task_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Task $task, Request $request): Response
    {
        $this->denyAccessUnlessGranted(TaskVoter::DELETE, $task);

        if (!$this->isCsrfTokenValid('task_delete_'.$task->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $projectId = $task->getProject()->getId();
        $title = $task->getTitle();

        try {
            $this->taskService->deleteTask($task);
            $this->addFlash('success', sprintf('Task "%s" has been deleted.', $title));
        } catch (\DomainException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('app_project_show', ['id' => $projectId]);
    }
}
