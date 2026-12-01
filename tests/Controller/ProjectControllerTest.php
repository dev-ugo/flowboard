<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Project;
use App\Enum\TaskStatus;
use App\Enum\WorkspaceRole;
use App\Tests\Functional\DatabaseTestCase;

final class ProjectControllerTest extends DatabaseTestCase
{
    public function testOwnerCanCreateEditArchiveRestoreAndDeleteProject(): void
    {
        $owner = $this->createUser('owner@example.com', 'Alice Owner');
        $workspace = $this->createWorkspace($owner, 'Engineering');

        $this->client->loginUser($owner);

        // Create
        $crawler = $this->client->request('GET', '/projects/new');
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Create project')->form([
            'project_form[name]' => 'Website Redesign',
            'project_form[description]' => 'Revamp marketing site',
            'project_form[deadline]' => '2026-12-31',
        ]);
        $this->client->submit($form);

        $project = $this->entityManager->getRepository(Project::class)->findOneBy(['name' => 'Website Redesign']);
        self::assertNotNull($project);
        self::assertResponseRedirects('/projects/'.$project->getId());

        // Archive
        $crawler = $this->client->followRedirect();
        $archiveForm = $crawler->filter(sprintf('form[action="/projects/%d/archive"]', $project->getId()))->form();
        $this->client->submit($archiveForm);
        self::assertResponseRedirects('/projects/'.$project->getId());

        // Archived project cannot be edited
        $this->client->request('GET', sprintf('/projects/%d/edit', $project->getId()));
        self::assertResponseStatusCodeSame(403);

        // Restore
        $crawler = $this->client->request('GET', '/projects/'.$project->getId());
        $restoreForm = $crawler->filter(sprintf('form[action="/projects/%d/restore"]', $project->getId()))->form();
        $this->client->submit($restoreForm);
        self::assertResponseRedirects('/projects/'.$project->getId());

        // Edit now works again
        $crawler = $this->client->request('GET', sprintf('/projects/%d/edit', $project->getId()));
        self::assertResponseIsSuccessful();
        $editForm = $crawler->selectButton('Save changes')->form([
            'project_form[name]' => 'Website Redesign v2',
        ]);
        $this->client->submit($editForm);
        self::assertResponseRedirects('/projects/'.$project->getId());

        // Delete
        $crawler = $this->client->followRedirect();
        $deleteForm = $crawler->filter(sprintf('form[action="/projects/%d/delete"]', $project->getId()))->form();
        $this->client->submit($deleteForm);
        self::assertResponseRedirects('/projects');

        $this->entityManager->clear();
        self::assertNull($this->entityManager->find(Project::class, $project->getId()));
    }

    public function testProjectProgressIsCalculatedFromDoneTasks(): void
    {
        $owner = $this->createUser('owner@example.com', 'Alice Owner');
        $workspace = $this->createWorkspace($owner, 'Engineering');
        $project = $this->createProject($workspace, 'API v2');

        $this->createTask($project, 'Task 1', TaskStatus::DONE);
        $this->createTask($project, 'Task 2', TaskStatus::IN_PROGRESS);
        $this->createTask($project, 'Task 3', TaskStatus::DONE);
        $this->createTask($project, 'Task 4', TaskStatus::TODO);

        $this->client->loginUser($owner);
        $this->client->request('GET', '/projects/'.$project->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', '50%');
        self::assertSelectorTextContains('body', '2 / 4 done');
    }

    public function testMemberCannotCreateOrManageProjectsAndOutsiderCannotView(): void
    {
        $owner = $this->createUser('owner@example.com', 'Alice Owner');
        $member = $this->createUser('member@example.com', 'Bob Member');
        $outsider = $this->createUser('outsider@example.com', 'Eve Outsider');

        $workspace = $this->createWorkspace($owner, 'Engineering');
        $this->addWorkspaceMember($workspace, $member, WorkspaceRole::MEMBER);
        $project = $this->createProject($workspace, 'Private Roadmap');

        // Member can view, cannot create/edit
        $this->client->loginUser($member);
        $this->client->request('GET', '/projects/'.$project->getId());
        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/projects/new');
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', sprintf('/projects/%d/edit', $project->getId()));
        self::assertResponseStatusCodeSame(403);

        // Outsider cannot view
        $this->client->loginUser($outsider);
        $this->client->request('GET', '/projects/'.$project->getId());
        self::assertResponseStatusCodeSame(403);
    }
}
