<?php

declare(strict_types=1);

namespace App\Security\Voter;

use App\Entity\Task;
use App\Entity\User;
use App\Repository\MembershipRepository;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, Task>
 */
final class TaskVoter extends Voter
{
    public const string VIEW = 'TASK_VIEW';
    public const string EDIT = 'TASK_EDIT';
    public const string DELETE = 'TASK_DELETE';
    public const string COMMENT = 'TASK_COMMENT';

    public function __construct(
        private readonly MembershipRepository $membershipRepository,
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $subject instanceof Task && in_array($attribute, [
            self::VIEW,
            self::EDIT,
            self::DELETE,
            self::COMMENT,
        ], true);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        $project = $subject->getProject();
        $membership = $this->membershipRepository->findOneByUserAndWorkspace($user, $project->getWorkspace());
        if ($membership === null) {
            return false;
        }

        $role = $membership->getRole();

        return match ($attribute) {
            self::VIEW => true,
            self::EDIT => !$project->isArchived() && (
                $role->canManageProjects()
                || ($subject->getAssignee() !== null && $subject->getAssignee()->getId() === $user->getId())
            ),
            self::DELETE => !$project->isArchived() && $role->canManageProjects(),
            self::COMMENT => !$project->isArchived(),
            default => false,
        };
    }
}
