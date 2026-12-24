<?php

declare(strict_types=1);

/*
 * This file is part of SAC Event Tool Bundle.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license GPL-3.0-or-later
 * For the full copyright and license information,
 * please view the LICENSE file that was distributed with this source code.
 * @link https://github.com/markocupic/sac-event-tool-bundle
 */

namespace Markocupic\SacEventToolBundle\Tests\Feature\EventMemberExport\EventListener;

use Contao\CoreBundle\Event\MenuEvent;
use Contao\CoreBundle\Security\ContaoCorePermissions;
use Knp\Menu\MenuFactory;
use Markocupic\SacEventToolBundle\Feature\EventMemberExport\Controller\EventMemberExportController;
use Markocupic\SacEventToolBundle\Feature\EventMemberExport\EventListener\BackendMenuListener;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The shared behaviour is covered by the test of the user export menu listener.
 */
final class BackendMenuListenerTest extends TestCase
{
    public function testAddsTheMenuItemOfTheEventMemberExport(): void
    {
        $factory = new MenuFactory();
        $tree = $factory->createItem('mainMenu');
        $tree->addChild($factory->createItem('sac_be_modules'));

        $requestStack = new RequestStack();
        $requestStack->push(new Request());

        $router = $this->createMock(RouterInterface::class);
        $router
            ->expects($this->once())
            ->method('generate')
            ->with(EventMemberExportController::class)
            ->willReturn('/contao/sac_event_member_export')
        ;

        $security = $this->createMock(Security::class);
        $security
            ->method('isGranted')
            ->willReturnCallback(static fn (mixed $attribute, mixed $subject = null): bool => ContaoCorePermissions::USER_CAN_ACCESS_MODULE === $attribute && 'sac_event_member_export' === $subject)
        ;

        $translator = $this->createMock(TranslatorInterface::class);
        $translator
            ->method('trans')
            ->willReturnArgument(0)
        ;

        (new BackendMenuListener($requestStack, $router, $security, $translator))(new MenuEvent($factory, $tree));

        $item = $tree->getChild('sac_be_modules')?->getChild('sac_event_member_export');

        $this->assertNotNull($item);
        $this->assertSame('/contao/sac_event_member_export', $item->getUri());
        $this->assertSame('MOD.sac_event_member_export.0', $item->getLabel());
    }
}
