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

namespace Markocupic\SacEventToolBundle\Tests\Messenger;

use Markocupic\SacEventToolBundle\Feature\EventCompletionReminder\Messenger\Message\SendEventCompletionReminderMessage;
use Markocupic\SacEventToolBundle\Feature\EventFeedback\Messenger\Message\SendEventFeedbackReminderMessage;
use Markocupic\SacEventToolBundle\Feature\EventRegistrationReminder\Messenger\Message\SendEventRegistrationReminderMessage;
use Markocupic\SacEventToolBundle\Feature\EventReminder\Messenger\Message\SendEventReminderMessage;
use Markocupic\SacEventToolBundle\Messenger\Message\GenerateTourListBookletMessage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Attribute\AsMessage;

class LowPriorityMessagesTest extends TestCase
{
    /**
     * @param class-string $messageClass
     */
    #[DataProvider('messageClassProvider')]
    public function testMessageIsRoutedToTheLowPriorityTransport(string $messageClass): void
    {
        $attributes = (new \ReflectionClass($messageClass))->getAttributes(AsMessage::class);

        $this->assertCount(1, $attributes);
        $this->assertSame('contao_prio_low', $attributes[0]->newInstance()->transport);
    }

    public static function messageClassProvider(): iterable
    {
        yield [GenerateTourListBookletMessage::class];
        yield [SendEventCompletionReminderMessage::class];
        yield [SendEventFeedbackReminderMessage::class];
        yield [SendEventRegistrationReminderMessage::class];
        yield [SendEventReminderMessage::class];
    }
}
