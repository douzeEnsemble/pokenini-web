<?php

declare(strict_types=1);

namespace App\Tests\Unit\Twig;

use App\Service\AppVersionService;
use App\Twig\AppExtension;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Twig\Extension\AttributeExtension;
use Twig\Node\Node;

/**
 * @internal
 */
#[CoversClass(AppExtension::class)]
final class AppExtensionTest extends TestCase
{
    #[Test]
    public function declaresFilters(): void
    {
        $declared = [];
        foreach (new AttributeExtension(AppExtension::class)->getFilters() as $filter) {
            $declared[$filter->getName()] = $filter->getCallable();
        }

        $this->assertSame(
            [
                'ksort' => [AppExtension::class, 'ksort'],
                'sha1' => [AppExtension::class, 'sha1'],
                'htmlNl2br' => [AppExtension::class, 'htmlNl2br'],
            ],
            $declared,
        );
    }

    #[Test]
    public function declaresFunctions(): void
    {
        $declared = [];
        foreach (new AttributeExtension(AppExtension::class)->getFunctions() as $function) {
            $declared[$function->getName()] = $function->getCallable();
        }

        $this->assertSame(
            [
                'version' => [AppExtension::class, 'getVersion'],
            ],
            $declared,
        );
    }

    #[Test]
    public function onlyHtmlNl2brIsSafeForHtml(): void
    {
        $safe = [];
        foreach (new AttributeExtension(AppExtension::class)->getFilters() as $filter) {
            $safe[$filter->getName()] = $filter->getSafe(new Node());
        }

        $this->assertSame(['ksort' => [], 'sha1' => [], 'htmlNl2br' => ['html']], $safe);
    }

    #[Test]
    public function ksort(): void
    {
        $extension = new AppExtension($this->createStub(AppVersionService::class));

        $data = [
            'b' => 1,
            'a' => 2,
            'c' => 3,
        ];

        $this->assertSame(
            [
                'a' => 2,
                'b' => 1,
                'c' => 3,
            ],
            $extension->ksort($data)
        );
    }

    #[Test]
    public function sha1(): void
    {
        $extension = new AppExtension($this->createStub(AppVersionService::class));

        $this->assertSame('0b9c2625dc21ef05f6ad4ddf47c5f203837aa32c', $extension->sha1('toto'));
        $this->assertSame('f7e79ca8eb0b31ee4d5d6c181416667ffee528ed', $extension->sha1('titi'));
    }

    #[Test]
    public function htmlNl2br(): void
    {
        $extension = new AppExtension($this->createStub(AppVersionService::class));

        $this->assertSame("a<br>\nb", $extension->htmlNl2br("a\nb"));
    }

    #[Test]
    public function version(): void
    {
        $versionService = $this->createMock(AppVersionService::class);
        $versionService
            ->expects($this->once())
            ->method('getVersion')
            ->with('version')
            ->willReturn('1.2.12')
        ;

        $extension = new AppExtension($versionService);

        $this->assertSame('1.2.12', $extension->getVersion());
    }

    #[Test]
    public function versionDelegatesToService(): void
    {
        $versionService = $this->createMock(AppVersionService::class);
        $versionService
            ->expects($this->once())
            ->method('getVersion')
            ->with('changelog')
            ->willReturn('some-value')
        ;

        $extension = new AppExtension($versionService);

        $this->assertSame('some-value', $extension->getVersion('changelog'));
    }
}
