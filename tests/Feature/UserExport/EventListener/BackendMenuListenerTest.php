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

namespace Markocupic\SacEventToolBundle\Tests\Feature\UserExport\EventListener;

use Contao\CoreBundle\Event\MenuEvent;
use Contao\CoreBundle\Security\ContaoCorePermissions;
use Knp\Menu\ItemInterface;
use Knp\Menu\MenuFactory;
use Markocupic\SacEventToolBundle\Feature\UserExport\Controller\UserExportController;
use Markocupic\SacEventToolBundle\Feature\UserExport\EventListener\BackendMenuListener;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Covers AbstractBackendModuleMenuListener as well.
 */
final class BackendMenuListenerTest extends TestCase
{
    public function testAddsTheMenuItemForAdmins(): void
    {
        $tree = $this->createTree();

        $this->createListener(['ROLE_ADMIN'])($this->createEvent($tree));

        $item = $tree->getChild('sac_be_modules')?->getChild('sac_user_export');

        $this->assertNotNull($item);
        $this->assertSame('/contao/sac_user_export', $item->getUri());
        $this->assertSame('MOD.sac_user_export.0', $item->getLabel());
        $this->assertSame('MOD.sac_user_export.1', $item->getLinkAttribute('title'));
        $this->assertSame('sac_user_export', $item->getLinkAttribute('class'));
        $this->assertSame('false', $item->getLinkAttribute('data-turbo-prefetch'));
        $this->assertFalse($item->isCurrent());
    }

    public function testAddsTheMenuItemForUsersWithAccessToTheModule(): void
    {
        $tree = $this->createTree();

        $this->createListener([ContaoCorePermissions::USER_CAN_ACCESS_MODULE.'|sac_user_export'])($this->createEvent($tree));

        $this->assertNotNull($tree->getChild('sac_be_modules')?->getChild('sac_user_export'));
    }

    public function testDoesNotAddTheMenuItemWithoutAccessToTheModule(): void
    {
        $tree = $this->createTree();

        // Access to another module is not enough
        $this->createListener([ContaoCorePermissions::USER_CAN_ACCESS_MODULE.'|sac_event_member_export'])($this->createEvent($tree));

        $this->assertCount(0, $tree->getChild('sac_be_modules')?->getChildren() ?? [null]);
    }

    public function testMarksTheCurrentItem(): void
    {
        $tree = $this->createTree();
        $request = new Request();
        $request->attributes->set('_controller', UserExportController::class);

        $this->createListener(['ROLE_ADMIN'], $request)($this->createEvent($tree));

        $this->assertTrue($tree->getChild('sac_be_modules')?->getChild('sac_user_export')?->isCurrent());
    }

    public function testIgnoresOtherMenus(): void
    {
        $tree = $this->createTree('headerMenu');

        $this->createListener(['ROLE_ADMIN'])($this->createEvent($tree));

        $this->assertCount(0, $tree->getChild('sac_be_modules')?->getChildren() ?? [null]);
    }

    public function testDoesNothingIfTheMenuGroupIsMissing(): void
    {
        $factory = new MenuFactory();
        $tree = $factory->createItem('mainMenu');
        $tree->addChild($factory->createItem('system'));

        $this->createListener(['ROLE_ADMIN'])(new MenuEvent($factory, $tree));

        $this->assertCount(1, $tree->getChildren());
        $this->assertCount(0, $tree->getChild('system')?->getChildren() ?? [null]);
    }

    private function createTree(string $name = 'mainMenu'): ItemInterface
    {
        $factory = new MenuFactory();
        $tree = $factory->createItem($name);
        $tree->addChild($factory->createItem('sac_be_modules'));

        return $tree;
    }

    private function createEvent(ItemInterface $tree): MenuEvent
    {
        return new MenuEvent(new MenuFactory(), $tree);
    }

    /**
     * @param list<string> $granted "ATTRIBUTE" or "ATTRIBUTE|subject"
     */
    private function createListener(array $granted, Request|null $request = null): BackendMenuListener
    {
        $requestStack = new RequestStack();
        $requestStack->push($request ?? new Request());

        $router = $this->createMock(RouterInterface::class);
        $router
            ->method('generate')
            ->with(UserExportController::class)
            ->willReturn('/contao/sac_user_export')
        ;

        $security = $this->createMock(Security::class);
        $security
            ->method('isGranted')
            ->willReturnCallback(static fn (mixed $attribute, mixed $subject = null): bool => \in_array(null === $subject ? $attribute : $attribute.'|'.$subject, $granted, true))
        ;

        $translator = $this->createMock(TranslatorInterface::class);
        $translator
            ->method('trans')
            ->willReturnArgument(0)
        ;

        return new BackendMenuListener($requestStack, $router, $security, $translator);
    }
}
