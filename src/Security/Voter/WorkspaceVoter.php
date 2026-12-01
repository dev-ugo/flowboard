<?php

declare(strict_types=1);

namespace App\Security\Voter;

use App\Entity\User;
use App\Entity\Workspace;
use App\Repository\MembershipRepository;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, Workspace>
 */
final class WorkspaceVoter extends Voter
{
    public const string VIEW = 'WORKSPACE_VIEW';
    public const string MANAGE_SETTINGS = 'WORKSPACE_MANAGE_SETTINGS';
    public const string MANAGE_MEMBERS = 'WORKSPACE_MANAGE_MEMBERS';
    public const string CREATE_PROJECT = 'WORKSPACE_CREATE_PROJECT';

    public function __construct(
        private readonly MembershipRepository $membershipRepository,
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $subject instanceof Workspace && in_array($attribute, [
            self::VIEW,
            self::MANAGE_SETTINGS,
            self::MANAGE_MEMBERS,
            self::CREATE_PROJECT,
        ], true);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        $membership = $this->membershipRepository->findOneByUserAndWorkspace($user, $subject);
        if ($membership === null) {
            return false;
        }

        $role = $membership->getRole();

        return match ($attribute) {
            self::VIEW => true,
            self::MANAGE_SETTINGS => $role->isOwner(),
            self::MANAGE_MEMBERS => $role->canManageMembers(),
            self::CREATE_PROJECT => $role->canManageProjects(),
            default => false,
        };
    }
}
