<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Enum\TaskPriority;
use App\Enum\TaskStatus;
use App\Service\ProjectService;
use App\Tests\Functional\DatabaseTestCase;

final class DashboardControllerTest extends DatabaseTestCase
{
    public function testDashboardShowsEmptyStateWithoutWorkspace(): void
    {
        $user = $this->createUser('new@example.com', 'New User');

        $this->client->loginUser($user);
        $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Welcome back, New User');
        self::assertSelectorTextContains('body', 'Create a workspace');
    }

    public function testDashboardDisplaysMetricsDeadlinesAndProjectProgress(): void
    {
        $owner = $this->createUser('owner@example.com', 'Alice Owner');
        $otherUser = $this->createUser('other@example.com', 'Charlie Other');

        $workspace = $this->createWorkspace($owner, 'Acme');
        $otherWorkspace = $this->createWorkspace($otherUser, 'Other Corp');

        $activeProject = $this->createProject($workspace, 'Alpha Launch');
        $archivedProject = $this->createProject($workspace, 'Legacy Project');
        $otherProject = $this->createProject($otherWorkspace, 'Secret Project');

        $today = (new \DateTimeImmutable())->setTime(0, 0);
        $yesterday = $today->modify('-1 day');
        $inThreeDays = $today->modify('+3 days');
        $inTwentyDays = $today->modify('+20 days');

        // Active project tasks: 1 done, 2 open (1 overdue, 1 upcoming), 1 far future unassigned
        $this->createTask($activeProject, 'Overdue task', TaskStatus::IN_PROGRESS, TaskPriority::URGENT, $owner, $yesterday);
        $this->createTask($activeProject, 'Upcoming task', TaskStatus::TODO, TaskPriority::HIGH, $owner, $inThreeDays);
        $this->createTask($activeProject, 'Done past task', TaskStatus::DONE, TaskPriority::LOW, $owner, $yesterday);
        $this->createTask($activeProject, 'Far future task', TaskStatus::BACKLOG, TaskPriority::LOW, null, $inTwentyDays);

        // Archived project task should be excluded from active metrics
        $this->createTask($archivedProject, 'Archived overdue task', TaskStatus::TODO, TaskPriority::URGENT, $owner, $yesterday);
        /** @var ProjectService $projectService */
        $projectService = static::getContainer()->get(ProjectService::class);
        $projectService->archiveProject($archivedProject);

        // Other workspace task should never appear
        $this->createTask($otherProject, 'Secret overdue task', TaskStatus::TODO, TaskPriority::URGENT, $otherUser, $yesterday);

        $this->client->loginUser($owner);
        $crawler = $this->client->request('GET', '/');
        self::assertResponseIsSuccessful();

        // Metrics: 1 active project, 2 open assigned tasks, 1 upcoming deadline, 1 overdue task
        self::assertSelectorTextContains('[data-test="active-projects"]', '1');
        self::assertSelectorTextContains('[data-test="assigned-tasks"]', '2');
        self::assertSelectorTextContains('[data-test="upcoming-deadlines"]', '1');
        self::assertSelectorTextContains('[data-test="overdue-tasks"]', '1');

        // Content visibility & isolation
        self::assertSelectorTextContains('body', 'Alpha Launch');
        self::assertSelectorTextContains('[data-test="project-progress"]', '25%');
        self::assertSelectorTextContains('body', 'Overdue task');
        self::assertSelectorTextContains('body', 'Upcoming task');
        self::assertSelectorTextNotContains('body', 'Archived overdue task');
        self::assertSelectorTextNotContains('body', 'Secret overdue task');
        self::assertSelectorTextNotContains('body', 'Secret Project');
    }
}
