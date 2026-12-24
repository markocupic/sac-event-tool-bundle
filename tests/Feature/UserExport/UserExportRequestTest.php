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

namespace Markocupic\SacEventToolBundle\Tests\Feature\UserExport;

use Markocupic\SacEventToolBundle\Feature\UserExport\UserExportRequest;
use Markocupic\SacEventToolBundle\Feature\UserExport\UserExportType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class UserExportRequestTest extends TestCase
{
    public function testReadsTheSubmittedData(): void
    {
        $exportRequest = UserExportRequest::fromArray([
            'export-type' => 'user-group-export',
            'user-roles' => ['9'],
            'user-groups' => ['3', '12'],
            'member-groups' => ['7'],
            'keep-groups-in-one-line' => '1',
        ]);

        $this->assertNotNull($exportRequest);
        $this->assertSame(UserExportType::UserGroups, $exportRequest->type);
        $this->assertSame(['3', '12'], $exportRequest->filterIds, 'Only the filter of the selected export is used');
        $this->assertTrue($exportRequest->keepRolesInOneLine);
    }

    public function testDefaults(): void
    {
        $exportRequest = UserExportRequest::fromArray(['export-type' => 'member-group-export']);

        $this->assertNotNull($exportRequest);
        $this->assertSame(UserExportType::MemberGroups, $exportRequest->type);
        $this->assertSame([], $exportRequest->filterIds);
        $this->assertFalse($exportRequest->keepRolesInOneLine);
    }

    /**
     * @param array<string, mixed> $data
     */
    #[DataProvider('invalidDataProvider')]
    public function testReturnsNullWithoutAValidExportType(array $data): void
    {
        $this->assertNull(UserExportRequest::fromArray($data));
    }

    public static function invalidDataProvider(): iterable
    {
        yield 'empty' => [[]];
        yield 'unknown type' => [['export-type' => 'password-export']];
        yield 'array instead of a string' => [['export-type' => ['user-role-export']]];
        yield 'table name instead of the type' => [['export-type' => 'tl_user']];
    }

    #[DataProvider('filterIdsProvider')]
    public function testOnlyKeepsValidIds(mixed $submitted, array $expected): void
    {
        $exportRequest = UserExportRequest::fromArray(['export-type' => 'user-role-export', 'user-roles' => $submitted]);

        $this->assertNotNull($exportRequest);
        $this->assertSame($expected, $exportRequest->filterIds);
    }

    public static function filterIdsProvider(): iterable
    {
        yield 'strings' => [['1', '2'], ['1', '2']];
        yield 'integers' => [[1, 2], ['1', '2']];
        yield 'single value' => ['5', ['5']];
        yield 'duplicates' => [['4', '4', 4], ['4']];
        yield 'leading zeros' => [['007'], ['7']];
        yield 'invalid values are dropped' => [['1', '', '0', '-3', 'abc', '2 OR 1=1', ['9'], null, '8'], ['1', '8']];
        yield 'empty string' => ['', []];
        yield 'null' => [null, []];
    }
}
