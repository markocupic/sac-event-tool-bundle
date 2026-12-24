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

namespace Markocupic\SacEventToolBundle\Feature\UserExport;

/**
 * What the user selected in the export form.
 */
final readonly class UserExportRequest
{
    public const string FIELD_EXPORT_TYPE = 'export-type';

    public const string FIELD_KEEP_ROLES_IN_ONE_LINE = 'keep-groups-in-one-line';

    /**
     * @param list<string> $filterIds the ids of the roles or groups to export (OR); empty: no filter
     */
    public function __construct(
        public UserExportType $type,
        public array $filterIds = [],
        public bool $keepRolesInOneLine = false,
    ) {
    }

    /**
     * @param array<string, mixed> $data the submitted form data ($request->request->all() or $request->query->all())
     *
     * @return self|null null if no valid export type has been submitted
     */
    public static function fromArray(array $data): self|null
    {
        $exportType = $data[self::FIELD_EXPORT_TYPE] ?? null;

        if (!\is_string($exportType)) {
            return null;
        }

        $type = UserExportType::tryFrom($exportType);

        if (null === $type) {
            return null;
        }

        return new self(
            $type,
            self::normalizeIds($data[$type->getFilterFieldName()] ?? []),
            !empty($data[self::FIELD_KEEP_ROLES_IN_ONE_LINE]),
        );
    }

    /**
     * Only positive integers are valid ids. They are kept as strings, like Contao stores them.
     *
     * @return list<string>
     */
    private static function normalizeIds(mixed $ids): array
    {
        $normalized = [];

        foreach ((array) $ids as $id) {
            if ((\is_string($id) || \is_int($id)) && ctype_digit((string) $id) && (int) $id > 0) {
                $normalized[] = (string) (int) $id;
            }
        }

        return array_values(array_unique($normalized));
    }
}
