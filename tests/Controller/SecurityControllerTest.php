<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Tests\Functional\DatabaseTestCase;

final class SecurityControllerTest extends DatabaseTestCase
{
    public function testLoginPageIsPubliclyAccessible(): void
    {
        $this->client->request('GET', '/login');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Sign in to your account');
    }

    public function testUserCanLoginAndLogoutWithCsrf(): void
    {
        $this->createUser('jane@example.com', 'Jane Doe', 'SecretPass123!');

        $crawler = $this->client->request('GET', '/login');
        $form = $crawler->selectButton('Sign in')->form([
            '_username' => 'jane@example.com',
            '_password' => 'SecretPass123!',
        ]);

        $this->client->submit($form);
        self::assertResponseRedirects('http://localhost/');

        $crawler = $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Welcome back, Jane Doe');

        // Logout via POST form with CSRF token
        $logoutForm = $crawler->selectButton('Sign out')->form();
        $this->client->submit($logoutForm);
        self::assertResponseRedirects('http://localhost/login');

        // Verify session is cleared
        $this->client->request('GET', '/');
        self::assertResponseRedirects('http://localhost/login');
    }

    public function testInvalidCredentialsFailLogin(): void
    {
        $this->createUser('jane@example.com', 'Jane Doe', 'SecretPass123!');

        $crawler = $this->client->request('GET', '/login');
        $form = $crawler->selectButton('Sign in')->form([
            '_username' => 'jane@example.com',
            '_password' => 'WrongPassword!',
        ]);

        $this->client->submit($form);
        self::assertResponseRedirects('http://localhost/login');

        $this->client->followRedirect();
        self::assertSelectorTextContains('[role="alert"]', 'Invalid credentials.');
    }

    public function testLogoutWithoutCsrfTokenIsRejected(): void
    {
        $user = $this->createUser();
        $this->client->loginUser($user);

        $this->client->request('POST', '/logout');
        self::assertResponseStatusCodeSame(403);
    }

    public function testAuthenticatedUserIsRedirectedFromLogin(): void
    {
        $user = $this->createUser();
        $this->client->loginUser($user);

        $this->client->request('GET', '/login');
        self::assertResponseRedirects('/');
    }
}
