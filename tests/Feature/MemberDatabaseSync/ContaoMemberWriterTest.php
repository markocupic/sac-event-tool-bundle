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

namespace Markocupic\SacEventToolBundle\Tests\Feature\MemberDatabaseSync;

use Contao\FrontendUser;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Driver\Result as DriverResult;
use Doctrine\DBAL\Result;
use Markocupic\SacEventToolBundle\Feature\MemberDatabaseSync\ContaoMemberWriter;
use Markocupic\SacEventToolBundle\Feature\MemberDatabaseSync\SyncLogger;
use PHPUnit\Framework\TestCase;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactory;
use Symfony\Component\PasswordHasher\Hasher\PlaintextPasswordHasher;

class ContaoMemberWriterTest extends TestCase
{
    public function testSyncFromTempTableInsertsNewMember(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection
            ->method('executeQuery')
            ->willReturn($this->streamResult([
                ['id' => 1, 'sacMemberId' => 123, 'firstname' => 'Hans', 'lastname' => 'Muster'],
            ]))
        ;

        // Member does not exist in tl_member yet.
        $connection
            ->method('fetchOne')
            ->willReturn(false)
        ;

        $captured = null;
        $connection
            ->expects($this->once())
            ->method('insert')
            ->with(
                'tl_member',
                $this->callback(
                    static function (array $record) use (&$captured): bool {
                        $captured = $record;

                        return true;
                    },
                ),
            )
            ->willReturn(1)
        ;

        $logger = new SyncLogger();

        $this->writer($connection)->syncFromTempTable($logger);

        $this->assertSame(1, $logger->toArray()['countProcessed']);
        $this->assertCount(1, $logger->getInsertMessages());
        $this->assertStringContainsString('Hans Muster', $logger->getInsertMessages()[0]);
        $this->assertStringContainsString('123', $logger->getInsertMessages()[0]);

        // The primary key of the temp table must not be carried over.
        $this->assertArrayNotHasKey('id', $captured);
        // Insert enriches the record with account defaults.
        $this->assertSame(1, $captured['isSacMember']);
        $this->assertSame(1, $captured['login']);
        $this->assertSame(0, $captured['disable']);
        $this->assertArrayHasKey('dateAdded', $captured);
        $this->assertNotEmpty($captured['password']);
    }

    public function testSyncFromTempTableUpdatesExistingMember(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection
            ->method('executeQuery')
            ->willReturn($this->streamResult([
                ['id' => 1, 'sacMemberId' => 123, 'firstname' => 'Hans', 'lastname' => 'Muster'],
            ]))
        ;

        // Member already exists -> update path.
        $connection
            ->method('fetchOne')
            ->willReturn(55)
        ;

        // Main update + tstamp update.
        $connection
            ->expects($this->exactly(2))
            ->method('update')
            ->willReturn(1)
        ;

        $logger = new SyncLogger();

        $this->writer($connection)->syncFromTempTable($logger);

        $this->assertSame(1, $logger->toArray()['countProcessed']);
        $this->assertCount(1, $logger->getUpdateMessages());
        $this->assertStringContainsString('Hans Muster', $logger->getUpdateMessages()[0]);
    }

    public function testDisableNonMembersThrowsWhenThresholdExceeded(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection
            ->method('fetchOne')
            ->willReturn(100) // total members
        ;

        $connection
            ->method('fetchFirstColumn')
            ->willReturn(range(1, 8)) // 8 % > 7 %
        ;

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Aborting sync process');

        $this->writer($connection)->disableNonMembers(new SyncLogger());
    }

    public function testDisableNonMembersDisablesAndLogs(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection
            ->method('fetchOne')
            ->willReturn(100) // total members
        ;

        $connection
            ->method('fetchFirstColumn')
            ->willReturn([10, 20]) // 2 % < 7 %
        ;

        $connection
            ->method('update')
            ->willReturn(1)
        ;

        $connection
            ->method('fetchAssociative')
            ->willReturnCallback(
                static fn (string $sql, array $params): array => [
                    'firstname' => 'First'.$params[0],
                    'lastname' => 'Last'.$params[0],
                    'sacMemberId' => $params[0] * 1000,
                ],
            )
        ;

        $logger = new SyncLogger();

        $this->writer($connection)->disableNonMembers($logger);

        $this->assertCount(2, $logger->getDisabledMessages());
        $this->assertStringContainsString('First10 Last10', $logger->getDisabledMessages()[0]);
    }

    public function testDisableNonMembersRemovesTheSection(): void
    {
        $updates = [];

        $connection = $this->createMock(Connection::class);
        $connection
            ->method('fetchOne')
            ->willReturn(100)
        ;

        $connection
            ->method('fetchFirstColumn')
            ->willReturn([10])
        ;

        $connection
            ->method('update')
            ->willReturnCallback(
                static function (string $table, array $data, array $criteria) use (&$updates): int {
                    $updates[] = [$table, $data, $criteria];

                    return 1;
                },
            )
        ;

        $connection
            ->method('fetchAssociative')
            ->willReturn(['firstname' => 'Hans', 'lastname' => 'Muster', 'sacMemberId' => 123456])
        ;

        $this->writer($connection)->disableNonMembers(new SyncLogger());

        $this->assertCount(1, $updates);
        $this->assertSame('tl_member', $updates[0][0]);
        $this->assertSame(['id' => 10], $updates[0][2]);
        $this->assertSame(1, $updates[0][1]['disable']);
        $this->assertSame(0, $updates[0][1]['isSacMember']);
        $this->assertSame(0, $updates[0][1]['login']);
        $this->assertSame('a:0:{}', $updates[0][1]['sectionId']);
        $this->assertSame([], unserialize($updates[0][1]['sectionId']));
    }

    public function testDisableNonMembersRemovesTheSectionOfMembersDisabledEarlier(): void
    {
        $statements = [];

        $connection = $this->createMock(Connection::class);
        $connection
            ->method('fetchOne')
            ->willReturn(100)
        ;

        // Nobody to disable in this run
        $connection
            ->method('fetchFirstColumn')
            ->willReturn([])
        ;

        $connection
            ->expects($this->never())
            ->method('update')
        ;

        $connection
            ->expects($this->once())
            ->method('executeStatement')
            ->willReturnCallback(
                static function (string $sql, array $params) use (&$statements): int {
                    $statements[] = [$sql, $params];

                    return 42;
                },
            )
        ;

        $logger = new SyncLogger();

        $this->writer($connection)->disableNonMembers($logger);

        [$sql, $params] = $statements[0];

        $this->assertStringStartsWith('UPDATE tl_member AS m SET m.sectionId = ?', $sql);
        $this->assertStringContainsString('NOT EXISTS (SELECT 1 FROM', $sql, 'Only members that are not part of the CSV dump');
        $this->assertStringContainsString('m.sectionId IS NOT NULL AND m.sectionId NOT IN (?, ?)', $sql, 'Only members that still have a section');
        $this->assertStringNotContainsString('disable', $sql, 'Independent of the disable flag');
        $this->assertSame('a:0:{}', $params[0]);
        $this->assertSame(['', 'a:0:{}'], [$params[2], $params[3]]);

        $this->assertCount(0, $logger->getDisabledMessages(), 'The members are not logged one by one');
        $this->assertCount(1, $logger->getMessages());
        $this->assertStringContainsString('from 42 former SAC member(s)', $logger->getMessages()[0]);
    }

    public function testDisableNonMembersDoesNotLogIfNoSectionHasBeenRemoved(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection
            ->method('fetchOne')
            ->willReturn(100)
        ;

        $connection
            ->method('fetchFirstColumn')
            ->willReturn([])
        ;

        $connection
            ->expects($this->once())
            ->method('executeStatement')
            ->willReturn(0)
        ;

        $logger = new SyncLogger();

        $this->writer($connection)->disableNonMembers($logger);

        $this->assertCount(0, $logger->getMessages());
    }

    public function testDisableNonMembersDoesNotRemoveSectionsWhenThresholdExceeded(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection
            ->method('fetchOne')
            ->willReturn(100)
        ;

        $connection
            ->method('fetchFirstColumn')
            ->willReturn(range(1, 8)) // 8 % > 7 %
        ;

        // A broken import must not remove the sections
        $connection
            ->expects($this->never())
            ->method('executeStatement')
        ;

        $connection
            ->expects($this->never())
            ->method('update')
        ;

        try {
            $this->writer($connection)->disableNonMembers(new SyncLogger());
            $this->fail('The sync has not been aborted.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Aborting sync process', $e->getMessage());
        }
    }

    public function testDisableNonMembersReturnsEarlyWhenNoMembers(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection
            ->method('fetchOne')
            ->willReturn(0)
        ;

        $connection
            ->expects($this->never())
            ->method('fetchFirstColumn')
        ;

        $this->writer($connection)->disableNonMembers(new SyncLogger());
    }

    public function testPopulateMissingPasswordsUpdatesEveryMemberWithoutPassword(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection
            ->method('fetchFirstColumn')
            ->willReturn([3, 7])
        ;

        $updates = [];
        $connection
            ->expects($this->exactly(2))
            ->method('update')
            ->willReturnCallback(
                static function (string $table, array $set, array $criteria) use (&$updates): int {
                    $updates[] = ['set' => $set, 'criteria' => $criteria];

                    return 1;
                },
            )
        ;

        $this->writer($connection)->populateMissingPasswords(20);

        $this->assertCount(2, $updates);
        $this->assertNotEmpty($updates[0]['set']['password']);
        $this->assertArrayHasKey('tstamp', $updates[0]['set']);
        $this->assertSame(3, $updates[0]['criteria']['id']);
        $this->assertSame(7, $updates[1]['criteria']['id']);
    }

    private function writer(Connection $connection): ContaoMemberWriter
    {
        $hasherFactory = new PasswordHasherFactory([
            FrontendUser::class => new PlaintextPasswordHasher(),
        ]);

        return new ContaoMemberWriter($connection, $hasherFactory);
    }

    /**
     * Builds a real DBAL Result backed by a stubbed driver result, so iterateAssociative() works.
     *
     * @param array<int, array<string, mixed>> $rows
     */
    private function streamResult(array $rows): Result
    {
        $driverResult = $this->createMock(DriverResult::class);
        $driverResult
            ->method('fetchAssociative')
            ->willReturnOnConsecutiveCalls(...array_merge($rows, [false]))
        ;

        return new Result($driverResult, $this->createMock(Connection::class));
    }
}
