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

namespace Markocupic\SacEventToolBundle\Feature\ParticipationConfirmation;

use Contao\CalendarEventsModel;
use Markocupic\SacEventToolBundle\Config\EventState;
use Markocupic\SacEventToolBundle\Util\EventDateUtil;

/**
 * The participation (tl_calendar_events_member.hasParticipated) can be confirmed from
 * 00:00 of the start day of the event.
 *
 * Rescheduled events: the new start day (tl_calendar_events.rescheduledEventDate) is
 * the threshold. As long as no new date has been entered, the participation cannot be
 * confirmed at all, because the event does not take place on the original date.
 *
 * Removing a confirmed participation is not bound to this period.
 */
final readonly class ParticipationConfirmationPeriod
{
    /**
     * First second (timestamp) the participation may be confirmed, or null if it cannot be
     * confirmed yet: the event has been rescheduled, but no new date has been entered.
     */
    public static function getStart(int $startDate, string $eventState, int|null $rescheduledEventDate): int|null
    {
        if (EventState::STATE_RESCHEDULED === $eventState && (null === $rescheduledEventDate || $rescheduledEventDate < 1)) {
            return null;
        }

        $effectiveStartDate = EventDateUtil::getEffectiveStartDate($startDate, $eventState, $rescheduledEventDate);

        return (new \DateTimeImmutable())
            ->setTimestamp($effectiveStartDate)
            ->setTime(0, 0)
            ->getTimestamp()
        ;
    }

    public static function getStartOfEvent(CalendarEventsModel $event): int|null
    {
        return self::getStart(
            (int) $event->startDate,
            (string) $event->eventState,
            $event->rescheduledEventDate ? (int) $event->rescheduledEventDate : null,
        );
    }

    public static function isOpen(CalendarEventsModel $event, \DateTimeImmutable $now): bool
    {
        $start = self::getStartOfEvent($event);

        return null !== $start && $now->getTimestamp() >= $start;
    }
}
