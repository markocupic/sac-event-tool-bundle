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

use Markocupic\SacEventToolBundle\Config\EventType;

/**
 * What the user selected in the export form: the registrations of which events are exported.
 */
final readonly class EventMemberExportFilter
{
    public const string FIELD_EVENT_TYPE = 'event-type';

    public const string FIELD_START_DATE = 'startDate';

    public const string FIELD_END_DATE = 'endDate';

    public const string FIELD_MOUNTAIN_GUIDE = 'mountainguide';

    public const string ALL_EVENT_TYPES = 'all';

    /**
     * @param string $eventType         self::ALL_EVENT_TYPES or one of EventType::ALL
     * @param int    $startDate         timestamp, 00:00:00 of the first day
     * @param int    $endDate           timestamp, 23:59:59 of the last day
     * @param bool   $mountainGuideOnly only events with a mountain guide
     */
    public function __construct(
        public string $eventType,
        public int $startDate,
        public int $endDate,
        public bool $mountainGuideOnly = false,
    ) {
    }

    /**
     * @param array<string, mixed> $data       the submitted form data ($request->request->all() or $request->query->all())
     * @param string               $dateFormat the format the dates have been entered in (Contao setting "dateFormat")
     *
     * @return self|null null if the event type or a date is invalid or the end date lies before the start date
     */
    public static function fromArray(array $data, string $dateFormat = 'd.m.Y'): self|null
    {
        $eventType = $data[self::FIELD_EVENT_TYPE] ?? self::ALL_EVENT_TYPES;

        if (!\is_string($eventType) || (self::ALL_EVENT_TYPES !== $eventType && !\in_array($eventType, EventType::ALL, true))) {
            return null;
        }

        $startDate = self::parseDate($data[self::FIELD_START_DATE] ?? null, $dateFormat);
        $endDate = self::parseDate($data[self::FIELD_END_DATE] ?? null, $dateFormat);

        if (null === $startDate || null === $endDate || $endDate < $startDate) {
            return null;
        }

        return new self(
            $eventType,
            $startDate->getTimestamp(),
            $endDate->setTime(23, 59, 59)->getTimestamp(),
            !empty($data[self::FIELD_MOUNTAIN_GUIDE]),
        );
    }

    public function matchesEventType(string $eventType): bool
    {
        return self::ALL_EVENT_TYPES === $this->eventType || $this->eventType === $eventType;
    }

    /**
     * Returns 00:00:00 of the given day.
     */
    private static function parseDate(mixed $value, string $dateFormat): \DateTimeImmutable|null
    {
        if (!\is_string($value) || '' === trim($value)) {
            return null;
        }

        $value = trim($value);

        // "!" resets the time, so the result is 00:00:00 of the day
        $date = \DateTimeImmutable::createFromFormat('!'.$dateFormat, $value);
        $errors = \DateTimeImmutable::getLastErrors();

        // Reject overflowing dates like 31.02.2026 as well (reported as warning)
        if (false !== $date && (false === $errors || (0 === $errors['warning_count'] && 0 === $errors['error_count']))) {
            return $date;
        }

        // ISO dates (2026-12-24), e.g. from a native date picker
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = \DateTimeImmutable::getLastErrors();

        if (false !== $date && (false === $errors || (0 === $errors['warning_count'] && 0 === $errors['error_count']))) {
            return $date;
        }

        return null;
    }
}
