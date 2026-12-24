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

namespace Markocupic\SacEventToolBundle\Tests\Feature\ParticipationConfirmation;

use Markocupic\SacEventToolBundle\Feature\ParticipationConfirmation\ParticipationConfirmationPeriod;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ParticipationConfirmationPeriodTest extends TestCase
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

    #[DataProvider('startProvider')]
    public function testStart(string $start, string $eventState, string|null $rescheduled, string|null $expected): void
    {
        $confirmationStart = ParticipationConfirmationPeriod::getStart(
            strtotime($start),
            $eventState,
            null === $rescheduled ? null : strtotime($rescheduled),
        );

        $this->assertSame(null === $expected ? null : strtotime($expected), $confirmationStart);
    }

    public static function startProvider(): iterable
    {
        yield 'start date at midnight' => ['2026-10-14 00:00', '', null, '2026-10-14 00:00:00'];
        yield 'start date with time: from 00:00 of the start day' => ['2026-10-14 07:30', '', null, '2026-10-14 00:00:00'];
        yield 'fully booked event ignores the rescheduled date' => ['2026-10-14 00:00', 'event_fully_booked', '2026-11-01', '2026-10-14 00:00:00'];
        yield 'canceled event' => ['2026-10-14 00:00', 'event_canceled', null, '2026-10-14 00:00:00'];
        yield 'rescheduled to a later date' => ['2026-10-14 00:00', 'event_rescheduled', '2026-10-28', '2026-10-28 00:00:00'];
        yield 'rescheduled to an earlier date' => ['2026-10-14 00:00', 'event_rescheduled', '2026-10-07', '2026-10-07 00:00:00'];
        yield 'rescheduled without new date: not possible' => ['2026-10-14 00:00', 'event_rescheduled', null, null];
        yield 'rescheduled with empty new date: not possible' => ['2026-10-14 00:00', 'event_rescheduled', '1970-01-01 01:00', null];
        yield 'day of the DST change' => ['2026-03-29 08:00', '', null, '2026-03-29 00:00:00'];
    }
}
