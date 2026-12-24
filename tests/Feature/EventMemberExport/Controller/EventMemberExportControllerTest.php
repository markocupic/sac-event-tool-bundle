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

namespace Markocupic\SacEventToolBundle\Tests\Feature\EventMemberExport\Controller;

use Contao\CoreBundle\Exception\AccessDeniedException;
use Contao\CoreBundle\Security\ContaoCorePermissions;
use Markocupic\SacEventToolBundle\Feature\EventMemberExport\Controller\EventMemberExportController;
use Markocupic\SacEventToolBundle\Feature\EventMemberExport\EventMemberExporter;
use Markocupic\SacEventToolBundle\Feature\EventMemberExport\EventMemberExportFormFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\Translation\TranslatorInterface;

final class EventMemberExportControllerTest extends TestCase
{
    public function testDeniesAccessWithoutThePermissionForTheModule(): void
    {
        $checked = [];

        $security = $this->createMock(Security::class);
        $security
            ->method('isGranted')
            ->willReturnCallback(
                static function (mixed $attribute, mixed $subject = null) use (&$checked): bool {
                    $checked[] = [$attribute, $subject];

                    return false;
                },
            )
        ;

        $exporter = $this->createMock(EventMemberExporter::class);
        $exporter
            ->expects($this->never())
            ->method('createResponse')
        ;

        $formFactory = $this->createMock(EventMemberExportFormFactory::class);
        $formFactory
            ->expects($this->never())
            ->method('create')
        ;

        $controller = new EventMemberExportController($exporter, $formFactory, $security, $this->createMock(TranslatorInterface::class));

        try {
            $controller(new Request(['submit' => '1', 'startDate' => '01.10.2026', 'endDate' => '31.10.2026']));
            $this->fail('The access has not been denied.');
        } catch (AccessDeniedException) {
            $this->assertSame([['ROLE_ADMIN', null], [ContaoCorePermissions::USER_CAN_ACCESS_MODULE, 'sac_event_member_export']], $checked);
        }
    }
}
