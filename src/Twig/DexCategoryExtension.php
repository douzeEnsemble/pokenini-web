<?php

declare(strict_types=1);

namespace App\Twig;

use App\ResponseObject\Common\DexCategorizedInterface;
use App\ResponseObject\Common\DexCategory;
use App\Service\DexCategoryGroupService;
use Twig\Attribute\AsTwigFilter;

/**
 * Group the dex of a list by category.
 */
final class DexCategoryExtension
{
    public function __construct(private readonly DexCategoryGroupService $service) {}

    /**
     * @see DexCategoryGroupService::group()
     *
     * @param iterable<DexCategorizedInterface> $items
     *
     * @return list<array{category: ?DexCategory, items: list<DexCategorizedInterface>}>
     */
    #[AsTwigFilter('dex_category_groups')]
    public function group(iterable $items): array
    {
        return $this->service->group($items);
    }
}
