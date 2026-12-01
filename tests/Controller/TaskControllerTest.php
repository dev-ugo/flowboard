<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Task;
use App\Enum\TaskPriority;
use App\Enum\TaskStatus;
use App\Enum\WorkspaceRole;
use App\Service\ProjectService;
use App\Service\TaskService;
use App\Tests\Functional\DatabaseTestCase;

final class TaskControllerTest extends DatabaseTestCase
{
    public function testMemberCanCreateTaskAndEditOnlyAssignedTasks(): void
    {
        $owner = $this->createUser('owner@example.com', 'Alice Owner');
        $member = $this->createUser('member@example.com', 'Bob Member');
        $workspace = $this->createWorkspace($owner, 'Engineering');
        $this->addWorkspaceMember($workspace, $member, WorkspaceRole::MEMBER);
        $project = $this->createProject($workspace, 'Mobile App');

        $assignedTask = $this->createTask($project, 'Member task', TaskStatus::TODO, TaskPriority::HIGH, $member);
        $otherTask = $this->createTask($project, 'Owner task', TaskStatus::TODO, TaskPriority::LOW, $owner);

        $this->client->loginUser($member);

        // Member can create a task
        $crawler = $this->client->request('GET', sprintf('/projects/%d/tasks/new', $project->getId()));
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Create task')->form([
            'task_form[title]' => 'Write unit tests',
            'task_form[status]' => TaskStatus::IN_PROGRESS->value,
            'task_form[priority]' => TaskPriority::URGENT->value,
            'task_form[assignee]' => (string) $member->getId(),
        ]);
        $this->client->submit($form);
        self::assertResponseRedirects('/projects/'.$project->getId());

        // Member can edit assigned task
        $crawler = $this->client->request('GET', sprintf('/tasks/%d/edit', $assignedTask->getId()));
        self::assertResponseIsSuccessful();

        // Member cannot edit task assigned to someone else
        $this->client->request('GET', sprintf('/tasks/%d/edit', $otherTask->getId()));
        self::assertResponseStatusCodeSame(403);

        // Member cannot delete even their own assigned task
        $this->client->request('POST', sprintf('/tasks/%d/delete', $assignedTask->getId()), [
            '_token' => 'any',
        ]);
        self::assertResponseStatusCodeSame(403);
    }

    public function testTaskCannotBeAssignedToNonWorkspaceMember(): void
    {
        $owner = $this->createUser('owner@example.com', 'Alice Owner');
        $outsider = $this->createUser('outsider@example.com', 'Eve Outsider');
        $workspace = $this->createWorkspace($owner, 'Engineering');
        $project = $this->createProject($workspace, 'Security');

        /** @var TaskService $taskService */
        $taskService = static::getContainer()->get(TaskService::class);

        $task = (new Task())
            ->setTitle('Invalid assignment')
            ->setAssignee($outsider);

        $this->expectException(\DomainException::class);
        $taskService->createTask($task, $project);
    }

    public function testArchivedProjectBlocksTaskMutations(): void
    {
        $owner = $this->createUser('owner@example.com', 'Alice Owner');
        $workspace = $this->createWorkspace($owner, 'Engineering');
        $project = $this->createProject($workspace, 'Legacy');
        $task = $this->createTask($project, 'Old task', assignee: $owner);

        /** @var ProjectService $projectService */
        $projectService = static::getContainer()->get(ProjectService::class);
        $projectService->archiveProject($project);

        $this->client->loginUser($owner);

        $this->client->request('GET', sprintf('/projects/%d/tasks/new', $project->getId()));
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', sprintf('/tasks/%d/edit', $task->getId()));
        self::assertResponseStatusCodeSame(403);

        $this->client->request('POST', sprintf('/tasks/%d/delete', $task->getId()), ['_token' => 'any']);
        self::assertResponseStatusCodeSame(403);
    }

    public function testMyTasksShowsAssignedTasksAndOverdueBadge(): void
    {
        $owner = $this->createUser('owner@example.com', 'Alice Owner');
        $workspace = $this->createWorkspace($owner, 'Engineering');
        $project = $this->createProject($workspace, 'Sprint 1');

        $yesterday = (new \DateTimeImmutable('yesterday'))->setTime(0, 0);
        $this->createTask($project, 'Overdue bugfix', TaskStatus::IN_PROGRESS, TaskPriority::URGENT, $owner, $yesterday);
        $this->createTask($project, 'Completed past task', TaskStatus::DONE, TaskPriority::LOW, $owner, $yesterday);
        $this->createTask($project, 'Unassigned task', TaskStatus::TODO, TaskPriority::MEDIUM, null);

        $this->client->loginUser($owner);
        $this->client->request('GET', '/my-tasks');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Overdue bugfix');
        self::assertSelectorTextContains('body', 'Overdue');
        self::assertSelectorTextNotContains('body', 'Unassigned task');
    }
}
