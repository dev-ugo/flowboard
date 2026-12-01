<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Enum\TaskPriority;
use App\Enum\TaskStatus;
use App\Enum\WorkspaceRole;
use App\Tests\Functional\DatabaseTestCase;

final class ProjectViewsAndFiltersTest extends DatabaseTestCase
{
    public function testProjectTasksCanBeFilteredByStatusPriorityAndAssignee(): void
    {
        $owner = $this->createUser('owner@example.com', 'Alice Owner');
        $member = $this->createUser('member@example.com', 'Bob Member');
        $workspace = $this->createWorkspace($owner, 'Engineering');
        $this->addWorkspaceMember($workspace, $member, WorkspaceRole::MEMBER);
        $project = $this->createProject($workspace, 'Core Platform');

        $this->createTask($project, 'Urgent API task', TaskStatus::IN_PROGRESS, TaskPriority::URGENT, $owner);
        $this->createTask($project, 'Low doc task', TaskStatus::DONE, TaskPriority::LOW, $member);
        $this->createTask($project, 'Unassigned backlog task', TaskStatus::BACKLOG, TaskPriority::MEDIUM, null);

        $this->client->loginUser($owner);

        // Filter by status
        $this->client->request('GET', sprintf('/projects/%d?status=in_progress', $project->getId()));
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Urgent API task');
        self::assertSelectorTextNotContains('body', 'Low doc task');
        self::assertSelectorTextNotContains('body', 'Unassigned backlog task');
        // Overall project progress stays 1 / 3 done (33%) despite filter
        self::assertSelectorTextContains('body', '1 / 3 done');
        self::assertSelectorTextContains('body', 'Tasks (1 of 3)');

        // Filter by priority
        $this->client->request('GET', sprintf('/projects/%d?priority=low', $project->getId()));
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Low doc task');
        self::assertSelectorTextNotContains('body', 'Urgent API task');

        // Filter by assignee
        $this->client->request('GET', sprintf('/projects/%d?assignee=%d', $project->getId(), $member->getId()));
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Low doc task');
        self::assertSelectorTextNotContains('body', 'Urgent API task');

        // Filter unassigned
        $this->client->request('GET', sprintf('/projects/%d?assignee=none', $project->getId()));
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Unassigned backlog task');
        self::assertSelectorTextNotContains('body', 'Urgent API task');

        // Invalid filter values are safely ignored
        $this->client->request('GET', sprintf('/projects/%d?status=invalid&priority=nope&assignee=abc', $project->getId()));
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Urgent API task');
        self::assertSelectorTextContains('body', 'Low doc task');
        self::assertSelectorTextContains('body', 'Unassigned backlog task');
    }

    public function testKanbanBoardDisplaysColumnsAndMovesTasks(): void
    {
        $owner = $this->createUser('owner@example.com', 'Alice Owner');
        $workspace = $this->createWorkspace($owner, 'Engineering');
        $project = $this->createProject($workspace, 'Core Platform');

        $todoTask = $this->createTask($project, 'Draft spec', TaskStatus::TODO, TaskPriority::HIGH, $owner);
        $this->createTask($project, 'Ship release', TaskStatus::DONE, TaskPriority::LOW, $owner);

        $this->client->loginUser($owner);
        $crawler = $this->client->request('GET', sprintf('/projects/%d?view=board', $project->getId()));
        self::assertResponseIsSuccessful();

        // 5 Kanban columns
        self::assertSame(5, $crawler->filter('[data-test="board-column"]')->count());
        self::assertStringContainsString('Draft spec', $crawler->filter('[data-status="todo"]')->text());
        self::assertStringContainsString('Ship release', $crawler->filter('[data-status="done"]')->text());

        // Move task to In Progress from board
        $moveForm = $crawler->filter(sprintf('[data-status="todo"] form[action="/tasks/%d/status"]', $todoTask->getId()))->form([
            'status' => TaskStatus::IN_PROGRESS->value,
        ]);
        $this->client->submit($moveForm);
        self::assertResponseRedirects(sprintf('/projects/%d?view=board', $project->getId()));

        $crawler = $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Draft spec', $crawler->filter('[data-status="in_progress"]')->text());
    }
}
