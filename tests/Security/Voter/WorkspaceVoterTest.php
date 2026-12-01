<?php

declare(strict_types=1);

namespace App\Tests\Security\Voter;

use App\Entity\Membership;
use App\Entity\User;
use App\Entity\Workspace;
use App\Enum\WorkspaceRole;
use App\Repository\MembershipRepository;
use App\Security\Voter\WorkspaceVoter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

final class WorkspaceVoterTest extends TestCase
{
    /**
     * @return iterable<string, array{?WorkspaceRole, string, int}>
     */
    public static function permissionProvider(): iterable
    {
        yield 'owner can view' => [WorkspaceRole::OWNER, WorkspaceVoter::VIEW, VoterInterface::ACCESS_GRANTED];
        yield 'owner can manage settings' => [WorkspaceRole::OWNER, WorkspaceVoter::MANAGE_SETTINGS, VoterInterface::ACCESS_GRANTED];
        yield 'owner can manage members' => [WorkspaceRole::OWNER, WorkspaceVoter::MANAGE_MEMBERS, VoterInterface::ACCESS_GRANTED];
        yield 'owner can create project' => [WorkspaceRole::OWNER, WorkspaceVoter::CREATE_PROJECT, VoterInterface::ACCESS_GRANTED];

        yield 'manager can view' => [WorkspaceRole::MANAGER, WorkspaceVoter::VIEW, VoterInterface::ACCESS_GRANTED];
        yield 'manager cannot manage settings' => [WorkspaceRole::MANAGER, WorkspaceVoter::MANAGE_SETTINGS, VoterInterface::ACCESS_DENIED];
        yield 'manager can manage members' => [WorkspaceRole::MANAGER, WorkspaceVoter::MANAGE_MEMBERS, VoterInterface::ACCESS_GRANTED];
        yield 'manager can create project' => [WorkspaceRole::MANAGER, WorkspaceVoter::CREATE_PROJECT, VoterInterface::ACCESS_GRANTED];

        yield 'member can view' => [WorkspaceRole::MEMBER, WorkspaceVoter::VIEW, VoterInterface::ACCESS_GRANTED];
        yield 'member cannot manage settings' => [WorkspaceRole::MEMBER, WorkspaceVoter::MANAGE_SETTINGS, VoterInterface::ACCESS_DENIED];
        yield 'member cannot manage members' => [WorkspaceRole::MEMBER, WorkspaceVoter::MANAGE_MEMBERS, VoterInterface::ACCESS_DENIED];
        yield 'member cannot create project' => [WorkspaceRole::MEMBER, WorkspaceVoter::CREATE_PROJECT, VoterInterface::ACCESS_DENIED];

        yield 'outsider denied view' => [null, WorkspaceVoter::VIEW, VoterInterface::ACCESS_DENIED];
        yield 'outsider denied manage settings' => [null, WorkspaceVoter::MANAGE_SETTINGS, VoterInterface::ACCESS_DENIED];
    }

    #[DataProvider('permissionProvider')]
    public function testVotePermissions(?WorkspaceRole $role, string $attribute, int $expectedVote): void
    {
        $user = (new User())->setEmail('user@example.com')->setFullName('Test User');
        $workspace = (new Workspace())->setName('Acme');

        $membership = $role !== null ? new Membership($user, $workspace, $role) : null;

        $repository = $this->createStub(MembershipRepository::class);
        $repository->method('findOneByUserAndWorkspace')
            ->willReturn($membership);

        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn($user);

        $voter = new WorkspaceVoter($repository);

        self::assertSame($expectedVote, $voter->vote($token, $workspace, [$attribute]));
    }
}
