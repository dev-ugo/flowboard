<?php

declare(strict_types=1);

namespace App\Security\Voter;

use App\Entity\Project;
use App\Entity\User;
use App\Repository\MembershipRepository;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, Project>
 */
final class ProjectVoter extends Voter
{
    public const string VIEW = 'PROJECT_VIEW';
    public const string MANAGE = 'PROJECT_MANAGE';
    public const string EDIT = 'PROJECT_EDIT';
    public const string CREATE_TASK = 'PROJECT_CREATE_TASK';

    public function __construct(
        private readonly MembershipRepository $membershipRepository,
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $subject instanceof Project && in_array($attribute, [
            self::VIEW,
            self::MANAGE,
            self::EDIT,
            self::CREATE_TASK,
        ], true);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        $membership = $this->membershipRepository->findOneByUserAndWorkspace($user, $subject->getWorkspace());
        if ($membership === null) {
            return false;
        }

        $role = $membership->getRole();

        return match ($attribute) {
            self::VIEW => true,
            self::MANAGE => $role->canManageProjects(),
            self::EDIT => $role->canManageProjects() && !$subject->isArchived(),
            self::CREATE_TASK => !$subject->isArchived(),
            default => false,
        };
    }
}
