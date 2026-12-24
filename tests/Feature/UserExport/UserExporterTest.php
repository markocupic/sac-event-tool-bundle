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

namespace Markocupic\SacEventToolBundle\Tests\Feature\UserExport;

use Contao\MemberGroupModel;
use Contao\TestCase\ContaoTestCase;
use Doctrine\DBAL\Connection;
use Markocupic\SacEventToolBundle\Export\UserExportHelper;
use Markocupic\SacEventToolBundle\Feature\UserExport\UserExporter;
use Markocupic\SacEventToolBundle\Feature\UserExport\UserExportRequest;
use Markocupic\SacEventToolBundle\Feature\UserExport\UserExportType;
use Markocupic\SacEventToolBundle\Model\UserRoleModel;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\User\UserInterface;

final class UserExporterTest extends ContaoTestCase
{
    public function testExportsTheActiveBackendUsersWithTheirRoles(): void
    {
        $rows = [['id' => 1, 'lastname' => 'Muster']];
        $records = [['ID', 'Nachname'], ['1', 'Muster']];
        $sql = null;
        $params = null;

        $connection = $this->createMock(Connection::class);
        $connection
            ->expects($this->once())
            ->method('iterateAssociative')
            ->willReturnCallback(
                static function (string $query, array $queryParams) use (&$sql, &$params, $rows): \Traversable {
                    $sql = $query;
                    $params = $queryParams;

                    return new \ArrayIterator($rows);
                },
            )
        ;

        $helper = $this->createMock(UserExportHelper::class);
        $helper
            ->expects($this->once())
            ->method('buildRecords')
            ->with(
                $this->callback(static fn (iterable $iterable): bool => $rows === iterator_to_array($iterable)),
                'tl_user',
                UserExportType::UserRoles->getColumns(),
                'userRole',
                ['3', '5'],
                UserRoleModel::class,
                true,
            )
            ->willReturn($records)
        ;

        $exporter = new UserExporter($connection, $this->createMock(Security::class), $helper);

        $before = time();
        $result = $exporter->buildRecords(new UserExportRequest(UserExportType::UserRoles, ['3', '5'], true));
        $after = time();

        $this->assertSame($records, $result);
        $this->assertStringContainsString('FROM tl_user', (string) $sql);
        $this->assertStringContainsString('disable = 0', (string) $sql, 'Only active users are exported');
        $this->assertCount(2, $params);
        $this->assertSame($params[0], $params[1]);
        $this->assertGreaterThanOrEqual($before, $params[0]);
        $this->assertLessThanOrEqual($after, $params[0]);
    }

    public function testExportsTheSacMembersWithTheirGroups(): void
    {
        $sql = null;
        $params = null;

        $connection = $this->createMock(Connection::class);
        $connection
            ->expects($this->once())
            ->method('iterateAssociative')
            ->willReturnCallback(
                static function (string $query, array $queryParams) use (&$sql, &$params): \Traversable {
                    $sql = $query;
                    $params = $queryParams;

                    return new \ArrayIterator([]);
                },
            )
        ;

        $helper = $this->createMock(UserExportHelper::class);
        $helper
            ->expects($this->once())
            ->method('buildRecords')
            ->with($this->anything(), 'tl_member', UserExportType::MemberGroups->getColumns(), 'groups', [], MemberGroupModel::class, false)
            ->willReturn([['ID']])
        ;

        $exporter = new UserExporter($connection, $this->createMock(Security::class), $helper);

        $this->assertSame([['ID']], $exporter->buildRecords(new UserExportRequest(UserExportType::MemberGroups)));
        $this->assertStringContainsString('FROM tl_member', (string) $sql);
        $this->assertStringContainsString('isSacMember = ?', (string) $sql);
        $this->assertSame([1], $params);
    }

    public function testCreatesTheResponseAndLogsTheExport(): void
    {
        $records = [['ID'], ['1'], ['2']];
        $response = new Response('csv');

        $connection = $this->createMock(Connection::class);
        $connection
            ->method('iterateAssociative')
            ->willReturn(new \ArrayIterator([]))
        ;

        $helper = $this->createMock(UserExportHelper::class);
        $helper
            ->method('buildRecords')
            ->willReturn($records)
        ;
        $helper
            ->expects($this->once())
            ->method('createResponse')
            ->with($records, 'user-group-export')
            ->willReturn($response)
        ;

        $user = $this->createMock(UserInterface::class);
        $user
            ->method('getUserIdentifier')
            ->willReturn('k.jones')
        ;

        $security = $this->createMock(Security::class);
        $security
            ->method('getUser')
            ->willReturn($user)
        ;

        $logger = $this->createMock(LoggerInterface::class);
        $logger
            ->expects($this->once())
            ->method('info')
            ->with('User export "user-group-export" by "k.jones": 2 rows, filter: 3,12.', $this->arrayHasKey('contao'))
        ;

        $exporter = new UserExporter($connection, $security, $helper, $logger);

        $this->assertSame($response, $exporter->createResponse(new UserExportRequest(UserExportType::UserGroups, ['3', '12'])));
    }

    public function testLogsAnExportWithoutFilterAndWithoutUser(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection
            ->method('iterateAssociative')
            ->willReturn(new \ArrayIterator([]))
        ;

        $helper = $this->createMock(UserExportHelper::class);
        $helper
            ->method('buildRecords')
            ->willReturn([['ID']])
        ;
        $helper
            ->method('createResponse')
            ->willReturn(new Response())
        ;

        $logger = $this->createMock(LoggerInterface::class);
        $logger
            ->expects($this->once())
            ->method('info')
            ->with('User export "user-role-export" by "anonymous": 0 rows, filter: none.', $this->anything())
        ;

        (new UserExporter($connection, $this->createMock(Security::class), $helper, $logger))->createResponse(new UserExportRequest(UserExportType::UserRoles));
    }
}
