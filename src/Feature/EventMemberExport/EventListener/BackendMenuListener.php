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

namespace Markocupic\SacEventToolBundle\Feature\EventMemberExport\EventListener;

use Contao\CoreBundle\Event\ContaoCoreEvents;
use Markocupic\SacEventToolBundle\EventListener\AbstractBackendModuleMenuListener;
use Markocupic\SacEventToolBundle\Feature\EventMemberExport\Controller\EventMemberExportController;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * Adds the event member export to the backend menu (group "SAC Module").
 */
#[AsEventListener(ContaoCoreEvents::BACKEND_MENU_BUILD, priority: -255)]
readonly class BackendMenuListener extends AbstractBackendModuleMenuListener
{
    protected function getModuleType(): string
    {
        return EventMemberExportController::BACKEND_MODULE_TYPE;
    }

    protected function getModuleCategory(): string
    {
        return EventMemberExportController::BACKEND_MODULE_CATEGORY;
    }

    protected function getControllerClass(): string
    {
        return EventMemberExportController::class;
    }
}
