<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Membership;
use App\Entity\Project;
use App\Entity\Task;
use App\Entity\User;
use App\Entity\Workspace;
use App\Enum\TaskPriority;
use App\Enum\TaskStatus;
use App\Enum\WorkspaceRole;
use App\Service\ProjectService;
use App\Service\TaskService;
use App\Service\UserService;
use App\Service\WorkspaceService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class DatabaseTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = static::createClient();
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($this->entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    protected function createUser(
        string $email = 'user@example.com',
        string $fullName = 'Jane Doe',
        string $plainPassword = 'password123',
    ): User {
        $user = (new User())
            ->setEmail($email)
            ->setFullName($fullName);

        /** @var UserService $userService */
        $userService = static::getContainer()->get(UserService::class);
        $userService->register($user, $plainPassword);

        return $user;
    }

    protected function createWorkspace(User $owner, string $name = 'Acme Workspace', ?string $description = null): Workspace
    {
        $workspace = (new Workspace())
            ->setName($name)
            ->setDescription($description);

        /** @var WorkspaceService $workspaceService */
        $workspaceService = static::getContainer()->get(WorkspaceService::class);

        return $workspaceService->createWorkspace($workspace, $owner);
    }

    protected function addWorkspaceMember(Workspace $workspace, User $user, WorkspaceRole $role): Membership
    {
        $membership = new Membership($user, $workspace, $role);
        $this->entityManager->persist($membership);
        $this->entityManager->flush();

        return $membership;
    }

    protected function createProject(
        Workspace $workspace,
        string $name = 'Alpha Project',
        ?string $description = null,
        ?\DateTimeImmutable $deadline = null,
    ): Project {
        $project = (new Project())
            ->setName($name)
            ->setDescription($description)
            ->setDeadline($deadline);

        /** @var ProjectService $projectService */
        $projectService = static::getContainer()->get(ProjectService::class);

        return $projectService->createProject($project, $workspace);
    }

    protected function createTask(
        Project $project,
        string $title = 'Implement feature',
        TaskStatus $status = TaskStatus::TODO,
        TaskPriority $priority = TaskPriority::MEDIUM,
        ?User $assignee = null,
        ?\DateTimeImmutable $dueDate = null,
    ): Task {
        $task = (new Task())
            ->setTitle($title)
            ->setStatus($status)
            ->setPriority($priority)
            ->setAssignee($assignee)
            ->setDueDate($dueDate);

        /** @var TaskService $taskService */
        $taskService = static::getContainer()->get(TaskService::class);

        return $taskService->createTask($task, $project);
    }
}
