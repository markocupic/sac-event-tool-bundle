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

use Contao\MemberGroupModel;
use Contao\UserGroupModel;
use Markocupic\SacEventToolBundle\Model\UserRoleModel;

/**
 * The exports of the backend users and the frontend members.
 * The value is the value of the form field "export-type" and the prefix of the file name.
 */
enum UserExportType: string
{
    case UserRoles = 'user-role-export';
    case UserGroups = 'user-group-export';
    case MemberGroups = 'member-group-export';

    public function getLabel(): string
    {
        return match ($this) {
            self::UserRoles => 'Backend-User mit SAC-Benutzerrollen exportieren (tl_user_role)',
            self::UserGroups => 'Backend-User mit Benutzergruppenzugehörigkeit exportieren (tl_user_group)',
            self::MemberGroups => 'Frontend-User mit Benutzerzugehörigkeit exportieren (tl_member_group)',
        };
    }

    public function getTableName(): string
    {
        return match ($this) {
            self::UserRoles, self::UserGroups => 'tl_user',
            self::MemberGroups => 'tl_member',
        };
    }

    /**
     * The exported columns. The filter column (see getFilterKey()) holds the roles or groups.
     *
     * @return list<string>
     */
    public function getColumns(): array
    {
        return match ($this) {
            self::UserRoles => ['id', 'lastname', 'firstname', 'gender', 'street', 'postal', 'city', 'phone', 'mobile', 'email', 'sacMemberId', 'disable', 'rescissionCause', 'admin', 'leiterQualifikation', 'lastLogin', 'userRole'],
            self::UserGroups => ['id', 'lastname', 'firstname', 'gender', 'street', 'postal', 'city', 'phone', 'mobile', 'email', 'sacMemberId', 'disable', 'rescissionCause', 'admin', 'lastLogin', 'groups'],
            self::MemberGroups => ['id', 'lastname', 'firstname', 'gender', 'street', 'postal', 'city', 'phone', 'mobile', 'email', 'isSacMember', 'disable', 'sacMemberId', 'login', 'lastLogin', 'groups'],
        };
    }

    /**
     * The column with the serialized ids of the roles or groups.
     */
    public function getFilterKey(): string
    {
        return match ($this) {
            self::UserRoles => 'userRole',
            self::UserGroups, self::MemberGroups => 'groups',
        };
    }

    /**
     * The model of the roles or groups the ids of the filter column refer to.
     *
     * @return class-string
     */
    public function getFilterModelClass(): string
    {
        return match ($this) {
            self::UserRoles => UserRoleModel::class,
            self::UserGroups => UserGroupModel::class,
            self::MemberGroups => MemberGroupModel::class,
        };
    }

    /**
     * The name of the form field with the selected roles or groups.
     */
    public function getFilterFieldName(): string
    {
        return match ($this) {
            self::UserRoles => 'user-roles',
            self::UserGroups => 'user-groups',
            self::MemberGroups => 'member-groups',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function getOptions(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->getLabel();
        }

        return $options;
    }
}
