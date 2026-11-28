<?php

declare(strict_types=1);

namespace App\Twig;

use App\Service\LocaleService;
use Twig\Attribute\AsTwigFilter;
use Twig\Attribute\AsTwigFunction;

/**
 * Choose, among a map of names indexed by locale, the one(s) to display.
 */
final class LocaleExtension
{
    public function __construct(private readonly LocaleService $localeService) {}

    /**
     * @return list<string>
     */
    #[AsTwigFunction('enabled_locales')]
    public function enabledLocales(): array
    {
        return $this->localeService->locales();
    }

    /**
     * @param null|array<string, null|string> $names
     */
    #[AsTwigFilter('localized')]
    public function localized(?array $names): string
    {
        return $this->localeService->localize($names);
    }

    /**
     * @param null|array<string, null|string> $names
     *
     * @return array<string, string>
     */
    #[AsTwigFilter('names_by_locale')]
    public function namesByLocale(?array $names): array
    {
        return $this->localeService->ordered($names);
    }

    /**
     * @param array<string, list<string>|string[]> $lists
     *
     * @return string[]
     */
    #[AsTwigFilter('localized_list')]
    public function localizedList(array $lists): array
    {
        return $this->localeService->localizeList($lists);
    }
}
