<?php

declare(strict_types=1);

namespace App\Tests\Unit\Twig;

use App\Service\LocaleService;
use App\Twig\LocaleExtension;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Twig\Extension\AttributeExtension;

/**
 * @internal
 */
#[CoversClass(LocaleExtension::class)]
final class LocaleExtensionTest extends TestCase
{
    #[Test]
    public function declaresFilters(): void
    {
        $declared = [];
        foreach (new AttributeExtension(LocaleExtension::class)->getFilters() as $filter) {
            $declared[$filter->getName()] = $filter->getCallable();
        }

        $this->assertSame(
            [
                'localized' => [LocaleExtension::class, 'localized'],
                'names_by_locale' => [LocaleExtension::class, 'namesByLocale'],
                'localized_list' => [LocaleExtension::class, 'localizedList'],
            ],
            $declared,
        );
    }

    #[Test]
    public function declaresFunctions(): void
    {
        $declared = [];
        foreach (new AttributeExtension(LocaleExtension::class)->getFunctions() as $function) {
            $declared[$function->getName()] = $function->getCallable();
        }

        $this->assertSame(
            [
                'enabled_locales' => [LocaleExtension::class, 'enabledLocales'],
            ],
            $declared,
        );
    }

    #[Test]
    public function enabledLocalesDelegatesToTheService(): void
    {
        $service = $this->createMock(LocaleService::class);
        $service->expects($this->once())->method('locales')->willReturn(['en', 'fr']);

        $this->assertSame(['en', 'fr'], new LocaleExtension($service)->enabledLocales());
    }

    #[Test]
    public function localizedDelegatesToTheService(): void
    {
        $service = $this->createMock(LocaleService::class);
        $service->expects($this->once())->method('localize')->with(['en' => 'Eevee'])->willReturn('Eevee');

        $this->assertSame('Eevee', new LocaleExtension($service)->localized(['en' => 'Eevee']));
    }

    #[Test]
    public function namesByLocaleDelegatesToTheService(): void
    {
        $service = $this->createMock(LocaleService::class);
        $service->expects($this->once())->method('ordered')->with(['en' => 'Eevee'])->willReturn(['en' => 'Eevee']);

        $this->assertSame(['en' => 'Eevee'], new LocaleExtension($service)->namesByLocale(['en' => 'Eevee']));
    }

    #[Test]
    public function localizedListDelegatesToTheService(): void
    {
        $service = $this->createMock(LocaleService::class);
        $service->expects($this->once())->method('localizeList')->with(['en' => ['a']])->willReturn(['a']);

        $this->assertSame(['a'], new LocaleExtension($service)->localizedList(['en' => ['a']]));
    }
}
