<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Tests\Functional\DatabaseTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class NavigationControllerTest extends DatabaseTestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function protectedRoutesProvider(): iterable
    {
        yield 'dashboard' => ['/', 'Welcome back'];
        yield 'my tasks' => ['/my-tasks', 'My Tasks'];
        yield 'projects' => ['/projects', 'Projects'];
        yield 'workspace settings' => ['/workspace/settings', 'Workspace Settings'];
        yield 'profile' => ['/profile', 'Profile'];
    }

    #[DataProvider('protectedRoutesProvider')]
    public function testAnonymousUserIsRedirectedToLogin(string $path, string $expectedHeading): void
    {
        $this->client->request('GET', $path);
        self::assertResponseRedirects('http://localhost/login');
    }

    #[DataProvider('protectedRoutesProvider')]
    public function testAuthenticatedUserCanAccessMainNavigationPages(string $path, string $expectedHeading): void
    {
        $user = $this->createUser();
        $this->client->loginUser($user);

        $this->client->request('GET', $path);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', $expectedHeading);
    }
}
