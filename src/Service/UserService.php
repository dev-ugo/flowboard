<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final readonly class UserService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function register(User $user, #[\SensitiveParameter] string $plainPassword): void
    {
        $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));
        $user->touch();

        $this->entityManager->persist($user);
        $this->entityManager->flush();
    }

    public function updateProfile(User $user): void
    {
        $user->touch();
        $this->entityManager->flush();
    }

    public function changePassword(User $user, #[\SensitiveParameter] string $newPlainPassword): void
    {
        $user->setPassword($this->passwordHasher->hashPassword($user, $newPlainPassword));
        $user->touch();
        $this->entityManager->flush();
    }
}
