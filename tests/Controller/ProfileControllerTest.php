<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Repository\UserRepository;
use App\Tests\Functional\DatabaseTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class ProfileControllerTest extends DatabaseTestCase
{
    public function testUserCanUpdateProfileInformation(): void
    {
        $user = $this->createUser('jane@example.com', 'Jane Doe', 'SecretPass123!');
        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/profile');
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Save changes')->form([
            'profile_form[fullName]' => 'Jane Updated',
            'profile_form[email]' => 'jane.updated@example.com',
        ]);

        $this->client->submit($form);
        self::assertResponseRedirects('/profile');

        $this->client->followRedirect();
        self::assertSelectorTextContains('[role="status"]', 'Your profile has been updated.');

        $this->entityManager->clear();
        /** @var UserRepository $userRepository */
        $userRepository = static::getContainer()->get(UserRepository::class);
        $updatedUser = $userRepository->find($user->getId());

        self::assertNotNull($updatedUser);
        self::assertSame('Jane Updated', $updatedUser->getFullName());
        self::assertSame('jane.updated@example.com', $updatedUser->getEmail());
    }

    public function testUserCanChangePassword(): void
    {
        $user = $this->createUser('jane@example.com', 'Jane Doe', 'OldPassword123!');
        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/profile');
        $form = $crawler->selectButton('Update password')->form([
            'change_password_form[currentPassword]' => 'OldPassword123!',
            'change_password_form[newPassword][first]' => 'NewPassword456!',
            'change_password_form[newPassword][second]' => 'NewPassword456!',
        ]);

        $this->client->submit($form);
        self::assertResponseRedirects('/profile');

        $this->client->followRedirect();
        self::assertSelectorTextContains('[role="status"]', 'Your password has been updated.');

        $this->entityManager->clear();
        /** @var UserRepository $userRepository */
        $userRepository = static::getContainer()->get(UserRepository::class);
        $updatedUser = $userRepository->find($user->getId());

        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        self::assertNotNull($updatedUser);
        self::assertTrue($hasher->isPasswordValid($updatedUser, 'NewPassword456!'));
        self::assertFalse($hasher->isPasswordValid($updatedUser, 'OldPassword123!'));
    }

    public function testPasswordChangeRejectsWrongCurrentPassword(): void
    {
        $user = $this->createUser('jane@example.com', 'Jane Doe', 'OldPassword123!');
        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/profile');
        $form = $crawler->selectButton('Update password')->form([
            'change_password_form[currentPassword]' => 'WrongCurrentPass!',
            'change_password_form[newPassword][first]' => 'NewPassword456!',
            'change_password_form[newPassword][second]' => 'NewPassword456!',
        ]);

        $this->client->submit($form);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Your current password is incorrect.');
    }

    public function testInvalidEmailUpdateKeepsUserAuthenticatedAndUnchanged(): void
    {
        $jane = $this->createUser('jane@example.com', 'Jane Doe', 'SecretPass123!');
        $this->createUser('taken@example.com', 'Other User', 'SecretPass123!');
        $this->client->loginUser($jane);

        $crawler = $this->client->request('GET', '/profile');
        $form = $crawler->selectButton('Save changes')->form([
            'profile_form[fullName]' => 'Jane Doe',
            'profile_form[email]' => 'taken@example.com',
        ]);

        $this->client->submit($form);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'There is already an account with this email address.');

        // Subsequent request must remain authenticated with the original email.
        $this->client->request('GET', '/profile');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('aside', 'jane@example.com');
    }
}
