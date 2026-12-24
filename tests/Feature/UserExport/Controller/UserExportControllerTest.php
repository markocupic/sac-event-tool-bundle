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

namespace Markocupic\SacEventToolBundle\Tests\Feature\UserExport\Controller;

use Contao\CoreBundle\Exception\AccessDeniedException;
use Contao\CoreBundle\Security\ContaoCorePermissions;
use Markocupic\SacEventToolBundle\Feature\UserExport\Controller\UserExportController;
use Markocupic\SacEventToolBundle\Feature\UserExport\UserExporter;
use Markocupic\SacEventToolBundle\Feature\UserExport\UserExportFormFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\Translation\TranslatorInterface;

final class UserExportControllerTest extends TestCase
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

        $exporter = $this->createMock(UserExporter::class);
        $exporter
            ->expects($this->never())
            ->method('createResponse')
        ;

        $formFactory = $this->createMock(UserExportFormFactory::class);
        $formFactory
            ->expects($this->never())
            ->method('create')
        ;

        $controller = new UserExportController($security, $this->createMock(TranslatorInterface::class), $exporter, $formFactory);

        try {
            $controller(new Request(['submit' => '1', 'export-type' => 'user-role-export']));
            $this->fail('The access has not been denied.');
        } catch (AccessDeniedException) {
            $this->assertSame([['ROLE_ADMIN', null], [ContaoCorePermissions::USER_CAN_ACCESS_MODULE, 'sac_user_export']], $checked);
        }
    }
}
