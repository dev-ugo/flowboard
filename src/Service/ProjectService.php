<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Project;
use App\Entity\Workspace;
use Doctrine\ORM\EntityManagerInterface;

final readonly class ProjectService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function createProject(Project $project, Workspace $workspace): Project
    {
        $project->setWorkspace($workspace);
        $project->touch();

        $this->entityManager->persist($project);
        $this->entityManager->flush();

        return $project;
    }

    public function updateProject(Project $project): void
    {
        if ($project->isArchived()) {
            throw new \DomainException('Archived projects cannot be modified until restored.');
        }

        $project->touch();
        $this->entityManager->flush();
    }

    public function archiveProject(Project $project): void
    {
        if (!$project->isArchived()) {
            $project->archive();
            $this->entityManager->flush();
        }
    }

    public function restoreProject(Project $project): void
    {
        if ($project->isArchived()) {
            $project->restore();
            $this->entityManager->flush();
        }
    }

    public function deleteProject(Project $project): void
    {
        $this->entityManager->remove($project);
        $this->entityManager->flush();
    }
}
