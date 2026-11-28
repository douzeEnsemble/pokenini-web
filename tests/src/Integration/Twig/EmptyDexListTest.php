<?php

declare(strict_types=1);

namespace App\Tests\Integration\Twig;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Translation\LocaleSwitcher;
use Twig\Environment;

/**
 * The message shown instead of an empty list of dex.
 *
 * @internal
 */
#[CoversNothing]
final class EmptyDexListTest extends KernelTestCase
{
    #[Test]
    public function linksToTheTrainerSpaceAndEscapesTheTranslation(): void
    {
        $html = $this->render('albums');

        $this->assertStringContainsString('<a href="/fr/trainer">espace dresseur</a>', $html);
        $this->assertStringContainsString('Y&#039;a pas d&#039;album', $html);
    }

    #[Test]
    public function escapesTheMessageOfTheElections(): void
    {
        $html = $this->render('elections');

        $this->assertStringContainsString('<p>Y&#039;a pas d&#039;album à afficher pour des élections.</p>', $html);
    }

    private function render(string $type): string
    {
        self::getContainer()->get(LocaleSwitcher::class)->setLocale('fr');
        self::getContainer()->get(RouterInterface::class)->getContext()->setParameter('_locale', 'fr');

        return self::getContainer()->get(Environment::class)
            ->createTemplate('{% import "AlbumDexList/_macro.html.twig" as list %}{{ list.none(type) }}')
            ->render(['type' => $type])
        ;
    }
}
