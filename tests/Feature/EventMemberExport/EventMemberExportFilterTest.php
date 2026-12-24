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

use Markocupic\SacEventToolBundle\Feature\EventMemberExport\EventMemberExportFilter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EventMemberExportFilterTest extends TestCase
{
    private string $timezone;

    protected function setUp(): void
    {
        parent::setUp();

        $this->timezone = date_default_timezone_get();
        date_default_timezone_set('Europe/Zurich');
    }

    protected function tearDown(): void
    {
        date_default_timezone_set($this->timezone);

        parent::tearDown();
    }

    public function testReadsTheSubmittedData(): void
    {
        $filter = EventMemberExportFilter::fromArray([
            'event-type' => 'tour',
            'startDate' => '01.10.2026',
            'endDate' => '31.10.2026',
            'mountainguide' => '1',
        ]);

        $this->assertNotNull($filter);
        $this->assertSame('tour', $filter->eventType);
        $this->assertSame(strtotime('2026-10-01 00:00:00'), $filter->startDate);
        $this->assertSame(strtotime('2026-10-31 23:59:59'), $filter->endDate, 'The last day is included');
        $this->assertTrue($filter->mountainGuideOnly);
    }

    public function testDefaults(): void
    {
        $filter = EventMemberExportFilter::fromArray(['startDate' => '14.10.2026', 'endDate' => '14.10.2026']);

        $this->assertNotNull($filter);
        $this->assertSame('all', $filter->eventType);
        $this->assertFalse($filter->mountainGuideOnly);
        $this->assertSame(strtotime('2026-10-14 00:00:00'), $filter->startDate);
        $this->assertSame(strtotime('2026-10-14 23:59:59'), $filter->endDate);
    }

    #[DataProvider('dateFormatProvider')]
    public function testParsesTheDatesInTheGivenFormat(string $dateFormat, string $start, string $end): void
    {
        $filter = EventMemberExportFilter::fromArray(['startDate' => $start, 'endDate' => $end], $dateFormat);

        $this->assertNotNull($filter);
        $this->assertSame(strtotime('2026-03-05 00:00:00'), $filter->startDate);
        $this->assertSame(strtotime('2026-04-06 23:59:59'), $filter->endDate);
    }

    public static function dateFormatProvider(): iterable
    {
        yield 'd.m.Y' => ['d.m.Y', '05.03.2026', '06.04.2026'];
        yield 'Y-m-d' => ['Y-m-d', '2026-03-05', '2026-04-06'];
        yield 'm/d/Y' => ['m/d/Y', '03/05/2026', '04/06/2026'];
        yield 'ISO dates are accepted with every format' => ['d.m.Y', '2026-03-05', '2026-04-06'];
        yield 'whitespace' => ['d.m.Y', ' 05.03.2026 ', '06.04.2026 '];
    }

    /**
     * @param array<string, mixed> $data
     */
    #[DataProvider('invalidDataProvider')]
    public function testReturnsNullForInvalidData(array $data): void
    {
        $this->assertNull(EventMemberExportFilter::fromArray($data));
    }

    public static function invalidDataProvider(): iterable
    {
        yield 'empty' => [[]];
        yield 'missing end date' => [['startDate' => '01.10.2026']];
        yield 'missing start date' => [['endDate' => '01.10.2026']];
        yield 'empty dates' => [['startDate' => '', 'endDate' => ' ']];
        yield 'end before start' => [['startDate' => '02.10.2026', 'endDate' => '01.10.2026']];
        yield 'no date' => [['startDate' => 'foo', 'endDate' => '01.10.2026']];
        yield 'overflowing date' => [['startDate' => '31.02.2026', 'endDate' => '01.10.2026']];
        yield 'array instead of a string' => [['startDate' => ['01.10.2026'], 'endDate' => '01.10.2026']];
        yield 'unknown event type' => [['event-type' => 'foo', 'startDate' => '01.10.2026', 'endDate' => '02.10.2026']];
        yield 'array as event type' => [['event-type' => ['tour'], 'startDate' => '01.10.2026', 'endDate' => '02.10.2026']];
    }

    public function testMatchesTheEventType(): void
    {
        $all = new EventMemberExportFilter('all', 0, 1);
        $tours = new EventMemberExportFilter('tour', 0, 1);

        $this->assertTrue($all->matchesEventType('tour'));
        $this->assertTrue($all->matchesEventType('course'));
        $this->assertTrue($all->matchesEventType(''));
        $this->assertTrue($tours->matchesEventType('tour'));
        $this->assertFalse($tours->matchesEventType('course'));
        $this->assertFalse($tours->matchesEventType('lastMinuteTour'));
    }
}
