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

namespace Markocupic\SacEventToolBundle\EventListener\Contao;

use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Markocupic\SacEventToolBundle\Util\DcaOperationsUtil;

/**
 * Adjusts single attributes of the default operations (edit, children, copy, ...).
 *
 * In the DCA files the default operations are name-only entries ('edit').
 * The Contao core replaces them with the full definition in its
 * DefaultOperationsListener (loadDataContainer hook, priority 200).
 * This listener runs afterwards, so that only the listed attributes are changed
 * and the rest of the core definition (e.g. the permission check) is kept.
 */
class LoadDataContainerListener
{
    /**
     * Table => operation => attributes that override the core definition.
     * Use false instead of the attributes to remove an operation.
     */
    private const OPERATION_OVERRIDES = [
        'tl_member' => [
            'toggle' => [
                'primary' => false,
            ],
            'show' => [
                'primary' => true,
            ],
        ],
        'tl_user' => [
            'toggle' => [
                'primary' => false,
            ],
            'show' => [
                'primary' => true,
            ],
        ],
        'tl_calendar_container' => [
            'edit' => [
                'primary' => false,
            ],
        ],
        'tl_calendar' => [
            'edit' => [
                'primary' => false,
            ],
            'copy' => [
                'href' => 'act=paste&amp;mode=copy',
                'icon' => 'copychildren.svg',
            ],
        ],
        'tl_calendar_events' => [
            'toggle' => [
                'showInHeader' => false,
            ],
            'feature' => false, // remove the feature toggle
            'children' => false, // remove the children operation
        ],
    ];

    private const OPERATION_SORTING = [
        'tl_calendar' => ['children', 'edit', 'copy', 'copyWithoutChildren', 'cut', 'delete', 'show', 'versions'],
        'tl_calendar_events' => ['edit', 'copy', 'cut', 'toggle', 'preview', 'registrations', 'downgradeEventReleaseLevel', 'upgradeEventReleaseLevel', 'show', 'delete'],
    ];

    #[AsHook('loadDataContainer', priority: 100)]
    public function overrideOperations(string $table): void
    {
        foreach (self::OPERATION_OVERRIDES[$table] ?? [] as $operation => $attributes) {
            // Remove the operation
            if (false === $attributes) {
                unset($GLOBALS['TL_DCA'][$table]['list']['operations'][$operation]);

                continue;
            }

            $definition = $GLOBALS['TL_DCA'][$table]['list']['operations'][$operation] ?? null;

            // Skip operations that do not exist (e.g. if the table is not editable)
            if (!\is_array($definition)) {
                continue;
            }

            $GLOBALS['TL_DCA'][$table]['list']['operations'][$operation] = array_merge($definition, $attributes);
        }
    }

    #[AsHook('loadDataContainer', priority: 90)]
    public function sortOperations(string $table): void
    {
        if (empty(self::OPERATION_SORTING[$table]) || !\is_array(self::OPERATION_SORTING[$table]) || empty($GLOBALS['TL_DCA'][$table]['list']['operations'])) {
            return;
        }

        $operations = $GLOBALS['TL_DCA'][$table]['list']['operations'];
        $sorting = self::OPERATION_SORTING[$table];
        $GLOBALS['TL_DCA'][$table]['list']['operations'] = DcaOperationsUtil::sortOperations($operations, $sorting);
    }
}
