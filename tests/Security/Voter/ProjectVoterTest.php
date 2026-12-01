<?php

declare(strict_types=1);

namespace App\Tests\Security\Voter;

use App\Entity\Membership;
use App\Entity\Project;
use App\Entity\User;
use App\Entity\Workspace;
use App\Enum\WorkspaceRole;
use App\Repository\MembershipRepository;
use App\Security\Voter\ProjectVoter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

final class ProjectVoterTest extends TestCase
{
    /**
     * @return iterable<string, array{?WorkspaceRole, bool, string, int}>
     */
    public static function permissionProvider(): iterable
    {
        yield 'owner can edit active project' => [WorkspaceRole::OWNER, false, ProjectVoter::EDIT, VoterInterface::ACCESS_GRANTED];
        yield 'owner cannot edit archived project' => [WorkspaceRole::OWNER, true, ProjectVoter::EDIT, VoterInterface::ACCESS_DENIED];
        yield 'owner can manage archived project (restore/delete)' => [WorkspaceRole::OWNER, true, ProjectVoter::MANAGE, VoterInterface::ACCESS_GRANTED];
        yield 'manager can manage active project' => [WorkspaceRole::MANAGER, false, ProjectVoter::MANAGE, VoterInterface::ACCESS_GRANTED];
        yield 'manager cannot create task on archived project' => [WorkspaceRole::MANAGER, true, ProjectVoter::CREATE_TASK, VoterInterface::ACCESS_DENIED];
        yield 'member can view active project' => [WorkspaceRole::MEMBER, false, ProjectVoter::VIEW, VoterInterface::ACCESS_GRANTED];
        yield 'member can view archived project' => [WorkspaceRole::MEMBER, true, ProjectVoter::VIEW, VoterInterface::ACCESS_GRANTED];
        yield 'member can create task on active project' => [WorkspaceRole::MEMBER, false, ProjectVoter::CREATE_TASK, VoterInterface::ACCESS_GRANTED];
        yield 'member cannot create task on archived project' => [WorkspaceRole::MEMBER, true, ProjectVoter::CREATE_TASK, VoterInterface::ACCESS_DENIED];
        yield 'member cannot manage project' => [WorkspaceRole::MEMBER, false, ProjectVoter::MANAGE, VoterInterface::ACCESS_DENIED];
        yield 'outsider denied view' => [null, false, ProjectVoter::VIEW, VoterInterface::ACCESS_DENIED];
    }

    #[DataProvider('permissionProvider')]
    public function testVotePermissions(?WorkspaceRole $role, bool $archived, string $attribute, int $expectedVote): void
    {
        $user = (new User())->setEmail('user@example.com')->setFullName('Test User');
        $workspace = (new Workspace())->setName('Acme');
        $project = (new Project())->setName('Website')->setWorkspace($workspace);
        if ($archived) {
            $project->archive();
        }

        $membership = $role !== null ? new Membership($user, $workspace, $role) : null;

        $repository = $this->createStub(MembershipRepository::class);
        $repository->method('findOneByUserAndWorkspace')
            ->willReturn($membership);

        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn($user);

        $voter = new ProjectVoter($repository);

        self::assertSame($expectedVote, $voter->vote($token, $project, [$attribute]));
    }
}
