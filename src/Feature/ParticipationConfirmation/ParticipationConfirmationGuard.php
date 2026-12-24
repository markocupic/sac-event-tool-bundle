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
use Contao\Config;
use Contao\CoreBundle\Framework\ContaoFramework;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Tells whether the participation of the registrations of an event can be confirmed
 * and why not (see ParticipationConfirmationPeriod).
 *
 * Used by the toggle operation in the list, the check of the toggle URL, the edit
 * form and the save callback of tl_calendar_events_member.hasParticipated.
 */
class ParticipationConfirmationGuard
{
    public function __construct(
        private readonly ContaoFramework $framework,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function isAllowed(CalendarEventsModel|null $event, \DateTimeImmutable|null $now = null): bool
    {
        return null === $this->getDenialReason($event, $now);
    }

    /**
     * Returns the translated reason why the participation cannot be confirmed yet, or
     * null if it can be confirmed.
     */
    public function getDenialReason(CalendarEventsModel|null $event, \DateTimeImmutable|null $now = null): string|null
    {
        // A registration without event is not bound to a date
        if (null === $event) {
            return null;
        }

        $start = ParticipationConfirmationPeriod::getStartOfEvent($event);

        if (null === $start) {
            return $this->translator->trans('MSC.participationConfirmationNoRescheduledDate', [], 'contao_default');
        }

        if (($now ?? new \DateTimeImmutable())->getTimestamp() >= $start) {
            return null;
        }

        $dateFormat = (string) $this->framework->getAdapter(Config::class)->get('dateFormat') ?: 'd.m.Y';

        return $this->translator->trans('MSC.participationConfirmationTooEarly', [date($dateFormat, $start)], 'contao_default');
    }
}
