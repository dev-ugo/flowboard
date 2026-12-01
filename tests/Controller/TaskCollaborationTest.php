<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Activity;
use App\Entity\Comment;
use App\Enum\ActivityType;
use App\Enum\TaskPriority;
use App\Enum\TaskStatus;
use App\Enum\WorkspaceRole;
use App\Service\ProjectService;
use App\Tests\Functional\DatabaseTestCase;

final class TaskCollaborationTest extends DatabaseTestCase
{
    public function testWorkspaceMemberCanAddCommentAndEscapesHtml(): void
    {
        $owner = $this->createUser('owner@example.com', 'Alice Owner');
        $member = $this->createUser('member@example.com', 'Bob Member');
        $workspace = $this->createWorkspace($owner, 'Engineering');
        $this->addWorkspaceMember($workspace, $member, WorkspaceRole::MEMBER);
        $project = $this->createProject($workspace, 'API');
        $task = $this->createTask($project, 'Build endpoint', TaskStatus::TODO, TaskPriority::MEDIUM, $owner);

        $this->client->loginUser($member);
        $crawler = $this->client->request('GET', '/tasks/'.$task->getId());
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Post comment')->form([
            'comment_form[content]' => 'Looks good! <script>alert("xss")</script>',
        ]);
        $this->client->submit($form);

        self::assertResponseRedirects('/tasks/'.$task->getId().'#comments');
        $crawler = $this->client->followRedirect();
        self::assertResponseIsSuccessful();

        self::assertSame(1, $crawler->filter('[data-test="comment"]')->count());
        self::assertSelectorTextContains('[data-test="comment"]', 'Bob Member');
        self::assertSelectorTextContains('[data-test="comment"]', 'Looks good!');
        self::assertStringNotContainsString('<script>alert("xss")</script>', (string) $this->client->getResponse()->getContent());
    }

    public function testEmptyCommentReturnsValidationError(): void
    {
        $owner = $this->createUser('owner@example.com', 'Alice Owner');
        $workspace = $this->createWorkspace($owner, 'Engineering');
        $project = $this->createProject($workspace, 'API');
        $task = $this->createTask($project, 'Build endpoint');

        $this->client->loginUser($owner);
        $crawler = $this->client->request('GET', '/tasks/'.$task->getId());
        $form = $crawler->selectButton('Post comment')->form([
            'comment_form[content]' => '   ',
        ]);
        $this->client->submit($form);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Please enter a comment.');
        self::assertCount(0, $this->entityManager->getRepository(Comment::class)->findAll());
    }

    public function testOutsiderAndArchivedProjectCannotReceiveComments(): void
    {
        $owner = $this->createUser('owner@example.com', 'Alice Owner');
        $outsider = $this->createUser('outsider@example.com', 'Eve Outsider');
        $workspace = $this->createWorkspace($owner, 'Engineering');
        $project = $this->createProject($workspace, 'API');
        $task = $this->createTask($project, 'Build endpoint');

        // Outsider cannot post comments
        $this->client->loginUser($outsider);
        $this->client->request('POST', sprintf('/tasks/%d/comments', $task->getId()), [
            'comment_form' => ['content' => 'Unauthorized comment'],
        ]);
        self::assertResponseStatusCodeSame(403);

        // Archive project -> even owner cannot comment
        /** @var ProjectService $projectService */
        $projectService = static::getContainer()->get(ProjectService::class);
        $projectService->archiveProject($project);

        $this->client->loginUser($owner);
        $crawler = $this->client->request('GET', '/tasks/'.$task->getId());
        self::assertResponseIsSuccessful();
        self::assertSame(0, $crawler->selectButton('Post comment')->count());

        $this->client->request('POST', sprintf('/tasks/%d/comments', $task->getId()), [
            'comment_form' => ['content' => 'Archived comment'],
        ]);
        self::assertResponseStatusCodeSame(403);
    }

    public function testActivityHistoryRecordsCreationUpdatesStatusAndComments(): void
    {
        $owner = $this->createUser('owner@example.com', 'Alice Owner');
        $member = $this->createUser('member@example.com', 'Bob Member');
        $workspace = $this->createWorkspace($owner, 'Engineering');
        $this->addWorkspaceMember($workspace, $member, WorkspaceRole::MEMBER);
        $project = $this->createProject($workspace, 'API');

        $this->client->loginUser($owner);

        // Create task via form
        $crawler = $this->client->request('GET', sprintf('/projects/%d/tasks/new', $project->getId()));
        $form = $crawler->selectButton('Create task')->form([
            'task_form[title]' => 'Initial title',
            'task_form[status]' => TaskStatus::TODO->value,
            'task_form[priority]' => TaskPriority::MEDIUM->value,
        ]);
        $this->client->submit($form);
        self::assertResponseRedirects('/projects/'.$project->getId());

        $task = $this->entityManager->getRepository(\App\Entity\Task::class)->findOneBy(['title' => 'Initial title']);
        self::assertNotNull($task);

        // Edit multiple fields
        $crawler = $this->client->request('GET', sprintf('/tasks/%d/edit', $task->getId()));
        $editForm = $crawler->selectButton('Save changes')->form([
            'task_form[title]' => 'Updated title',
            'task_form[priority]' => TaskPriority::URGENT->value,
            'task_form[assignee]' => (string) $member->getId(),
            'task_form[dueDate]' => '2026-12-20',
        ]);
        $this->client->submit($editForm);
        self::assertResponseRedirects('/tasks/'.$task->getId());

        // Quick status update
        $crawler = $this->client->followRedirect();
        $statusForm = $crawler->filter(sprintf('form[action="/tasks/%d/status"]', $task->getId()))->form([
            'status' => TaskStatus::IN_REVIEW->value,
        ]);
        $this->client->submit($statusForm);
        self::assertResponseRedirects('/tasks/'.$task->getId());

        // Add comment
        $crawler = $this->client->followRedirect();
        $commentForm = $crawler->selectButton('Post comment')->form([
            'comment_form[content]' => 'Ready for review',
        ]);
        $this->client->submit($commentForm);
        self::assertResponseRedirects('/tasks/'.$task->getId().'#comments');

        $crawler = $this->client->followRedirect();
        self::assertResponseIsSuccessful();

        $this->entityManager->clear();
        $activities = $this->entityManager->getRepository(Activity::class)->findBy(['task' => $task->getId()]);

        // 1 creation + 4 edited fields (title, priority, assignee, dueDate) + 1 status change + 1 comment = 7
        self::assertCount(7, $activities);

        $types = array_map(static fn (Activity $a): ActivityType => $a->getType(), $activities);
        self::assertContains(ActivityType::TASK_CREATED, $types);
        self::assertContains(ActivityType::TASK_UPDATED, $types);
        self::assertContains(ActivityType::COMMENT_ADDED, $types);

        $activityText = $crawler->filter('[data-test="activity"]')->each(static fn ($node): string => $node->text());
        $joined = implode("\n", $activityText);
        self::assertStringContainsString('created the task', $joined);
        self::assertStringContainsString('changed the status from To Do to In Review', $joined);
        self::assertStringContainsString('changed the priority from Medium to Urgent', $joined);
        self::assertStringContainsString('assigned the task to Bob Member', $joined);
        self::assertStringContainsString('added a comment', $joined);
    }
}
