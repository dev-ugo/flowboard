<?php

declare(strict_types=1);

namespace App\Tests\Security\Voter;

use App\Entity\Membership;
use App\Entity\Project;
use App\Entity\Task;
use App\Entity\User;
use App\Entity\Workspace;
use App\Enum\WorkspaceRole;
use App\Repository\MembershipRepository;
use App\Security\Voter\TaskVoter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

final class TaskVoterTest extends TestCase
{
    /**
     * @return iterable<string, array{?WorkspaceRole, bool, bool, string, int}>
     */
    public static function permissionProvider(): iterable
    {
        yield 'owner can edit unassigned task' => [WorkspaceRole::OWNER, false, false, TaskVoter::EDIT, VoterInterface::ACCESS_GRANTED];
        yield 'owner can delete task' => [WorkspaceRole::OWNER, false, false, TaskVoter::DELETE, VoterInterface::ACCESS_GRANTED];
        yield 'owner cannot edit task in archived project' => [WorkspaceRole::OWNER, true, true, TaskVoter::EDIT, VoterInterface::ACCESS_DENIED];
        yield 'owner cannot delete task in archived project' => [WorkspaceRole::OWNER, true, true, TaskVoter::DELETE, VoterInterface::ACCESS_DENIED];
        yield 'manager can edit any task' => [WorkspaceRole::MANAGER, false, false, TaskVoter::EDIT, VoterInterface::ACCESS_GRANTED];
        yield 'manager can delete any task' => [WorkspaceRole::MANAGER, false, false, TaskVoter::DELETE, VoterInterface::ACCESS_GRANTED];
        yield 'member can edit assigned task' => [WorkspaceRole::MEMBER, true, false, TaskVoter::EDIT, VoterInterface::ACCESS_GRANTED];
        yield 'member cannot edit unassigned task' => [WorkspaceRole::MEMBER, false, false, TaskVoter::EDIT, VoterInterface::ACCESS_DENIED];
        yield 'member cannot edit assigned task in archived project' => [WorkspaceRole::MEMBER, true, true, TaskVoter::EDIT, VoterInterface::ACCESS_DENIED];
        yield 'member cannot delete assigned task' => [WorkspaceRole::MEMBER, true, false, TaskVoter::DELETE, VoterInterface::ACCESS_DENIED];
        yield 'member can view any task in workspace' => [WorkspaceRole::MEMBER, false, false, TaskVoter::VIEW, VoterInterface::ACCESS_GRANTED];
        yield 'outsider denied view' => [null, false, false, TaskVoter::VIEW, VoterInterface::ACCESS_DENIED];
        yield 'owner can comment on task' => [WorkspaceRole::OWNER, false, false, TaskVoter::COMMENT, VoterInterface::ACCESS_GRANTED];
        yield 'manager can comment on task' => [WorkspaceRole::MANAGER, false, false, TaskVoter::COMMENT, VoterInterface::ACCESS_GRANTED];
        yield 'member can comment on unassigned task' => [WorkspaceRole::MEMBER, false, false, TaskVoter::COMMENT, VoterInterface::ACCESS_GRANTED];
        yield 'owner cannot comment on task in archived project' => [WorkspaceRole::OWNER, true, true, TaskVoter::COMMENT, VoterInterface::ACCESS_DENIED];
        yield 'member cannot comment on task in archived project' => [WorkspaceRole::MEMBER, true, true, TaskVoter::COMMENT, VoterInterface::ACCESS_DENIED];
        yield 'outsider cannot comment on task' => [null, false, false, TaskVoter::COMMENT, VoterInterface::ACCESS_DENIED];
    }

    #[DataProvider('permissionProvider')]
    public function testVotePermissions(
        ?WorkspaceRole $role,
        bool $isAssignedToUser,
        bool $projectArchived,
        string $attribute,
        int $expectedVote,
    ): void {
        $user = $this->createUserWithId(1, 'user@example.com');
        $otherUser = $this->createUserWithId(2, 'other@example.com');
        $workspace = (new Workspace())->setName('Acme');
        $project = (new Project())->setName('Website')->setWorkspace($workspace);
        if ($projectArchived) {
            $project->archive();
        }

        $task = (new Task())
            ->setTitle('Fix bug')
            ->setProject($project)
            ->setAssignee($isAssignedToUser ? $user : $otherUser);

        $membership = $role !== null ? new Membership($user, $workspace, $role) : null;

        $repository = $this->createStub(MembershipRepository::class);
        $repository->method('findOneByUserAndWorkspace')
            ->willReturn($membership);

        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn($user);

        $voter = new TaskVoter($repository);

        self::assertSame($expectedVote, $voter->vote($token, $task, [$attribute]));
    }

    private function createUserWithId(int $id, string $email): User
    {
        $user = (new User())->setEmail($email)->setFullName('User '.$id);
        $reflection = new \ReflectionProperty(User::class, 'id');
        $reflection->setValue($user, $id);

        return $user;
    }
}
