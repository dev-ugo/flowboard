<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Comment;
use App\Entity\Task;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

final readonly class CommentService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ActivityLogger $activityLogger,
    ) {
    }

    public function addComment(Comment $comment, Task $task, User $author): Comment
    {
        if ($task->getProject()->isArchived()) {
            throw new \DomainException('Archived projects cannot be modified until restored.');
        }

        $comment->setTask($task);
        $comment->setAuthor($author);

        $this->entityManager->persist($comment);
        $this->activityLogger->logCommentAdded($task, $author);
        $this->entityManager->flush();

        return $comment;
    }
}
