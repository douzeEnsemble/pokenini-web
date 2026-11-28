<?php

declare(strict_types=1);

namespace App\Tests\Integration\Controller\Connect;

use App\Controller\ConnectController;
use App\Tests\Utils\GetUserToken;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * @internal
 */
#[CoversClass(ConnectController::class)]
final class LogoutTest extends WebTestCase
{
    #[Test]
    public function logoutWithTheFormOfTheNavBar(): void
    {
        $client = $this->createConnectedClient();
        $crawler = $client->request('GET', '/fr/outerroom');

        $client->submit($crawler->filter('.navbar-nav .logout-link form')->form());

        $this->assertResponseRedirects();
        $client->request('GET', '/fr/outerroom');
        $this->assertResponseStatusCodeSame(307);
    }

    #[Test]
    public function logoutIsRefusedWithAGetRequest(): void
    {
        $client = $this->createConnectedClient();

        $client->request('GET', '/fr/connect/logout');

        $this->assertResponseStatusCodeSame(405);
        $client->request('GET', '/fr/outerroom');
        $this->assertResponseIsSuccessful();
    }

    #[Test]
    public function logoutIsRefusedWithoutTheCsrfToken(): void
    {
        $client = $this->createConnectedClient();

        $client->request('POST', '/fr/connect/logout');

        $this->assertResponseStatusCodeSame(403);
        $client->request('GET', '/fr/outerroom');
        $this->assertResponseIsSuccessful();
    }

    private function createConnectedClient(): KernelBrowser
    {
        $client = self::createClient();
        $client->loginUser(GetUserToken::getFakeUserToken('121212', 'TestProvider'), 'web');

        return $client;
    }
}
