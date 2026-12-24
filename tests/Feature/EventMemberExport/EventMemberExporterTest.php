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

namespace Markocupic\SacEventToolBundle\Tests\Feature\EventMemberExport;

use Contao\CalendarEventsModel;
use Contao\Config;
use Contao\StringUtil;
use Contao\TestCase\ContaoTestCase;
use Doctrine\DBAL\Connection;
use Markocupic\SacEventToolBundle\Feature\EventMemberExport\EventMemberExporter;
use Markocupic\SacEventToolBundle\Feature\EventMemberExport\EventMemberExportFilter;
use Markocupic\SacEventToolBundle\Util\CalendarEventsUtil;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

final class EventMemberExporterTest extends ContaoTestCase
{
    private string $timezone;

    /**
     * The queries of the last export: [sql, params].
     *
     * @var list<array{string, array<mixed>}>
     */
    private array $queries = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->timezone = date_default_timezone_get();
        date_default_timezone_set('Europe/Zurich');

        $this->queries = [];
    }

    protected function tearDown(): void
    {
        date_default_timezone_set($this->timezone);

        parent::tearDown();
    }

    public function testBuildsTheHeadlineAndOneRowPerRegistration(): void
    {
        $filter = new EventMemberExportFilter('all', strtotime('2026-10-01 00:00:00'), strtotime('2026-10-31 23:59:59'));

        $records = $this->createExporter()->buildRecords($filter);

        $this->assertCount(4, $records, 'Headline and the three registrations of the two events with registrations');

        // The headline: translated where a translation exists, otherwise the name of the column
        $this->assertSame(\count(EventMemberExporter::COLUMNS), \count($records[0]));
        $this->assertSame('ID', $records[0][0]);
        $this->assertSame('Event-ID', $records[0][1]);
        $this->assertSame('Startdatum', $this->getColumn($records[0], 'startDate'));
        $this->assertSame('Vorname', $this->getColumn($records[0], 'firstname'));
        $this->assertSame('Telefon', $this->getColumn($records[0], 'phone'));
        $this->assertSame('eventName', $this->getColumn($records[0], 'eventName'));

        // The first registration, ordered by the query
        $this->assertSame(
            [
                'id' => '501',
                'eventId' => '10',
                'eventName' => 'Skitour Pizol',
                'startDate' => '2026-10-14',
                'endDate' => '2026-10-15',
                'organizers' => 'Stammsektion, Jugend',
                'mainInstructor' => 'Müller Jonas',
                'mountainguide' => 'mit Bergführer/in',
                'eventState' => 'Ausgebucht',
                'executionState' => '',
                'firstname' => 'Anna',
                'lastname' => 'Arnold',
                'gender' => 'female',
                'dateOfBirth' => '25.05.1990',
                'street' => 'Bergweg 1',
                'postal' => '6000',
                'city' => 'Luzern',
                'phone' => '041 111 11 11',
                'mobile' => '079 111 11 11',
                'email' => 'anna@example.com',
                'sacMemberId' => '185155',
                'bookingType' => 'onlineForm',
                'hasParticipated' => '1',
                'stateOfSubscription' => 'Bestätigt',
                'dateAdded' => '2026-09-01',
            ],
            array_combine(EventMemberExporter::COLUMNS, $records[1]),
        );

        // A guest: no SAC member id, no phone number of a member, no date of birth
        $guest = array_combine(EventMemberExporter::COLUMNS, $records[2]);

        $this->assertSame('502', $guest['id']);
        $this->assertSame('', $guest['sacMemberId']);
        $this->assertSame('', $guest['phone']);
        $this->assertSame('', $guest['dateOfBirth']);
        $this->assertSame('subscription-unknown', $guest['stateOfSubscription'], 'Falls back to the value without translation');
        $this->assertSame('0', $guest['hasParticipated']);

        // The registration of the second event
        $third = array_combine(EventMemberExporter::COLUMNS, $records[3]);

        $this->assertSame('601', $third['id']);
        $this->assertSame('11', $third['eventId']);
        $this->assertSame('', $third['organizers'], 'The event model could not be loaded');
        $this->assertSame('', $third['mainInstructor']);
        $this->assertSame('0', $third['mountainguide'], 'Falls back to the value without translation');
        $this->assertSame('', $third['eventState']);
        $this->assertSame('event_executed_like_predicted', $third['executionState']);

        // The period is passed to the query
        $this->assertSame([strtotime('2026-10-01 00:00:00'), strtotime('2026-10-31 23:59:59')], $this->queries[0][1]);
        $this->assertStringContainsString('startDate >= ? AND startDate <= ?', $this->queries[0][0]);
    }

    public function testEveryRowHasAsManyCellsAsTheHeadline(): void
    {
        $records = $this->createExporter()->buildRecords(new EventMemberExportFilter('all', 0, PHP_INT_MAX));

        foreach ($records as $record) {
            $this->assertCount(\count(EventMemberExporter::COLUMNS), $record);
            $this->assertContainsOnlyString($record);
        }
    }

    public function testFiltersByEventType(): void
    {
        $records = $this->createExporter()->buildRecords(new EventMemberExportFilter('course', 0, PHP_INT_MAX));

        $this->assertSame(['601'], array_column(\array_slice($records, 1), 0));
    }

    public function testFiltersEventsWithMountainGuide(): void
    {
        $records = $this->createExporter()->buildRecords(new EventMemberExportFilter('all', 0, PHP_INT_MAX, true));

        $this->assertSame(['501', '502'], array_column(\array_slice($records, 1), 0));
    }

    public function testOnlyReturnsTheHeadlineWithoutEvents(): void
    {
        $records = $this->createExporter([])->buildRecords(new EventMemberExportFilter('all', 0, PHP_INT_MAX));

        $this->assertCount(1, $records);
        $this->assertSame('ID', $records[0][0]);
    }

    public function testDoesNotLoadThePhoneNumbersOfGuests(): void
    {
        $this->createExporter()->buildRecords(new EventMemberExportFilter('course', 0, PHP_INT_MAX));

        $phoneQueries = array_values(array_filter($this->queries, static fn (array $query): bool => str_contains($query[0], 'FROM tl_member ')));

        $this->assertCount(1, $phoneQueries);
        $this->assertSame([[200001]], $phoneQueries[0][1]);
    }

    public function testCreatesTheCsvResponseAndLogsTheExport(): void
    {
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
            ->with('Event member export by "k.jones": 2 rows, events from 2026-10-01 to 2026-10-31, event type: tour, with mountain guide only.', $this->arrayHasKey('contao'))
        ;

        $filter = new EventMemberExportFilter('tour', strtotime('2026-10-01 00:00:00'), strtotime('2026-10-31 23:59:59'), true);

        $response = $this->createExporter(null, $security, $logger)->createResponse($filter);
        $content = (string) $response->getContent();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString(\sprintf('Event-Member-Export_%s.csv', date('Y-m-d')), (string) $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content, 'UTF-8 BOM for Excel');
        $this->assertSame(3, substr_count(trim($content), "\r\n") + 1, 'Headline and two registrations');
        $this->assertStringContainsString('Skitour Pizol', $content);
        $this->assertStringContainsString('Müller & Söhne', $content, 'The input encoding of Contao is reverted');
        $this->assertStringNotContainsString('&amp;', $content);
    }

    /**
     * @param list<string> $record
     */
    private function getColumn(array $record, string $column): string
    {
        return $record[array_search($column, EventMemberExporter::COLUMNS, true)];
    }

    /**
     * @param list<array<string, mixed>>|null $events null: two events with registrations and one without
     */
    private function createExporter(array|null $events = null, Security|null $security = null, LoggerInterface|null $logger = null): EventMemberExporter
    {
        $events ??= [
            ['id' => 10, 'eventType' => 'tour', 'startDate' => strtotime('2026-10-14 00:00:00'), 'endDate' => strtotime('2026-10-15 00:00:00'), 'mountainguide' => '1', 'eventState' => 'event_fully_booked', 'executionState' => ''],
            ['id' => 11, 'eventType' => 'course', 'startDate' => strtotime('2026-10-20 00:00:00'), 'endDate' => strtotime('2026-10-20 00:00:00'), 'mountainguide' => '0', 'eventState' => '', 'executionState' => 'event_executed_like_predicted'],
            ['id' => 12, 'eventType' => 'tour', 'startDate' => strtotime('2026-10-25 00:00:00'), 'endDate' => strtotime('2026-10-25 00:00:00'), 'mountainguide' => 2, 'eventState' => '', 'executionState' => ''],
        ];

        $registrations = [
            10 => [
                ['id' => 501, 'pid' => 10, 'eventName' => 'Skitour Pizol', 'firstname' => 'Anna', 'lastname' => 'Arnold', 'gender' => 'female', 'dateOfBirth' => strtotime('1990-05-25 00:00:00'), 'street' => 'Bergweg 1', 'postal' => '6000', 'city' => 'Luzern', 'mobile' => '079 111 11 11', 'email' => 'anna@example.com', 'sacMemberId' => '185155', 'bookingType' => 'onlineForm', 'hasParticipated' => 1, 'stateOfSubscription' => 'subscription-accepted', 'dateAdded' => strtotime('2026-09-01 12:00:00')],
                ['id' => 502, 'pid' => 10, 'eventName' => 'Skitour Pizol', 'firstname' => 'Gast', 'lastname' => 'Müller &amp; Söhne', 'gender' => 'male', 'dateOfBirth' => '', 'street' => '', 'postal' => '', 'city' => '', 'mobile' => '', 'email' => '', 'sacMemberId' => 0, 'bookingType' => 'manually', 'hasParticipated' => 0, 'stateOfSubscription' => 'subscription-unknown', 'dateAdded' => strtotime('2026-09-02 12:00:00')],
            ],
            11 => [
                ['id' => 601, 'pid' => 11, 'eventName' => 'Lawinenkurs', 'firstname' => 'Beat', 'lastname' => 'Bucher', 'gender' => 'male', 'dateOfBirth' => 0, 'street' => '', 'postal' => '', 'city' => '', 'mobile' => '', 'email' => '', 'sacMemberId' => 200001, 'bookingType' => 'onlineForm', 'hasParticipated' => 0, 'stateOfSubscription' => 'subscription-accepted', 'dateAdded' => strtotime('2026-09-03 12:00:00')],
            ],
            12 => [],
        ];

        $connection = $this->createMock(Connection::class);
        $connection
            ->method('fetchAllAssociative')
            ->willReturnCallback(
                function (string $sql, array $params = []) use ($events, $registrations): array {
                    $this->queries[] = [$sql, $params];

                    if (str_contains($sql, 'FROM tl_calendar_events_member')) {
                        return $registrations[$params[0]] ?? [];
                    }

                    return $events;
                },
            )
        ;
        $connection
            ->method('fetchAllKeyValue')
            ->willReturnCallback(
                function (string $sql, array $params = []): array {
                    $this->queries[] = [$sql, $params];

                    return [185155 => '041 111 11 11'];
                },
            )
        ;

        // Only the first event can be loaded as model
        $eventModel = $this->mockClassWithProperties(CalendarEventsModel::class, ['id' => 10]);

        $eventAdapter = $this->mockAdapter(['findById']);
        $eventAdapter
            ->method('findById')
            ->willReturnCallback(static fn (mixed $id): CalendarEventsModel|null => 10 === (int) $id ? $eventModel : null)
        ;

        $configAdapter = $this->mockAdapter(['get']);
        $configAdapter
            ->method('get')
            ->with('dateFormat')
            ->willReturn('d.m.Y')
        ;

        $stringUtilAdapter = $this->mockAdapter(['revertInputEncoding']);
        $stringUtilAdapter
            ->method('revertInputEncoding')
            ->willReturnCallback(static fn (string $value): string => str_replace('&amp;', '&', $value))
        ;

        $calendarEventsUtil = $this->createMock(CalendarEventsUtil::class);
        $calendarEventsUtil
            ->method('getEventOrganizersAsArray')
            ->with($eventModel, 'title')
            ->willReturn(['Stammsektion', 'Jugend'])
        ;
        $calendarEventsUtil
            ->method('getMainInstructorName')
            ->with($eventModel)
            ->willReturn('Müller Jonas')
        ;

        $translations = [
            'tl_calendar_events.startDate.0' => 'Startdatum',
            'tl_calendar_events_member.firstname.0' => 'Vorname',
            'tl_member.phone.0' => 'Telefon',
            'MSC.event_mountainguide.1' => 'mit Bergführer/in',
            'tl_calendar_events.event_fully_booked.0' => 'Ausgebucht',
            'MSC.subscription-accepted' => 'Bestätigt',
        ];

        $translator = $this->createMock(TranslatorInterface::class);
        $translator
            ->method('trans')
            ->willReturnCallback(static fn (string $id): string => $translations[$id] ?? $id)
        ;

        return new EventMemberExporter(
            $calendarEventsUtil,
            $connection,
            $this->mockContaoFramework([
                CalendarEventsModel::class => $eventAdapter,
                Config::class => $configAdapter,
                StringUtil::class => $stringUtilAdapter,
            ]),
            $security ?? $this->createMock(Security::class),
            $translator,
            $logger,
        );
    }
}
