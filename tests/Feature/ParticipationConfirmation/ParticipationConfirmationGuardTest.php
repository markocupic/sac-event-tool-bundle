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

use Contao\CalendarEventsModel;
use Contao\Config;
use Contao\TestCase\ContaoTestCase;
use Markocupic\SacEventToolBundle\Feature\ParticipationConfirmation\ParticipationConfirmationGuard;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Contracts\Translation\TranslatorInterface;

final class ParticipationConfirmationGuardTest extends ContaoTestCase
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

    #[DataProvider('denialReasonProvider')]
    public function testDenialReason(string $now, string $eventState, string|null $rescheduled, string|null $expected): void
    {
        $event = $this->mockClassWithProperties(CalendarEventsModel::class, [
            'startDate' => strtotime('2026-10-14 00:00'),
            'eventState' => $eventState,
            'rescheduledEventDate' => null === $rescheduled ? '' : strtotime($rescheduled),
        ]);

        $guard = $this->createGuard();
        $now = new \DateTimeImmutable($now);

        $this->assertSame($expected, $guard->getDenialReason($event, $now));
        $this->assertSame(null === $expected, $guard->isAllowed($event, $now));
    }

    public static function denialReasonProvider(): iterable
    {
        yield 'the day before the event' => ['2026-10-13 23:59:59', '', null, 'MSC.participationConfirmationTooEarly|14.10.2026'];
        yield 'start day at 00:00' => ['2026-10-14 00:00:00', '', null, null];
        yield 'during the event' => ['2026-10-15 12:00:00', '', null, null];
        yield 'long after the event' => ['2027-01-01 12:00:00', '', null, null];
        yield 'rescheduled: original start day' => ['2026-10-14 08:00:00', 'event_rescheduled', '2026-10-28', 'MSC.participationConfirmationTooEarly|28.10.2026'];
        yield 'rescheduled: the day before the new date' => ['2026-10-27 23:59:59', 'event_rescheduled', '2026-10-28', 'MSC.participationConfirmationTooEarly|28.10.2026'];
        yield 'rescheduled: new start day at 00:00' => ['2026-10-28 00:00:00', 'event_rescheduled', '2026-10-28', null];
        yield 'rescheduled without new date, after the original date' => ['2026-12-01 12:00:00', 'event_rescheduled', null, 'MSC.participationConfirmationNoRescheduledDate'];
    }

    public function testARegistrationWithoutEventIsNotBoundToADate(): void
    {
        $guard = $this->createGuard();

        $this->assertNull($guard->getDenialReason(null));
        $this->assertTrue($guard->isAllowed(null));
    }

    private function createGuard(): ParticipationConfirmationGuard
    {
        $configAdapter = $this->mockAdapter(['get']);
        $configAdapter
            ->method('get')
            ->with('dateFormat')
            ->willReturn('d.m.Y')
        ;

        $translator = $this->createMock(TranslatorInterface::class);
        $translator
            ->method('trans')
            ->willReturnCallback(static fn (string $id, array $parameters = []): string => implode('|', [$id, ...$parameters]))
        ;

        return new ParticipationConfirmationGuard(
            $this->mockContaoFramework([Config::class => $configAdapter]),
            $translator,
        );
    }
}
