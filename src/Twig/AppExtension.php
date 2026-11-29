<?php

declare(strict_types=1);

namespace App\Twig;

use App\Service\AppVersionService;
use App\Utils\PrivacyHasher;
use Twig\Attribute\AsTwigFilter;
use Twig\Attribute\AsTwigFunction;

final class AppExtension
{
    public function __construct(private readonly AppVersionService $versionService) {}

    /**
     * @param mixed[] $array
     *
     * @return mixed[]
     */
    #[AsTwigFilter('ksort')]
    public function ksort(array $array, int $flags = SORT_REGULAR): array
    {
        ksort($array, $flags);

        return $array;
    }

    #[AsTwigFilter('sha1')]
    public function sha1(string $value): string
    {
        return PrivacyHasher::hash($value);
    }

    #[AsTwigFilter('htmlNl2br', preEscape: 'html', isSafe: ['html'])]
    public function htmlNl2br(string $value): string
    {
        return nl2br($value, false);
    }

    #[AsTwigFunction('version')]
    public function getVersion(string $filename = 'version'): string
    {
        return $this->versionService->getVersion($filename);
    }
}
