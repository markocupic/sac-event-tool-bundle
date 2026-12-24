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

use Contao\MemberGroupModel;
use Contao\UserGroupModel;
use Markocupic\SacEventToolBundle\Feature\UserExport\UserExportType;
use Markocupic\SacEventToolBundle\Model\UserRoleModel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class UserExportTypeTest extends TestCase
{
    #[DataProvider('typeProvider')]
    public function testConfiguration(UserExportType $type, string $tableName, string $filterKey, string $filterModelClass, string $filterFieldName): void
    {
        $this->assertSame($tableName, $type->getTableName());
        $this->assertSame($filterKey, $type->getFilterKey());
        $this->assertSame($filterModelClass, $type->getFilterModelClass());
        $this->assertSame($filterFieldName, $type->getFilterFieldName());
    }

    public static function typeProvider(): iterable
    {
        yield 'user roles' => [UserExportType::UserRoles, 'tl_user', 'userRole', UserRoleModel::class, 'user-roles'];
        yield 'user groups' => [UserExportType::UserGroups, 'tl_user', 'groups', UserGroupModel::class, 'user-groups'];
        yield 'member groups' => [UserExportType::MemberGroups, 'tl_member', 'groups', MemberGroupModel::class, 'member-groups'];
    }

    public function testTheFilterColumnIsExportedAndThePasswordIsNot(): void
    {
        foreach (UserExportType::cases() as $type) {
            $this->assertContains($type->getFilterKey(), $type->getColumns(), $type->value);
            $this->assertNotContains('password', $type->getColumns(), $type->value);
            $this->assertSame(array_unique($type->getColumns()), $type->getColumns(), $type->value);
        }
    }

    public function testOptionsAreIndexedByTheValue(): void
    {
        $options = UserExportType::getOptions();

        $this->assertSame(['user-role-export', 'user-group-export', 'member-group-export'], array_keys($options));
        $this->assertSame(UserExportType::UserGroups->getLabel(), $options['user-group-export']);
    }

    public function testEveryTypeHasItsOwnFilterField(): void
    {
        $fieldNames = array_map(static fn (UserExportType $type): string => $type->getFilterFieldName(), UserExportType::cases());

        $this->assertCount(3, array_unique($fieldNames));
    }
}
