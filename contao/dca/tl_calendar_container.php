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

use Contao\DC_Table;
use Contao\DataContainer;

$GLOBALS['TL_DCA']['tl_calendar_container'] = [
	// Config
	'config'   => [
		'dataContainer'    => DC_Table::class,
		'ctable'           => ['tl_calendar'],
		'switchToEdit'     => true,
		'enableVersioning' => true,
		'markAsCopy'       => 'title',
		// Contao 5.7: non-admins only see the calendar containers enabled in tl_user(_group).calendar_containers
		'userRoot'         => 'calendar_containers',
		'sql'              => [
			'keys' => [
				'id' => 'primary',
			],
		],
	],
	'list'     => [
		'sorting'           => [
			'mode'            => DataContainer::MODE_SORTED,
			'fields'          => ['title'],
			'flag'            => DataContainer::SORT_INITIAL_LETTER_DESC,
			'panelLayout'     => 'filter;search,limit',
			'disableGrouping' => true,
		],
		'label'             => [
			'fields' => ['title'],
			'format' => '%s',
		],
		'global_operations' => [
			'all',
		],
		'operations'        => [
			'edit' => [
				'href'    => 'act=edit',
				'icon'    => 'edit.svg',
				'primary' => false,
			],
			'children',
			'copy' => [
				'href'       => 'act=copy',
				'icon'       => 'copy.svg',
				'attributes' => 'data-action="contao--scroll-offset#store" onclick="if(!confirm(\'' . ($GLOBALS['TL_LANG']['tl_calendar_container']['copyConfirm'] ?? null) . '\'))return false"',
			],
			'delete',
			'show',
		],
	],
	'palettes' => [
		'__selector__' => [],
		'default'      => '{title_legend},title',
	],
	'fields'   => [
		'id'     => [
			'sql' => 'int(10) unsigned NOT NULL auto_increment',
		],
		'tstamp' => [
			'sql' => "int(10) unsigned NOT NULL default 0",
		],
		'title'  => [
			'label'     => &$GLOBALS['TL_LANG']['tl_calendar_container']['title'],
			'exclude'   => true,
			'search'    => true,
			'inputType' => 'text',
			'eval'      => ['mandatory' => true, 'maxlength' => 255, 'tl_class' => 'w50'],
			'sql'       => "varchar(255) NOT NULL default ''",
		],
	],
];
