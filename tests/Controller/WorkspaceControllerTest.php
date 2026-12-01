<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Membership;
use App\Entity\Project;
use App\Entity\Task;
use App\Entity\User;
use App\Entity\Workspace;
use App\Enum\WorkspaceRole;
use App\Tests\Functional\DatabaseTestCase;
use Doctrine\ORM\EntityManagerInterface;

final class WorkspaceControllerTest extends DatabaseTestCase
{
    public function testUserCanCreateWorkspaceAndBecomesOwner(): void
    {
        $user = $this->createUser('owner@example.com', 'Alice Owner');
        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/workspaces/new');
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Create workspace')->form([
            'workspace_form[name]' => 'Product Team',
            'workspace_form[description]' => 'Core product engineering',
        ]);
        $this->client->submit($form);

        self::assertResponseRedirects('/projects');
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'Product Team');

        $workspace = $this->entityManager->getRepository(Workspace::class)->findOneBy(['name' => 'Product Team']);
        self::assertNotNull($workspace);

        $membership = $this->entityManager->getRepository(Membership::class)->findOneBy([
            'user' => $user,
            'workspace' => $workspace,
        ]);
        self::assertNotNull($membership);
        self::assertSame(WorkspaceRole::OWNER, $membership->getRole());
    }

    public function testOwnerCanManageMembersAndRemovingMemberUnassignsTasks(): void
    {
        $owner = $this->createUser('owner@example.com', 'Alice Owner');
        $member = $this->createUser('member@example.com', 'Bob Member');
        $workspace = $this->createWorkspace($owner, 'Alpha');
        $project = $this->createProject($workspace, 'Core');

        $this->client->loginUser($owner);

        // Add member via form
        $crawler = $this->client->request('GET', '/workspace/settings');
        self::assertResponseIsSuccessful();

        $addForm = $crawler->selectButton('Add member')->form([
            'add_member_form[email]' => 'member@example.com',
            'add_member_form[role]' => WorkspaceRole::MEMBER->value,
        ]);
        $this->client->submit($addForm);
        self::assertResponseRedirects('/workspace/settings');

        $membership = $this->entityManager->getRepository(Membership::class)->findOneBy([
            'user' => $member,
            'workspace' => $workspace,
        ]);
        self::assertNotNull($membership);

        // Assign a task to the member (refresh EntityManager after HTTP request reboot)
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $managedProject = $this->entityManager->find(Project::class, $project->getId());
        $managedMember = $this->entityManager->find(User::class, $member->getId());
        self::assertNotNull($managedProject);
        self::assertNotNull($managedMember);

        $task = $this->createTask($managedProject, 'Assigned task', assignee: $managedMember);
        $taskId = $task->getId();

        // Remove member
        $crawler = $this->client->request('GET', '/workspace/settings');
        $removeForm = $crawler->filter(sprintf('form[action="/workspaces/%d/members/%d/remove"]', $workspace->getId(), $membership->getId()))->form();
        $this->client->submit($removeForm);
        self::assertResponseRedirects('/workspace/settings');

        $this->entityManager->clear();
        $reloadedTask = $this->entityManager->find(Task::class, $taskId);
        self::assertNotNull($reloadedTask);
        self::assertNull($reloadedTask->getAssignee());
    }

    public function testManagerCannotEscalateToOwnerOrRemoveOwner(): void
    {
        $owner = $this->createUser('owner@example.com', 'Alice Owner');
        $manager = $this->createUser('manager@example.com', 'Mike Manager');
        $member = $this->createUser('member@example.com', 'Bob Member');
        $workspace = $this->createWorkspace($owner, 'Alpha');
        $ownerMembership = $this->entityManager->getRepository(Membership::class)->findOneBy(['user' => $owner, 'workspace' => $workspace]);
        self::assertNotNull($ownerMembership);

        $this->addWorkspaceMember($workspace, $manager, WorkspaceRole::MANAGER);
        $memberMembership = $this->addWorkspaceMember($workspace, $member, WorkspaceRole::MEMBER);

        $this->client->loginUser($manager);
        $crawler = $this->client->request('GET', '/workspace/settings');
        self::assertResponseIsSuccessful();

        // Manager should not see settings save form or delete workspace button
        self::assertSelectorNotExists('button:contains("Delete workspace")');

        // Crafted POST trying to promote member to OWNER
        $roleToken = $crawler->filter(sprintf('form[action="/workspaces/%d/members/%d/role"] input[name="_token"]', $workspace->getId(), $memberMembership->getId()))->attr('value');
        $this->client->request('POST', sprintf('/workspaces/%d/members/%d/role', $workspace->getId(), $memberMembership->getId()), [
            '_token' => $roleToken,
            'role' => WorkspaceRole::OWNER->value,
        ]);
        self::assertResponseRedirects('/workspace/settings');

        $this->entityManager->clear();
        $reloadedMemberMembership = $this->entityManager->find(Membership::class, $memberMembership->getId());
        self::assertNotNull($reloadedMemberMembership);
        self::assertSame(WorkspaceRole::MEMBER, $reloadedMemberMembership->getRole());
    }

    public function testLastOwnerCannotBeRemoved(): void
    {
        $owner = $this->createUser('owner@example.com', 'Alice Owner');
        $workspace = $this->createWorkspace($owner, 'Solo');
        $ownerMembership = $this->entityManager->getRepository(Membership::class)->findOneBy(['user' => $owner, 'workspace' => $workspace]);
        self::assertNotNull($ownerMembership);

        $this->client->loginUser($owner);
        $crawler = $this->client->request('GET', '/workspace/settings');
        $removeForm = $crawler->filter(sprintf('form[action="/workspaces/%d/members/%d/remove"]', $workspace->getId(), $ownerMembership->getId()))->form();
        $this->client->submit($removeForm);

        self::assertResponseRedirects('/workspace/settings');
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'Cannot remove the last owner');

        $this->entityManager->clear();
        self::assertNotNull($this->entityManager->find(Membership::class, $ownerMembership->getId()));
    }

    public function testOutsiderCannotSwitchOrDeleteWorkspace(): void
    {
        $owner = $this->createUser('owner@example.com', 'Alice Owner');
        $outsider = $this->createUser('outsider@example.com', 'Eve Outsider');
        $workspace = $this->createWorkspace($owner, 'Secret');

        $this->client->loginUser($outsider);

        $this->client->request('POST', sprintf('/workspaces/%d/switch', $workspace->getId()), [
            '_token' => 'invalid',
        ]);
        self::assertResponseStatusCodeSame(403);

        $this->client->request('POST', sprintf('/workspaces/%d/delete', $workspace->getId()), [
            '_token' => 'invalid',
        ]);
        self::assertResponseStatusCodeSame(403);
    }
}
