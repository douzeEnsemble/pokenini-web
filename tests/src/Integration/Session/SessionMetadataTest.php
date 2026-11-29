<?php

declare(strict_types=1);

namespace App\Tests\Integration\Session;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Checks the framework.session.metadata_update_threshold option: without it, every request writes the whole
 * session back, so a slow one erases what the others stored while it was running.
 *
 * @internal
 */
#[CoversNothing]
final class SessionMetadataTest extends KernelTestCase
{
    #[Test]
    public function aRequestDoesNotUpdateTheMetadataEveryTime(): void
    {
        self::bootKernel();

        $this->assertSame(120, self::getContainer()->getParameter('session.metadata.update_threshold'));
    }
}
