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

namespace Markocupic\SacEventToolBundle\EventListener;

use Contao\CoreBundle\Event\MenuEvent;
use Contao\CoreBundle\Security\ContaoCorePermissions;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Adds a backend module that is served by its own controller (route) to the backend menu.
 *
 * Such modules are registered in $GLOBALS['BE_MOD'] with "hideInNavigation", so they can
 * be enabled in the user groups, but Contao does not link them to "contao?do=…".
 * The menu entry is only shown to admins and to users who are allowed to access the module.
 */
abstract readonly class AbstractBackendModuleMenuListener
{
    public function __construct(
        private RequestStack $requestStack,
        private RouterInterface $router,
        private Security $security,
        private TranslatorInterface $translator,
    ) {
    }

    public function __invoke(MenuEvent $event): void
    {
        $tree = $event->getTree();

        if ('mainMenu' !== $tree->getName()) {
            return;
        }

        $type = $this->getModuleType();

        if (!$this->security->isGranted('ROLE_ADMIN') && !$this->security->isGranted(ContaoCorePermissions::USER_CAN_ACCESS_MODULE, $type)) {
            return;
        }

        $category = $tree->getChild($this->getModuleCategory());

        if (null === $category) {
            return;
        }

        $controller = $this->getControllerClass();

        $node = $event->getFactory()
            ->createItem($type)
            ->setUri($this->router->generate($controller))
            ->setLabel($this->translator->trans('MOD.'.$type.'.0', [], 'contao_modules'))
            ->setLinkAttribute('title', $this->translator->trans('MOD.'.$type.'.1', [], 'contao_modules'))
            ->setLinkAttribute('class', $type)
            ->setLinkAttribute('data-turbo-prefetch', 'false')
            ->setCurrent($controller === $this->requestStack->getCurrentRequest()?->attributes->get('_controller'))
        ;

        $category->addChild($node);
    }

    /**
     * The key of the module in $GLOBALS['BE_MOD'][<category>].
     */
    abstract protected function getModuleType(): string;

    /**
     * The key of the menu group in $GLOBALS['BE_MOD'].
     */
    abstract protected function getModuleCategory(): string;

    /**
     * The controller class, which is also the name of its route.
     *
     * @return class-string
     */
    abstract protected function getControllerClass(): string;
}
