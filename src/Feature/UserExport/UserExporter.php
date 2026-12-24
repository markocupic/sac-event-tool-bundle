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

use Contao\CoreBundle\Monolog\ContaoContext;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Types\Types;
use Markocupic\SacEventToolBundle\Export\UserExportHelper;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exports the backend users or the frontend members with their roles or groups as CSV file.
 *
 * Used by the frontend module (CsvUserExportController) and the backend module
 * (Controller\UserExportController). Every export is written to the Contao system log.
 */
class UserExporter
{
    public function __construct(
        private readonly Connection $connection,
        private readonly Security $security,
        private readonly UserExportHelper $userExportHelper,
        private readonly LoggerInterface|null $contaoGeneralLogger = null,
    ) {
    }

    /**
     * The record matrix: the headline followed by the data rows.
     *
     * @return list<list<string>>
     */
    public function buildRecords(UserExportRequest $exportRequest): array
    {
        $type = $exportRequest->type;

        return $this->userExportHelper->buildRecords(
            rows: $this->fetchRows($type),
            tableName: $type->getTableName(),
            columns: $type->getColumns(),
            filterKey: $type->getFilterKey(),
            filterRoles: $exportRequest->filterIds,
            filterModelFQCN: $type->getFilterModelClass(),
            keepRolesInOneLine: $exportRequest->keepRolesInOneLine,
        );
    }

    public function createResponse(UserExportRequest $exportRequest): Response
    {
        $records = $this->buildRecords($exportRequest);

        $this->contaoGeneralLogger?->info(
            \sprintf(
                'User export "%s" by "%s": %d rows, filter: %s.',
                $exportRequest->type->value,
                $this->security->getUser()?->getUserIdentifier() ?? 'anonymous',
                max(0, \count($records) - 1),
                [] === $exportRequest->filterIds ? 'none' : implode(',', $exportRequest->filterIds),
            ),
            ['contao' => new ContaoContext(__METHOD__, ContaoContext::GENERAL)],
        );

        return $this->userExportHelper->createResponse($records, $exportRequest->type->value);
    }

    /**
     * @return iterable<array<string, mixed>>
     */
    private function fetchRows(UserExportType $type): iterable
    {
        if (UserExportType::MemberGroups === $type) {
            return $this->connection->iterateAssociative(
                'SELECT * FROM tl_member WHERE isSacMember = ? ORDER BY lastname, firstname',
                [1],
                [Types::INTEGER],
            );
        }

        $time = time();

        // Active backend users only
        return $this->connection->iterateAssociative(
            'SELECT * FROM tl_user WHERE disable = 0 AND (start = "" OR start < ?) AND (stop = "" OR stop > ?) ORDER BY lastname, firstname',
            [$time, $time],
            [Types::INTEGER, Types::INTEGER],
        );
    }
}
