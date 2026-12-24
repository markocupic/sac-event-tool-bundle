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

namespace Markocupic\SacEventToolBundle\Feature\EventMemberExport;

use Contao\CalendarEventsModel;
use Contao\Config;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\CoreBundle\Monolog\ContaoContext;
use Contao\StringUtil;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Markocupic\SacEventToolBundle\Config\EventMountainGuide;
use Markocupic\SacEventToolBundle\Download\CsvDownload;
use Markocupic\SacEventToolBundle\Util\CalendarEventsUtil;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Exports the registrations (tl_calendar_events_member) of the events of a period as CSV file.
 *
 * Used by the frontend module (CsvEventMemberExportController) and the backend module
 * (Controller\EventMemberExportController). Every export is written to the Contao system log.
 */
class EventMemberExporter
{
    /**
     * The exported columns: fields of the registration, unless they are listed in
     * EVENT_COLUMNS (fields of the event) or handled in getValue().
     */
    public const array COLUMNS = ['id', 'eventId', 'eventName', 'startDate', 'endDate', 'organizers', 'mainInstructor', 'mountainguide', 'eventState', 'executionState', 'firstname', 'lastname', 'gender', 'dateOfBirth', 'street', 'postal', 'city', 'phone', 'mobile', 'email', 'sacMemberId', 'bookingType', 'hasParticipated', 'stateOfSubscription', 'dateAdded'];

    /**
     * Columns whose headline comes from tl_calendar_events.
     */
    private const array EVENT_COLUMNS = ['startDate', 'endDate', 'organizers', 'mainInstructor', 'mountainguide', 'eventState', 'executionState'];

    public function __construct(
        private readonly CalendarEventsUtil $calendarEventsUtil,
        private readonly Connection $connection,
        private readonly ContaoFramework $framework,
        private readonly Security $security,
        private readonly TranslatorInterface $translator,
        private readonly LoggerInterface|null $contaoGeneralLogger = null,
    ) {
    }

    /**
     * The record matrix: the headline followed by one row per registration.
     *
     * @return list<list<string>>
     */
    public function buildRecords(EventMemberExportFilter $filter): array
    {
        $records = [$this->buildHeadline()];

        $events = $this->connection->fetchAllAssociative(
            'SELECT * FROM tl_calendar_events WHERE startDate >= ? AND startDate <= ? ORDER BY startDate',
            [$filter->startDate, $filter->endDate],
        );

        foreach ($events as $event) {
            if (!$filter->matchesEventType((string) $event['eventType'])) {
                continue;
            }

            if ($filter->mountainGuideOnly && EventMountainGuide::NO_MOUNTAIN_GUIDE === (int) $event['mountainguide']) {
                continue;
            }

            $registrations = $this->connection->fetchAllAssociative(
                'SELECT * FROM tl_calendar_events_member WHERE pid = ? ORDER BY lastname',
                [$event['id']],
            );

            if ([] === $registrations) {
                continue;
            }

            $eventValues = $this->getEventValues($event);
            $phoneNumbers = $this->getPhoneNumbers($registrations);

            foreach ($registrations as $registration) {
                $records[] = array_map(
                    fn (string $column): string => $this->getValue($column, $registration, $eventValues, $phoneNumbers),
                    self::COLUMNS,
                );
            }
        }

        return $records;
    }

    public function createResponse(EventMemberExportFilter $filter): Response
    {
        $records = $this->buildRecords($filter);

        $this->contaoGeneralLogger?->info(
            \sprintf(
                'Event member export by "%s": %d rows, events from %s to %s, event type: %s%s.',
                $this->security->getUser()?->getUserIdentifier() ?? 'anonymous',
                \count($records) - 1,
                date('Y-m-d', $filter->startDate),
                date('Y-m-d', $filter->endDate),
                $filter->eventType,
                $filter->mountainGuideOnly ? ', with mountain guide only' : '',
            ),
            ['contao' => new ContaoContext(__METHOD__, ContaoContext::GENERAL)],
        );

        $stringUtil = $this->framework->getAdapter(StringUtil::class);

        $csv = new CsvDownload();
        $csv->setOutputBOM(CsvDownload::BOM_UTF8);
        $csv->setRecords(array_map(
            static fn (array $record): array => array_map(static fn (string $value): string => $stringUtil->revertInputEncoding($value), $record),
            $records,
        ));

        return $csv->createResponse(\sprintf('Event-Member-Export_%s.csv', date('Y-m-d')));
    }

    /**
     * @return list<string>
     */
    private function buildHeadline(): array
    {
        $headline = [];

        foreach (self::COLUMNS as $column) {
            $headline[] = match (true) {
                'id' === $column => 'ID',
                'eventId' === $column => 'Event-ID',
                \in_array($column, self::EVENT_COLUMNS, true) => $this->trans('tl_calendar_events.'.$column.'.0', 'contao_tl_calendar_events', $column),
                'phone' === $column => $this->trans('tl_member.phone.0', 'contao_tl_member', $column),
                default => $this->trans('tl_calendar_events_member.'.$column.'.0', 'contao_tl_calendar_events_member', $column),
            };
        }

        return $headline;
    }

    /**
     * The values of the event columns are the same for all registrations of an event.
     *
     * @param array<string, mixed> $event
     *
     * @return array<string, string>
     */
    private function getEventValues(array $event): array
    {
        $model = $this->framework->getAdapter(CalendarEventsModel::class)->findById($event['id']);

        $mountainGuide = (int) $event['mountainguide'];

        return [
            'startDate' => $this->formatDate($event['startDate'], 'Y-m-d'),
            'endDate' => $this->formatDate($event['endDate'], 'Y-m-d'),
            'organizers' => null === $model ? '' : implode(', ', $this->calendarEventsUtil->getEventOrganizersAsArray($model, 'title')),
            'mainInstructor' => null === $model ? '' : $this->calendarEventsUtil->getMainInstructorName($model),
            'mountainguide' => $this->trans('MSC.event_mountainguide.'.$mountainGuide, 'contao_default', (string) $mountainGuide),
            'eventState' => $this->translateEventOption((string) ($event['eventState'] ?? '')),
            'executionState' => $this->translateEventOption((string) ($event['executionState'] ?? '')),
        ];
    }

    /**
     * The landline number is not part of the registration, it is taken from the member.
     *
     * @param list<array<string, mixed>> $registrations
     *
     * @return array<int|string, string> the phone numbers, indexed by the SAC member id
     */
    private function getPhoneNumbers(array $registrations): array
    {
        $sacMemberIds = array_values(array_unique(array_filter(array_map(static fn (array $registration): int => (int) ($registration['sacMemberId'] ?? 0), $registrations))));

        if ([] === $sacMemberIds) {
            return [];
        }

        return $this->connection->fetchAllKeyValue(
            'SELECT sacMemberId, phone FROM tl_member WHERE sacMemberId IN (?)',
            [$sacMemberIds],
            [ArrayParameterType::INTEGER],
        );
    }

    /**
     * @param array<string, mixed>      $registration
     * @param array<string, string>     $eventValues
     * @param array<int|string, string> $phoneNumbers
     */
    private function getValue(string $column, array $registration, array $eventValues, array $phoneNumbers): string
    {
        if (isset($eventValues[$column])) {
            return $eventValues[$column];
        }

        $sacMemberId = (int) ($registration['sacMemberId'] ?? 0);

        return match ($column) {
            'eventId' => (string) ($registration['pid'] ?? ''),
            'dateAdded' => $this->formatDate($registration['dateAdded'] ?? null, 'Y-m-d'),
            'dateOfBirth' => $this->formatDate($registration['dateOfBirth'] ?? null, (string) $this->framework->getAdapter(Config::class)->get('dateFormat') ?: 'd.m.Y'),
            'stateOfSubscription' => $this->trans('MSC.'.($registration[$column] ?? ''), 'contao_default', (string) ($registration[$column] ?? '')),
            // 0: no SAC member
            'sacMemberId' => $sacMemberId > 0 ? (string) $sacMemberId : '',
            'phone' => (string) ($phoneNumbers[$sacMemberId] ?? ''),
            default => (string) ($registration[$column] ?? ''),
        };
    }

    private function translateEventOption(string $value): string
    {
        return '' === $value ? '' : $this->trans('tl_calendar_events.'.$value.'.0', 'contao_tl_calendar_events', $value);
    }

    private function formatDate(mixed $timestamp, string $format): string
    {
        // Empty values and non-numeric values (e.g. '') are no dates. Negative timestamps are dates before 1970.
        if (!is_numeric($timestamp) || '' === (string) $timestamp || 0 === (int) $timestamp) {
            return '';
        }

        return date($format, (int) $timestamp);
    }

    /**
     * The translator returns the key if there is no translation.
     */
    private function trans(string $key, string $domain, string $fallback): string
    {
        $translated = $this->translator->trans($key, [], $domain);

        return $translated === $key ? $fallback : $translated;
    }
}
