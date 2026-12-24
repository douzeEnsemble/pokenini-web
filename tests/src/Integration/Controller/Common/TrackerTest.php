<?php

declare(strict_types=1);

namespace App\Tests\Integration\Controller\Common;

use App\Tests\Common\Traits\TestNavTrait;
use App\Tests\Utils\GetUserToken;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * @internal
 */
#[CoversNothing]
final class TrackerTest extends WebTestCase
{
    use TestNavTrait;

    #[Test]
    public function trackerAsGuest(): void
    {
        $client = self::createClient();

        $crawler = $client->request('GET', '/fr');

        $this->assertTarteAuCitron($crawler);
        $this->assertMatomo($crawler);

        $this->assertStringNotContainsString(
            "_paq.push(['setCustomDimension",
            $crawler->outerHtml()
        );
        $this->assertStringNotContainsString(
            "_paq.push(['setUserId'",
            $crawler->outerHtml()
        );
    }

    #[Test]
    public function trackerAsAdmin(): void
    {
        $client = self::createClient();

        $user = GetUserToken::getFakeUserToken('8764532', 'TestProvider');
        $user->addTrainerRole();
        $user->addAdminRole();
        $client->loginUser($user, 'web');

        $crawler = $client->request('GET', '/fr/album/dex');

        $this->assertTarteAuCitron($crawler);
        $this->assertMatomo($crawler);

        $this->assertStringContainsString(
            "_paq.push(['setCustomDimension', customDimensionId = 1, customDimensionValue = 'admin']);",
            $crawler->outerHtml()
        );
        $this->assertStringContainsString(
            "_paq.push(['setUserId', '159bb9b6d090a313087d2f26135970c2db49ee72']);",
            $crawler->outerHtml()
        );
    }

    #[Test]
    public function trackerAsCollector(): void
    {
        $client = self::createClient();

        $user = GetUserToken::getFakeUserToken('4568465464', 'TestProvider');
        $user->addTrainerRole();
        $user->addCollectorRole();
        $client->loginUser($user, 'web');

        $crawler = $client->request('GET', '/fr/album/dex');

        $this->assertTarteAuCitron($crawler);
        $this->assertMatomo($crawler);

        $this->assertStringContainsString(
            "_paq.push(['setCustomDimension', customDimensionId = 1, customDimensionValue = 'collector']);",
            $crawler->outerHtml()
        );
        $this->assertStringContainsString(
            "_paq.push(['setUserId', '13dde860e25a0f972170570d25f48e10cacd5cb3']);",
            $crawler->outerHtml()
        );
    }

    #[Test]
    public function trackerAsTrainer(): void
    {
        $client = self::createClient();

        $user = GetUserToken::getFakeUserToken('daz5d4az6d4a6z4d6az5d', 'TestProvider');
        $user->addTrainerRole();
        $client->loginUser($user, 'web');

        $crawler = $client->request('GET', '/fr/album/dex');

        $this->assertTarteAuCitron($crawler);
        $this->assertMatomo($crawler);

        $this->assertStringContainsString(
            "_paq.push(['setCustomDimension', customDimensionId = 1, customDimensionValue = 'trainer']);",
            $crawler->outerHtml()
        );
        $this->assertStringContainsString(
            "_paq.push(['setUserId', '88f4a8011adfd1868148addb265ef2683fdf40d8']);",
            $crawler->outerHtml()
        );
    }

    private function assertTarteAuCitron(Crawler $crawler): void
    {
        $this->assertStringContainsString(
            '<script src="/lib/tarteaucitron/tarteaucitron.min.js"></script>',
            $crawler->outerHtml()
        );
        $this->assertStringContainsString('tarteaucitron.init({', $crawler->outerHtml());
    }

    private function assertMatomo(Crawler $crawler): void
    {
        $this->assertStringContainsString('tarteaucitron.user.matomoId = 3;', $crawler->outerHtml());
        $this->assertStringContainsString(
            "tarteaucitron.user.matomoHost = 'http://moco.matomo.gbl/';",
            $crawler->outerHtml()
        );
        $this->assertStringContainsString(
            "tarteaucitron.user.matomoCustomJSPath = 'http://moco.matomo.gbl/matomo.js';",
            $crawler->outerHtml()
        );
    }
}
