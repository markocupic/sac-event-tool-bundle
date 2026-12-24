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

namespace Markocupic\SacEventToolBundle\Feature\EventReminder\Messenger\Message;

use Symfony\Component\Messenger\Attribute\AsMessage;

/**
 * Dispatched by EventReminderCron, one message per event.
 * Handled by SendEventReminderHandler; a failed delivery is logged, not retried
 * (the "sent" flag is set before sending).
 */
#[AsMessage(transport: 'contao_prio_low')]
readonly class SendEventReminderMessage
{
    public function __construct(private int $eventId)
    {
    }

    public function getEventId(): int
    {
        return $this->eventId;
    }
}
