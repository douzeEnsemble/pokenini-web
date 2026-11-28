<?php

declare(strict_types=1);

namespace App\Tests\Integration\Session;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Session\SessionFactoryInterface;

/**
 * Checks the framework.session.isolate_attributes option: only what is passed to set() is saved.
 *
 * @internal
 */
#[CoversNothing]
final class SessionIsolationTest extends KernelTestCase
{
    #[Test]
    public function aChangeMadeWithoutSetIsNotSaved(): void
    {
        /** @var SessionFactoryInterface $factory */
        $factory = self::getContainer()->get('session.factory');

        $value = (object) ['answer' => 'first'];

        $session = $factory->createSession();
        $session->set('round', $value);
        $value->answer = 'changed';
        $session->save();

        $reloaded = $factory->createSession();
        $reloaded->setId($session->getId());

        $this->assertEquals((object) ['answer' => 'first'], $reloaded->get('round'));
    }
}
