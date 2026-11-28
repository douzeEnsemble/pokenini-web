<?php

declare(strict_types=1);

namespace App\Tests\Unit\Twig;

use App\Service\DexCategoryGroupService;
use App\Twig\DexCategoryExtension;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Twig\Extension\AttributeExtension;

/**
 * @internal
 */
#[CoversClass(DexCategoryExtension::class)]
final class DexCategoryExtensionTest extends TestCase
{
    #[Test]
    public function declaresFilters(): void
    {
        $declared = [];
        foreach (new AttributeExtension(DexCategoryExtension::class)->getFilters() as $filter) {
            $declared[$filter->getName()] = $filter->getCallable();
        }

        $this->assertSame(
            [
                'dex_category_groups' => [DexCategoryExtension::class, 'group'],
            ],
            $declared,
        );
    }

    #[Test]
    public function groupDelegatesToTheService(): void
    {
        $groups = [['category' => null, 'items' => []]];
        $service = $this->createMock(DexCategoryGroupService::class);
        $service->expects($this->once())->method('group')->with([])->willReturn($groups);

        $this->assertSame($groups, new DexCategoryExtension($service)->group([]));
    }
}
