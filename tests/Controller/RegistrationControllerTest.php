<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Tests\Functional\DatabaseTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class RegistrationControllerTest extends DatabaseTestCase
{
    public function testUserCanRegisterAndIsLoggedIn(): void
    {
        $crawler = $this->client->request('GET', '/register');
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Create account')->form([
            'registration_form[fullName]' => 'Alice Martin',
            'registration_form[email]' => 'Alice.Martin@Example.com',
            'registration_form[plainPassword][first]' => 'StrongPass123!',
            'registration_form[plainPassword][second]' => 'StrongPass123!',
        ]);

        $this->client->submit($form);
        self::assertResponseRedirects('/');

        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Welcome back, Alice Martin');

        /** @var UserRepository $userRepository */
        $userRepository = static::getContainer()->get(UserRepository::class);
        $user = $userRepository->findOneBy(['email' => 'alice.martin@example.com']);

        self::assertInstanceOf(User::class, $user);
        self::assertSame('Alice Martin', $user->getFullName());
        self::assertNotSame('StrongPass123!', $user->getPassword());

        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        self::assertTrue($hasher->isPasswordValid($user, 'StrongPass123!'));
    }

    public function testRegistrationRejectsDuplicateEmail(): void
    {
        $this->createUser('existing@example.com', 'Existing User');

        $crawler = $this->client->request('GET', '/register');
        $form = $crawler->selectButton('Create account')->form([
            'registration_form[fullName]' => 'Another User',
            'registration_form[email]' => 'existing@example.com',
            'registration_form[plainPassword][first]' => 'StrongPass123!',
            'registration_form[plainPassword][second]' => 'StrongPass123!',
        ]);

        $this->client->submit($form);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'There is already an account with this email address.');
    }

    public function testRegistrationRejectsShortPassword(): void
    {
        $crawler = $this->client->request('GET', '/register');
        $form = $crawler->selectButton('Create account')->form([
            'registration_form[fullName]' => 'Bob Smith',
            'registration_form[email]' => 'bob@example.com',
            'registration_form[plainPassword][first]' => 'short',
            'registration_form[plainPassword][second]' => 'short',
        ]);

        $this->client->submit($form);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'at least 8 characters');
    }

    public function testAuthenticatedUserIsRedirectedFromRegister(): void
    {
        $user = $this->createUser();
        $this->client->loginUser($user);

        $this->client->request('GET', '/register');
        self::assertResponseRedirects('/');
    }
}
