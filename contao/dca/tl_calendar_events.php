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

use \Contao\ArrayUtil;
use Contao\BackendUser;
use Contao\CoreBundle\DataContainer\PaletteManipulator;
use Contao\DataContainer;
use Contao\Date;
use Contao\RowWizard;
use Contao\System;
use Dma\DmaSimpleGrid\DataContainer\DcaUtil;
use Markocupic\SacEventToolBundle\Config\AvalancheLevel;
use Markocupic\SacEventToolBundle\Config\CourseLevels;
use Markocupic\SacEventToolBundle\Config\EventExecutionState;
use Markocupic\SacEventToolBundle\Config\EventMountainGuide;
use Markocupic\SacEventToolBundle\Config\EventState;
use Markocupic\SacEventToolBundle\Config\EventType;
use Markocupic\SacEventToolBundle\DataContainer\CalendarEvents;

System::loadLanguageFile('default');


// Subpalettes
$GLOBALS['TL_DCA']['tl_calendar_events']['subpalettes']['allowDeregistration'] = 'deregistrationLimit';
$GLOBALS['TL_DCA']['tl_calendar_events']['subpalettes']['addImage'] = 'singleSRC';
$GLOBALS['TL_DCA']['tl_calendar_events']['subpalettes']['addGallery'] = 'multiSRC';
$GLOBALS['TL_DCA']['tl_calendar_events']['subpalettes']['setRegistrationPeriod'] = 'registrationStartDate,registrationEndDate';
$GLOBALS['TL_DCA']['tl_calendar_events']['subpalettes']['addMinAndMaxMembers'] = 'minMembers,maxMembers';
$GLOBALS['TL_DCA']['tl_calendar_events']['subpalettes']['customizeEventRegistrationConfirmationEmailText'] = 'customEventRegistrationConfirmationEmailText';
$GLOBALS['TL_DCA']['tl_calendar_events']['subpalettes']['addIban'] = 'iban, ibanBeneficiary';

// Reset palettes
$strLegends = '
{tour_report_legend:hide};{event_type_legend};
{title_legend:hide};{tech_difficulty_legend:hide};{date_legend:hide};{recurring_legend:hide};{details_legend:hide};{more_legend:hide};
{min_max_member_legend:hide};{registration_legend:hide};{deregistration_legend:hide};{sign_up_form_legend:hide};{event_registration_confirmation_legend:hide};
{image_legend:hide};{gallery_legend:hide};{broschuere_legend:hide};
{enclosure_legend:hide};{source_legend:hide};{expert_legend:hide}
';

$GLOBALS['TL_DCA']['tl_calendar_events']['palettes']['default'] = $strLegends;
$GLOBALS['TL_DCA']['tl_calendar_events']['palettes'][EventType::TOUR] = $strLegends;
$GLOBALS['TL_DCA']['tl_calendar_events']['palettes'][EventType::LAST_MINUTE_TOUR] = $strLegends;
$GLOBALS['TL_DCA']['tl_calendar_events']['palettes'][EventType::COURSE] = $strLegends;
$GLOBALS['TL_DCA']['tl_calendar_events']['palettes'][EventType::GENERAL_EVENT] = $strLegends;
$GLOBALS['TL_DCA']['tl_calendar_events']['palettes']['tour_report'] = $strLegends;

// Define selectors
$GLOBALS['TL_DCA']['tl_calendar_events']['palettes']['__selector__'][] = 'allowDeregistration';
$GLOBALS['TL_DCA']['tl_calendar_events']['palettes']['__selector__'][] = 'addMinAndMaxMembers';
$GLOBALS['TL_DCA']['tl_calendar_events']['palettes']['__selector__'][] = 'addImage';
$GLOBALS['TL_DCA']['tl_calendar_events']['palettes']['__selector__'][] = 'addGallery';
$GLOBALS['TL_DCA']['tl_calendar_events']['palettes']['__selector__'][] = 'addIban';
$GLOBALS['TL_DCA']['tl_calendar_events']['palettes']['__selector__'][] = 'setRegistrationPeriod';
$GLOBALS['TL_DCA']['tl_calendar_events']['palettes']['__selector__'][] = 'customizeEventRegistrationConfirmationEmailText';

// Default palettes (define it for any case, f.ex edit-all-mode)
// Put here all defined fields in the dca
PaletteManipulator::create()
	->addField(['eventType'], 'event_type_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['eventReleaseLevel'], 'event_release_level_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['singleSRCBroschuere'], 'broschuere_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['title', 'teaser', 'alias', 'courseId', 'eventState', 'rescheduledEventDate', 'author', 'instructor', 'mountainguide', 'organizers', 'tourType'], 'title_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['tourTechDifficulty'], 'tech_difficulty_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['suitableForBeginners', 'courseLevel', 'courseTypeLevel0', 'courseTypeLevel1'], 'title_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['eventDates', 'durationInfo', 'setRegistrationPeriod'], 'date_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['addTime', 'startTime', 'endTime'], 'date_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['isRecurringEvent'], 'recurring_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['recurring'], 'recurring_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['location', 'coordsCH1903', 'journey', 'tourDetailText', 'tourProfile', 'requirements', 'leistungen', 'equipment', 'meetingPoint', 'bookingDetails', 'miscellaneous', 'linkSacRoutePortal'], 'details_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['terms', 'issues'], 'details_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['instructorNotes'], 'more_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['addMinAndMaxMembers'], 'min_max_member_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['generateMainInstructorContactDataFromDb', 'disableOnlineRegistration', 'registrationGoesTo', 'autoConfirm'], 'registration_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['allowDeregistration'], 'deregistration_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['askForAhvNumber', 'addIban'], 'sign_up_form_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['customizeEventRegistrationConfirmationEmailText'], 'event_registration_confirmation_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['addImage'], 'image_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['addGallery'], 'gallery_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['addEnclosure'], 'enclosure_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['source'], 'source_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['cssClass', 'noComments'], 'expert_legend', PaletteManipulator::POSITION_APPEND)
	->applyToPalette('default', 'tl_calendar_events');

// Tour and lastMinuteTour palette
PaletteManipulator::create()
	->addField(['eventType'], 'event_type_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['title', 'teaser', 'alias', 'eventState', 'rescheduledEventDate', 'author', 'instructor', 'mountainguide', 'organizers', 'tourType'], 'title_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['suitableForBeginners', 'tourTechDifficulty'], 'tech_difficulty_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['eventDates', 'durationInfo', 'setRegistrationPeriod'], 'date_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['isRecurringEvent'], 'recurring_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['recurring'], 'recurring_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['location', 'coordsCH1903', 'journey', 'tourDetailText', 'tourProfile', 'requirements', 'leistungen', 'equipment', 'meetingPoint', 'bookingDetails', 'miscellaneous', 'linkSacRoutePortal'], 'details_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['instructorNotes'], 'more_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['addMinAndMaxMembers'], 'min_max_member_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['generateMainInstructorContactDataFromDb', 'disableOnlineRegistration', 'registrationGoesTo', 'autoConfirm'], 'registration_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['allowDeregistration'], 'deregistration_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['askForAhvNumber', 'addIban'], 'sign_up_form_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['customizeEventRegistrationConfirmationEmailText'], 'event_registration_confirmation_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['addGallery'], 'gallery_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['addEnclosure'], 'enclosure_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['source'], 'source_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['cssClass', 'noComments'], 'expert_legend', PaletteManipulator::POSITION_APPEND)
	->applyToPalette(EventType::TOUR, 'tl_calendar_events')
	->applyToPalette(EventType::LAST_MINUTE_TOUR, 'tl_calendar_events');

// generalEvent
// same like tour but remove Fields: 'suitableForBeginners', 'tourTechDifficulty', 'tourProfile', 'mountainguide', 'tourDetailText', 'requirements'
// Add field: 'generalEventDetailText'
PaletteManipulator::create()
	->addField(['eventType'], 'event_type_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['title', 'teaser', 'alias', 'eventState', 'rescheduledEventDate', 'author', 'instructor', 'organizers', 'tourType'], 'title_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['eventDates', 'durationInfo', 'setRegistrationPeriod'], 'date_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['isRecurringEvent'], 'recurring_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['recurring'], 'recurring_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['location', 'coordsCH1903', 'journey', 'generalEventDetailText', 'leistungen', 'equipment', 'meetingPoint', 'bookingDetails', 'miscellaneous'], 'details_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['instructorNotes'], 'more_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['addMinAndMaxMembers'], 'min_max_member_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['generateMainInstructorContactDataFromDb', 'disableOnlineRegistration', 'registrationGoesTo', 'autoConfirm'], 'registration_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['allowDeregistration'], 'deregistration_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['askForAhvNumber', 'addIban'], 'sign_up_form_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['customizeEventRegistrationConfirmationEmailText'], 'event_registration_confirmation_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['addGallery'], 'gallery_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['addEnclosure'], 'enclosure_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['source'], 'source_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['cssClass', 'noComments'], 'expert_legend', PaletteManipulator::POSITION_APPEND)
	->applyToPalette(EventType::GENERAL_EVENT, 'tl_calendar_events');

// Course palette
PaletteManipulator::create()
	->addField(['eventType'], 'event_type_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['singleSRCBroschuere'], 'broschuere_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['title', 'teaser', 'alias', 'courseId', 'eventState', 'rescheduledEventDate', 'author', 'instructor', 'mountainguide', 'organizers', 'courseLevel', 'courseTypeLevel0', 'courseTypeLevel1'], 'title_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['eventDates', 'durationInfo', 'setRegistrationPeriod'], 'date_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['isRecurringEvent'], 'recurring_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['recurring'], 'recurring_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['terms', 'issues', 'location', 'coordsCH1903', 'journey', 'requirements', 'leistungen', 'equipment', 'meetingPoint', 'bookingDetails', 'miscellaneous'], 'details_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['instructorNotes'], 'more_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['addMinAndMaxMembers'], 'min_max_member_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['generateMainInstructorContactDataFromDb', 'disableOnlineRegistration', 'registrationGoesTo', 'autoConfirm'], 'registration_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['allowDeregistration'], 'deregistration_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['askForAhvNumber', 'addIban'], 'sign_up_form_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['customizeEventRegistrationConfirmationEmailText'], 'event_registration_confirmation_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['addImage'], 'image_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['addGallery'], 'gallery_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['addEnclosure'], 'enclosure_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['source'], 'source_legend', PaletteManipulator::POSITION_APPEND)
	->addField(['cssClass', 'noComments'], 'expert_legend', PaletteManipulator::POSITION_APPEND)
	->applyToPalette(EventType::COURSE, 'tl_calendar_events');

// Tour report palette
PaletteManipulator::create()
	->addField(['eventState', 'rescheduledEventDate', 'executionState', 'eventSubstitutionText', 'tourWeatherConditions', 'tourAvalancheConditions', 'tourSpecialIncidents', 'eventReportAdditionalNotices'], 'tour_report_legend', PaletteManipulator::POSITION_APPEND)
	->applyToPalette('tour_report', 'tl_calendar_events');

// Keys
$GLOBALS['TL_DCA']['tl_calendar_events']['config']['sql']['keys']['mountainguide'] = 'index';
$GLOBALS['TL_DCA']['tl_calendar_events']['config']['sql']['keys']['eventState'] = 'index';
$GLOBALS['TL_DCA']['tl_calendar_events']['config']['sql']['keys']['eventReleaseLevel'] = 'index';

// ctable
$GLOBALS['TL_DCA']['tl_calendar_events']['config']['ctable'][] = 'tl_calendar_events_instructor';

// Sort events by startDate ASC instead of startTime DESC
$GLOBALS['TL_DCA']['tl_calendar_events']['list']['sorting']['disableGrouping'] = true;
$GLOBALS['TL_DCA']['tl_calendar_events']['list']['sorting']['fields'] = ['startDate ASC'];

// Global operations
$GLOBALS['TL_DCA']['tl_calendar_events']['list']['global_operations']['plus1year'] = [
	'href'                   => 'transformDates=plus52weeks',
	'class'                  => 'global_op_icon_class',
	'icon'                   => System::getContainer()->get('assets.packages')->getUrl('icons/fontawesome/calendar-plus-regular.svg', 'markocupic_sac_event_tool'),
	'attributes'             => 'data-action="contao--scroll-offset#store" onclick="if(!confirm(\'' . ($GLOBALS['TL_LANG']['MSC']['plus1yearConfirm'] ?? null) . '\'))return false" accesskey="e"',
	'custom_glob_op'         => true,
	'custom_glob_op_options' => ['add_to_menu_group' => 'super', 'sorting' => 10],
];

$GLOBALS['TL_DCA']['tl_calendar_events']['list']['global_operations']['minus1year'] = [
	'href'                   => 'transformDates=minus52weeks',
	'class'                  => 'global_op_icon_class',
	'icon'                   => System::getContainer()->get('assets.packages')->getUrl('icons/fontawesome/calendar-minus-regular.svg', 'markocupic_sac_event_tool'),
	'attributes'             => 'data-action="contao--scroll-offset#store" onclick="if(!confirm(\'' . ($GLOBALS['TL_LANG']['MSC']['minus1yearConfirm'] ?? null) . '\'))return false" accesskey="e"',
	'custom_glob_op'         => true,
	'custom_glob_op_options' => ['add_to_menu_group' => 'super', 'sorting' => 8],
];

$GLOBALS['TL_DCA']['tl_calendar_events']['list']['global_operations']['onloadCallbackExportCalendar'] = [
	'href'                   => 'action=onloadCallbackExportCalendar',
	'class'                  => 'header_icon',
	'icon'                   => System::getContainer()->get('assets.packages')->getUrl('icons/fontawesome/file-excel-regular.svg', 'markocupic_sac_event_tool'),
	'attributes'             => 'data-action="contao--scroll-offset#store" accesskey="e"',
	'custom_glob_op'         => true,
	'custom_glob_op_options' => ['add_to_menu_group' => 'super', 'sorting' => -10],
];

$GLOBALS['TL_DCA']['tl_calendar_events']['list']['global_operations']['onloadCallbackExportCalendar'] = [
	'href'                   => 'action=onloadCallbackExportCalendar',
	'class'                  => 'header_icon',
	'icon'                   => System::getContainer()->get('assets.packages')->getUrl('icons/fontawesome/file-excel-regular.svg', 'markocupic_sac_event_tool'),
	'attributes'             => 'data-action="contao--scroll-offset#store" accesskey="e"',
	'custom_glob_op'         => true,
	'custom_glob_op_options' => ['add_to_menu_group' => 'super', 'sorting' => -10],
];

// Operations
// Overrides for DCA operations and sorting are applied via the loadDataContainer listener..
// See: src/EventListener/Contao/LoadDataContainerListener.php

$GLOBALS['TL_DCA']['tl_calendar_events']['list']['operations']['preview'] = [
	'attributes' => 'target="_blank" rel="noopener"',
	'href'       => 'action=preview', // use a button callback to generate the url
	'icon'       => System::getContainer()->get('assets.packages')->getUrl('icons/fontawesome/presentation-screen-solid.svg', 'markocupic_sac_event_tool'),
	'primary'    => true,
	'prefetch'   => true,
];

$GLOBALS['TL_DCA']['tl_calendar_events']['list']['operations']['registrations'] = [
	'href'     => 'table=tl_calendar_events_member',
	'icon'     => System::getContainer()->get('assets.packages')->getUrl('icons/fontawesome/people-group-solid.svg', 'markocupic_sac_event_tool'),
	'primary'  => true,
	'prefetch' => true,
];

$GLOBALS['TL_DCA']['tl_calendar_events']['list']['operations']['upgradeEventReleaseLevel'] = [
	'attributes' => 'data-action="contao--scroll-offset#store"',
	'href'       => 'act=edit&action=upgradeEventReleaseLevel', // use a button callback to generate the url
	'icon'       => System::getContainer()->get('assets.packages')->getUrl('icons/fontawesome/square-arrow-up-solid.svg', 'markocupic_sac_event_tool'),
	'primary'    => true,
	'prefetch'   => false,
];

$GLOBALS['TL_DCA']['tl_calendar_events']['list']['operations']['downgradeEventReleaseLevel'] = [
	'attributes' => 'data-action="contao--scroll-offset#store"',
	'href'       => 'act=edit&action=downgradeEventReleaseLevel', // use a button callback to generate the url
	'icon'       => System::getContainer()->get('assets.packages')->getUrl('icons/fontawesome/square-arrow-down-solid.svg', 'markocupic_sac_event_tool'),
	'prefetch'   => false,
	'primary'    => false,
];

// Override DCA: tl_class
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['location']['eval']['tl_class'] = 'm12 clr';
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['title']['eval']['tl_class'] = 'm12 clr';
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['author']['eval']['tl_class'] = 'm12 clr';

// Override DCA: startTime
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['startTime']['sorting'] = false;

// Override DCA: startDate
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['startDate']['sorting'] = true;
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['startDate']['flag'] = DataContainer::SORT_DAY_ASC;

// Override DCA: teaser
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['teaser']['eval']['rte'] = null;
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['teaser']['eval']['mandatory'] = true;
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['teaser']['eval']['maxlength'] = 520;

// Add a new field instructorNotes
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['instructorNotes'] = [
	'exclude'   => true,
	'inputType' => 'textarea',
	'eval'      => ['mandatory' => false, 'tl_class' => 'm12 clr'],
	'sql'       => 'text NULL',
];

// Add a new field courseId
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['courseId'] = [
	'exclude'   => true,
	'search'    => true,
	'inputType' => 'text',
	'eval'      => ['doNotCopy' => true, 'mandatory' => false, 'tl_class' => 'm12 clr'],
	'sql'       => "varchar(255) NOT NULL default ''",
];

// Add a new field suitableForBeginners
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['suitableForBeginners'] = [
	'exclude'   => true,
	'filter'    => true,
	'inputType' => 'checkbox',
	'eval'      => ['tl_class' => 'm12 clr'],
	'sql'       => ['type' => 'boolean', 'default' => false],
];

// Add a new field isRecurringEvent
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['isRecurringEvent'] = [
	'exclude'   => true,
	'filter'    => true,
	'inputType' => 'checkbox',
	'eval'      => ['tl_class' => 'm12 clr'],
	'sql'       => ['type' => 'boolean', 'default' => false],
];

// Add a new field eventType
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['eventType'] = [
	'reference' => &$GLOBALS['TL_LANG']['MSC'],
	'exclude'   => true,
	'filter'    => true,
	'inputType' => 'select',
	'eval'      => ['includeBlankOption' => true, 'mandatory' => true, 'submitOnChange' => true, 'tl_class' => 'm12 clr'],
	'sql'       => "varchar(32) NOT NULL default ''",
];

// Add a new field mountainguide
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['mountainguide'] = [
	'exclude'   => true,
	'filter'    => true,
	'reference' => &$GLOBALS['TL_LANG']['tl_calendar_events']['mountainguide_reference'],
	'inputType' => 'select',
	'eval'      => ['tl_class' => 'm12 clr'],
	'options'   => EventMountainGuide::ALL,
	// Attention! This field is not of type boolean
	'sql'       => "int(1) unsigned NOT NULL default 0",
];

// Add a new field mainInstructor
// Hauptleiter (main instructor) is set automatically (the first instructor in the list is set as "Hauptleiter"
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['mainInstructor'] = [
	'exclude'    => true,
	'search'     => true,
	'filter'     => true,
	'sorting'    => true,
	'inputType'  => 'radio',
	'flag'       => DataContainer::SORT_ASC,
	'foreignKey' => 'tl_user.name',
	'eval'       => ['includeBlankOption' => true, 'mandatory' => true, 'tl_class' => 'clr'],
	'sql'        => "int(10) unsigned NOT NULL default 0",
	'relation'   => ['type' => 'hasOne', 'load' => 'eager'],
];

// Add a new field instructor
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['instructor'] = [
	'exclude'   => true,
	'search'    => true,
	'inputType' => 'multiColumnWizard',
	// Save instructors in a child table tl_calendar_events_instructors
	'eval'      => [
		'columnFields' => [
			'instructorId' => [
				'label'            => &$GLOBALS['TL_LANG']['tl_calendar_events']['instructorId'],
				'exclude'          => true,
				'inputType'        => 'select',
				'default'          => BackendUser::getInstance()->id,
				'filter'           => true,
				'relation'         => ['type' => 'hasOne', 'load' => 'eager'],
				'options_callback' => [System::getContainer()->get(CalendarEvents::class), 'listInstructors'],
				'eval'             => ['chosen' => true, 'includeBlankOption' => true, 'mandatory' => true, 'multiple' => false, 'style' => 'width:350px', 'tl_class' => 'hidelabel'],
			],
		],
		'helpWizard'   => false,
		'mandatory'    => true,
		'tl_class'     => 'm12 clr',
	],
	'sql'       => 'blob NULL',
];

// Add a new field terms
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['terms'] = [
	'exclude'   => true,
	'inputType' => 'textarea',
	'eval'      => ['mandatory' => true, 'tl_class' => 'm12 clr'],
	'sql'       => 'text NULL',
];

// Add a new field issues
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['issues'] = [
	'exclude'   => true,
	'inputType' => 'textarea',
	'eval'      => ['mandatory' => true, 'tl_class' => 'm12 clr'],
	'sql'       => 'text NULL',
];

// Add a new field requirements
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['requirements'] = [
	'exclude'   => true,
	'inputType' => 'textarea',
	'eval'      => ['mandatory' => true, 'maxlength' => 300, 'tl_class' => 'm12 clr'],
	'sql'       => 'text NULL',
];

// Add a new field leistungen
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['leistungen'] = [
	'exclude'   => true,
	'inputType' => 'textarea',
	'eval'      => ['mandatory' => false, 'maxlength' => 200, 'tl_class' => 'm12 clr'],
	'sql'       => 'text NULL',
];

// Add a new field courseLevel
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['courseLevel'] = [
	'exclude'   => true,
	'search'    => true,
	'filter'    => true,
	'inputType' => 'select',
	'options'   => System::getContainer()->get(CourseLevels::class)->getAll(),
	'eval'      => ['mandatory' => true, 'tl_class' => 'm12 clr'],
	'sql'       => 'int(10) unsigned NULL',
];

// Add a new field courseTypeLevel0
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['courseTypeLevel0'] = [
	'exclude'   => true,
	'search'    => true,
	'filter'    => true,
	'inputType' => 'select',
	'eval'      => ['includeBlankOption' => true, 'mandatory' => true, 'multiple' => false, 'submitOnChange' => true, 'tl_class' => 'm12 clr'],
	'sql'       => "int(10) unsigned NOT NULL default 0",
];

// Add a new field courseTypeLevel1
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['courseTypeLevel1'] = [
	'exclude'    => true,
	'search'     => true,
	'filter'     => true,
	'inputType'  => 'select',
	'foreignKey' => 'tl_course_sub_type.name',
	'relation'   => ['type' => 'hasOne', 'load' => 'lazy'],
	'eval'       => ['mandatory' => true, 'multiple' => false, 'tl_class' => 'm12 clr'],
	'sql'        => "int(10) unsigned NOT NULL default 0",
];

// Add a new field organizers
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['organizers'] = [
	'exclude'    => true,
	'search'     => true,
	'filter'     => true,
	'sorting'    => true,
	'inputType'  => 'select',
	'foreignKey' => 'tl_event_organizer.title',
	'eval'       => ['chosen' => true, 'includeBlankOption' => false, 'mandatory' => true, 'multiple' => true, 'tl_class' => 'm12 clr'],
	'sql'        => 'blob NULL',
];

// Add a new field equipment
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['equipment'] = [
	'exclude'   => true,
	'inputType' => 'textarea',
	'eval'      => ['mandatory' => false, 'tl_class' => 'm12 clr'],
	'sql'       => 'text NULL',
];

// Add a new field durationInfo
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['durationInfo'] = [
	'search'    => true,
	'filter'    => true,
	'exclude'   => true,
	'inputType' => 'select',
	'eval'      => ['includeBlankOption' => true, 'mandatory' => true, 'rgxp' => 'durationInfo', 'tl_class' => 'm12 clr'],
	'sql'       => "varchar(32) NOT NULL default ''",
];

// Add a new field instructorNotes
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['instructorNotes'] = [
	'exclude'   => true,
	'inputType' => 'textarea',
	'eval'      => ['mandatory' => false, 'tl_class' => 'm12 clr'],
	'sql'       => 'text NULL',
];

// Add a new field addMinMaxMembers
// Add minimum and maximum members (set up to "true" by default, when creating a new event)
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['addMinAndMaxMembers'] = [
	'exclude'   => true,
	'filter'    => true,
	'inputType' => 'checkbox',
	'eval'      => ['submitOnChange' => true, 'tl_class' => 'm12 clr'],
	'sql'       => ['type' => 'boolean', 'default' => true],
];

// Add a new field minMembers
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['minMembers'] = [
	'exclude'   => true,
	'search'    => true,
	'inputType' => 'text',
	'eval'      => ['customRgxp' => '/^(?:[2-9]|[1-9][0-9]|[1-9][0-9]{2})$/', 'errorMsg' => $GLOBALS['TL_LANG']['ERR']['invalidMinOrMaxMemberValue'], 'mandatory' => true, 'rgxp' => 'custom', 'tl_class' => 'm12 clr'],
	'sql'       => 'int(3) unsigned NULL',
];

// Add a new field maxMembers
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['maxMembers'] = [
	'exclude'   => true,
	'search'    => true,
	'inputType' => 'text',
	'eval'      => ['customRgxp' => '/^(?:[2-9]|[1-9][0-9]|[1-9][0-9]{2})$/', 'errorMsg' => $GLOBALS['TL_LANG']['ERR']['invalidMinOrMaxMemberValue'], 'mandatory' => true, 'rgxp' => 'custom', 'tl_class' => 'm12 clr'],
	'sql'       => 'int(3) unsigned NULL',
];

// Add a new field bookingDetails
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['bookingDetails'] = [
	'exclude'   => true,
	'inputType' => 'textarea',
	'eval'      => ['mandatory' => false, 'tl_class' => 'm12 clr'],
	'sql'       => 'text NULL',
];

// Add a new field miscellaneous
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['miscellaneous'] = [
	'exclude'   => true,
	'inputType' => 'textarea',
	'eval'      => ['mandatory' => false, 'tl_class' => 'm12 clr'],
	'sql'       => 'text NULL',
];

// Add a new field addIban
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['addIban'] = [
	'exclude'   => true,
	'filter'    => true,
	'inputType' => 'checkbox',
	'eval'      => ['mandatory' => false, 'submitOnChange' => true, 'tl_class' => 'm12 clr'],
	'sql'       => ['type' => 'boolean', 'default' => false],
];

// Add a new field iban
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['iban'] = [
	'exclude'   => true,
	'inputType' => 'text',
	'eval'      => ['mandatory' => true, 'rgxp' => 'alnum', 'tl_class' => 'm12 clr'],
	'sql'       => "varchar(32) NOT NULL default ''",
];

// Add a new field ibanBeneficiary
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['ibanBeneficiary'] = [
	'exclude'   => true,
	'inputType' => 'textarea',
	'search'    => true,
	'eval'      => ['mandatory' => true, 'tl_class' => 'm12 clr'],
	'sql'       => 'text NULL',
];

// Add a new field eventDates
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['eventDates'] = [
	'exclude'   => true,
	'inputType' => 'multiColumnWizard',
	'eval'      => [
		'buttons'         => ['up' => false, 'down' => false],
		'columnsCallback' => [CalendarEvents::class, 'listFixedDates'],
		'mandatory'       => true,
		'tl_class'        => 'm12 clr',
	],
	'sql'       => 'blob NULL',
];

// Add a new field eventState
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['eventState'] = [
	'exclude'   => true,
	'filter'    => true,
	'inputType' => 'select',
	'options'   => EventState::ALL,
	'reference' => &$GLOBALS['TL_LANG']['tl_calendar_events'],
	'eval'      => ['blankOptionLabel' => &$GLOBALS['TL_LANG']['tl_calendar_events']['noSpecificEventState'], 'doNotCopy' => true, 'includeBlankOption' => true, 'mandatory' => false, 'submitOnChange' => true, 'tl_class' => 'm12 clr'],
	'sql'       => "varchar(64) NOT NULL default ''",
];

// Add a new field rescheduledEventDate
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['rescheduledEventDate'] = [
	'exclude'   => true,
	'inputType' => 'text',
	'eval'      => ['datepicker' => true, 'doNotCopy' => true, 'mandatory' => true, 'rgxp' => 'date', 'tl_class' => 'm12 clr wizard'],
	'sql'       => "bigint(20) unsigned NULL",
];

// Add a new field meetingPoint
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['meetingPoint'] = [
	'exclude'   => true,
	'inputType' => 'textarea',
	'eval'      => ['mandatory' => false, 'tl_class' => 'm12 clr'],
	'sql'       => 'text NULL',
];

// Add a new field singleSRCBroschuere
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['singleSRCBroschuere'] = [
	'exclude'   => true,
	'inputType' => 'fileTree',
	'eval'      => ['extensions' => '%contao.image.valid_extensions%', 'fieldType' => 'radio', 'filesOnly' => true, 'mandatory' => false, 'tl_class' => 'm12 clr'],
	'sql'       => 'binary(16) NULL',
];

// Add a new field askForAhvNumber
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['askForAhvNumber'] = [
	'exclude'   => true,
	'filter'    => true,
	'inputType' => 'checkbox',
	'eval'      => ['tl_class' => 'm12 clr'],
	'sql'       => ['type' => 'boolean', 'default' => false],
];

// Add a new field generateMainInstructorContactDataFromDb
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['generateMainInstructorContactDataFromDb'] = [
	'filter'    => true,
	'sorting'   => true,
	'exclude'   => true,
	'default'   => BackendUser::getInstance()->generateMainInstructorContactDataFromDb,
	'inputType' => 'checkbox',
	'eval'      => ['tl_class' => 'm12 clr'],
	'sql'       => ['type' => 'boolean', 'default' => false],
];

// Add a new field disableOnlineRegistration
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['disableOnlineRegistration'] = [
	'filter'    => true,
	'sorting'   => true,
	'exclude'   => true,
	'default'   => (int)BackendUser::getInstance()->disableOnlineRegistration,
	'inputType' => 'checkbox',
	'eval'      => ['doNotCopy' => false, 'tl_class' => 'm12 clr'],
	'sql'       => ['type' => 'boolean', 'default' => false],
];

// Add a new field registrationGoesTo
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['registrationGoesTo'] = [
	'exclude'   => true,
	'filter'    => true,
	'inputType' => 'select',
	'eval'      => ['chosen' => false, 'includeBlankOption' => true, 'multiple' => false, 'tl_class' => 'm12 clr'],
	'sql'       => "int(10) unsigned NOT NULL default 0",
];

// Add a new field autoConfirm
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['autoConfirm'] = [
	'exclude'   => true,
	'filter'    => true,
	'inputType' => 'checkbox',
	'eval'      => ['tl_class' => 'm12 clr'],
	'sql'       => ['type' => 'boolean', 'default' => false],
];

// Add a new field setRegistrationPeriod
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['setRegistrationPeriod'] = [
	'exclude'   => true,
	'inputType' => 'checkbox',
	'eval'      => ['doNotCopy' => true, 'submitOnChange' => true, 'tl_class' => 'm12 clr'],
	'sql'       => ['type' => 'boolean', 'default' => false],
];

// Add a new field registrationStartDate
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['registrationStartDate'] = [
	'default'   => strtotime(Date::parse('Y-m-d')),
	'exclude'   => true,
	'inputType' => 'text',
	'eval'      => ['datepicker' => true, 'doNotCopy' => true, 'mandatory' => true, 'rgxp' => 'date', 'tl_class' => 'w50 wizard'],
	'sql'       => 'bigint(20) unsigned NULL',
];

// Add a new field registrationEndDate
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['registrationEndDate'] = [
	'default'   => strtotime(Date::parse('Y-m-d')) + (2 * 24 * 3600) - 60,
	'exclude'   => true,
	'inputType' => 'text',
	'eval'      => ['datepicker' => true, 'doNotCopy' => true, 'mandatory' => true, 'rgxp' => 'datim', 'tl_class' => 'w50 wizard'],
	'sql'       => 'bigint(20) unsigned NULL',
];

// Add a new field allowDeregistration
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['allowDeregistration'] = [
	'exclude'   => true,
	'filter'    => true,
	'inputType' => 'checkbox',
	'eval'      => ['submitOnChange' => true, 'tl_class' => 'm12 clr'],
	'sql'       => ['type' => 'boolean', 'default' => false],
];

// Add a new field deregistrationLimit
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['deregistrationLimit'] = [
	'exclude'   => true,
	'filter'    => true,
	'inputType' => 'select',
	'options'   => range(1, 720),
	'eval'      => ['nospace' => true, 'rgxp' => 'natural', 'tl_class' => 'm12 clr'],
	'sql'       => "int(10) unsigned NOT NULL default 0",
];

// Add a new field addGallery
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['addGallery'] = [
	'exclude'   => true,
	'filter'    => true,
	'inputType' => 'checkbox',
	'eval'      => ['submitOnChange' => true, 'tl_class' => 'm12 clr'],
	'sql'       => ['type' => 'boolean', 'default' => false],
];

// Add a new field multiSRC
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['multiSRC'] = [
	'exclude'   => true,
	'inputType' => 'fileTree',
	'eval'      => ['extensions' => 'jpg,jpeg,png', 'fieldType' => 'checkbox', 'files' => true, 'filesOnly' => true, 'isGallery' => true, 'isSortable' => true, 'mandatory' => true, 'multiple' => true, 'orderField' => 'orderSRC', 'tll_class' => 'm12 clr'],
	'sql'       => 'blob NULL',
];

// Add a new field orderSRC
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['orderSRC'] = [
	'sql' => 'blob NULL',
];

// Add a new field tour type
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['tourType'] = [
	'exclude'    => true,
	'filter'     => true,
	'inputType'  => 'select',
	'foreignKey' => 'tl_tour_type.title',
	'relation'   => ['type' => 'hasMany', 'load' => 'eager'],
	'eval'       => ['chosen' => true, 'includeBlankOption' => true, 'mandatory' => true, 'multiple' => true, 'tl_class' => 'm12 clr'],
	'sql'        => 'blob NULL',
];

// Add a new field tourTechDifficulty
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['tourTechDifficulty'] = [
	'exclude'   => true,
	'inputType' => 'multiColumnWizard',
	'eval'      => [
		'columnFields' => [
			'tourTechDifficultyMin' => [
				'label'            => &$GLOBALS['TL_LANG']['tl_calendar_events']['tourTechDifficultyMin'],
				'exclude'          => true,
				'inputType'        => 'select',
				'reference'        => &$GLOBALS['TL_LANG']['tl_calendar_events'],
				'options_callback' => [CalendarEvents::class, 'getTourDifficulties'],
				'relation'         => [
					'type' => 'hasMany',
					'load' => 'eager',
				],
				'foreignKey'       => 'tl_tour_difficulty.shortcut',
				'eval'             => ['includeBlankOption' => true, 'mandatory' => true, 'tl_class' => 'hidelabel'],
			],
			'tourTechDifficultyMax' => [
				'label'            => &$GLOBALS['TL_LANG']['tl_calendar_events']['tourTechDifficultyMax'],
				'exclude'          => true,
				'inputType'        => 'select',
				'reference'        => &$GLOBALS['TL_LANG']['tl_calendar_events'],
				'options_callback' => [CalendarEvents::class, 'getTourDifficulties'],
				'relation'         => ['type' => 'hasMany', 'load' => 'eager'],
				'foreignKey'       => 'tl_tour_difficulty.shortcut',
				'eval'             => ['includeBlankOption' => true, 'mandatory' => false, 'tl_class' => 'hidelabel'],
			],
		],
		'mandatory'    => true,
		'tl_class'     => 'm12 clr',
	],
	'sql'       => 'blob NULL',
];

// Add a new field tourProfile
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['tourProfile'] = [
	'exclude'   => true,
	'inputType' => 'multiColumnWizard',
	'eval'      => [
		'columnFields' => [
			'tourProfileAscentMeters'  => [
				'label'     => &$GLOBALS['TL_LANG']['tl_calendar_events']['tourProfileAscentMeters'],
				'inputType' => 'text',
				'reference' => &$GLOBALS['TL_LANG']['tl_calendar_events'],
				'eval'      => ['datepicker' => false, 'mandatory' => false, 'rgxp' => 'natural', 'tl_class' => 'hidelabel'],
			],
			'tourProfileAscentTime'    => [
				'label'     => &$GLOBALS['TL_LANG']['tl_calendar_events']['tourProfileAscentTime'],
				'inputType' => 'text',
				'eval'      => ['datepicker' => false, 'mandatory' => false, 'rgxp' => 'digit', 'tl_class' => 'hidelabel'],
			],
			'tourProfileDescentMeters' => [
				'label'     => &$GLOBALS['TL_LANG']['tl_calendar_events']['tourProfileDescentMeters'],
				'inputType' => 'text',
				'reference' => &$GLOBALS['TL_LANG']['tl_calendar_events'],
				'eval'      => ['datepicker' => false, 'mandatory' => false, 'rgxp' => 'natural', 'tl_class' => 'hidelabel'],
			],
			'tourProfileDescentTime'   => [
				'label'     => &$GLOBALS['TL_LANG']['tl_calendar_events']['tourProfileDescentTime'],
				'inputType' => 'text',
				'eval'      => ['datepicker' => false, 'mandatory' => false, 'rgxp' => 'digit', 'tl_class' => 'hidelabel'],
			],
		],
		'mandatory'    => false,
		'tl_class'     => 'm12 clr',
	],
	'sql'       => 'blob NULL',
];

// Contao 5.7+: use the row wizard of the Contao core instead of the MultiColumnWizard.
// The stored data (one row per entry, the column names as keys) stays the same.
if (class_exists(RowWizard::class)) {
	// The date picker is added by Feature\RowWizardDatePicker (columns with the rgxp "date", "time" or "datim").
	// Empty and invalid dates are rejected by CalendarEvents::validateEventDates().
	$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['eventDates'] = [
		'exclude'   => true,
		'inputType' => 'rowWizard',
		'fields'    => [
			'new_repeat' => [
				'label'     => null,
				'inputType' => 'text',
				'eval'      => ['rgxp' => 'date', 'style' => 'width:100px'],
			],
		],
		'eval'      => [
			'min'       => 1,
			'mandatory' => true,
			'tl_class'  => 'm12 clr',
		],
		'sql'       => 'blob NULL',
	];

	foreach (['instructor', 'tourTechDifficulty', 'tourProfile'] as $fieldName) {
		$field = $GLOBALS['TL_DCA']['tl_calendar_events']['fields'][$fieldName];

		$field['inputType'] = 'rowWizard';
		$field['fields'] = $field['eval']['columnFields'];
		$field['eval']['tl_class'] = 'm12 clr';
		unset($field['eval']['columnFields']);

		// The row wizard returns null for an empty column (e.g. a select menu without selection),
		// the MultiColumnWizard stored an empty string. Keep the stored data the same.
		foreach (array_keys($field['fields']) as $columnName) {
			$field['fields'][$columnName]['save_callback'][] = static fn(mixed $value): mixed => $value ?? '';
		}

		// The row wizard does not check "mandatory" itself and submits no row if it is empty.
		// With at least one row the mandatory columns of that row are validated.
		if ($field['eval']['mandatory'] ?? false) {
			$field['eval']['min'] = 1;
		}

		$GLOBALS['TL_DCA']['tl_calendar_events']['fields'][$fieldName] = $field;
	}
}

// Add a new field tourDetailText
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['tourDetailText'] = [
	'exclude'   => true,
	'inputType' => 'textarea',
	/** @todo maxlength 700 */
	'eval'      => ['mandatory' => true, 'tl_class' => 'm12 clr'],
	'sql'       => 'text NULL',
];

// Add a new field generalEventDetailText
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['generalEventDetailText'] = [
	'exclude'   => true,
	'inputType' => 'textarea',
	'eval'      => ['mandatory' => false, 'tl_class' => 'm12 clr'],
	'sql'       => 'text NULL',
];

// Add a new field eventReleaseLevel
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['eventReleaseLevel'] = [
	'exclude'    => true,
	'filter'     => true,
	'sorting'    => true,
	'inputType'  => 'select',
	'foreignKey' => 'tl_event_release_level_policy.title',
	'relation'   => ['type' => 'hasOne', 'load' => 'lazy'],
	'eval'       => ['doNotCopy' => false, 'mandatory' => true, 'tl_class' => 'm12 clr'],
	'sql'        => "int(10) unsigned NOT NULL default 0",
];

// Add a new field customizeEventRegistrationConfirmationEmailText
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['customizeEventRegistrationConfirmationEmailText'] = [
	'exclude'   => true,
	'filter'    => false,
	'inputType' => 'checkbox',
	'eval'      => ['submitOnChange' => true, 'tl_class' => 'm12 clr'],
	'sql'       => ['type' => 'boolean', 'default' => false],
];

// Add a new field customEventRegistrationConfirmationEmailText
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['customEventRegistrationConfirmationEmailText'] = [
	'exclude'   => true,
	'inputType' => 'textarea',
	'eval'      => ['allowHtml' => true, 'decodeEntities' => false, 'mandatory' => false, 'preserveTags' => true, 'tl_class' => 'm12 clr'],
	'sql'       => 'text NULL',
];

// Timestamp of the sent event reminder (see Feature\EventReminder: EventReminderCron/SendEventReminderHandler), 0 = not sent yet
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['eventReminderSentAt'] = [
	'exclude'   => true,
	'inputType' => 'text',
	'eval'      => ['doNotCopy' => true, 'doNotShow' => true, 'readonly' => true, 'rgxp' => 'datim', 'tl_class' => 'w50'],
	'sql'       => 'int(10) unsigned NOT NULL default 0',
];

// ****** Tour report fields **********:

// Add a new field filledInEventReportForm
// This field is autofilled if a user has filled in the event report
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['filledInEventReportForm'] = [
	'exclude' => false,
	'eval'    => ['doNotCopy' => true, 'doNotShow' => true, 'tl_class' => 'm12 clr'],
	'sql'     => ['type' => 'boolean', 'default' => false],
];

// Add a new field executionState
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['executionState'] = [
	'exclude'   => true,
	'filter'    => true,
	'inputType' => 'select',
	'options'   => EventExecutionState::ALL,
	'reference' => &$GLOBALS['TL_LANG']['tl_calendar_events'],
	'eval'      => ['doNotCopy' => true, 'doNotShow' => true, 'includeBlankOption' => true, 'mandatory' => true, 'submitOnChange' => true, 'tl_class' => 'm12 clr'],
	'sql'       => "varchar(64) NOT NULL default ''",
];

// Add a new field coordsCH1903
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['coordsCH1903'] = [
	'exclude'   => true,
	'search'    => true,
	'sorting'   => true,
	'inputType' => 'text',
	'eval'      => ['decodeEntities' => true, 'mandatory' => false, 'maxlength' => 255, 'preserveTags' => true, 'rgxp' => 'swisstopoCoords', 'tl_class' => 'm12 clr'],
	'sql'       => "varchar(255) NOT NULL default ''",
];

// Add a new field journey
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['journey'] = [
	'exclude'    => true,
	'filter'     => true,
	'inputType'  => 'select',
	'foreignKey' => 'tl_calendar_events_journey.title',
	'relation'   => ['type' => 'hasOne', 'load' => 'lazy'],
	'eval'       => ['includeBlankOption' => true, 'mandatory' => true, 'multiple' => false, 'tl_class' => 'm12 clr'],
	'sql'        => "varchar(255) NOT NULL default ''",
];

// Add a new field linkSacRoutePortal
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['linkSacRoutePortal'] = [
	'exclude'   => true,
	'search'    => true,
	'sorting'   => true,
	'inputType' => 'text',
	'eval'      => ['mandatory' => false, 'maxlength' => 255, 'tl_class' => 'm12 clr'],
	'sql'       => "varchar(255) NOT NULL default ''",
];

// Add a new field eventSubstitutionText
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['eventSubstitutionText'] = [
	'exclude'   => true,
	'inputType' => 'textarea',
	'eval'      => ['doNotCopy' => true, 'maxlength' => 128, 'tl_class' => 'm12 clr'],
	'sql'       => 'text NULL',
];

// Add a new field tourWeatherConditions
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['tourWeatherConditions'] = [
	'exclude'   => true,
	'inputType' => 'textarea',
	'eval'      => ['doNotCopy' => true, 'mandatory' => true, 'tl_class' => 'm12 clr'],
	'sql'       => 'text NULL',
];

// Add a new field tourAvalancheConditions
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['tourAvalancheConditions'] = [
	'exclude'   => true,
	'inputType' => 'select',
	'options'   => System::getContainer()->get(AvalancheLevel::class)->getAll(),
	'reference' => &$GLOBALS['TL_LANG']['tl_calendar_events'],
	'eval'      => ['doNotCopy' => true, 'includeBlankOption' => false, 'mandatory' => true, 'multiple' => false, 'tl_class' => 'm12 clr'],
	'sql'       => "varchar(255) NOT NULL default ''",
];

// Add a new field tourSpecialIncidents
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['tourSpecialIncidents'] = [
	'exclude'   => true,
	'inputType' => 'textarea',
	'eval'      => ['doNotCopy' => true, 'mandatory' => false, 'tl_class' => 'm12 clr'],
	'sql'       => 'text NULL',
];

// Add a new field eventReportAdditionalNotices
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['eventReportAdditionalNotices'] = [
	'exclude'   => true,
	'inputType' => 'textarea',
	'eval'      => ['doNotCopy' => true, 'mandatory' => false, 'tl_class' => 'm12 clr'],
	'sql'       => 'text NULL',
];

// Allow for these fields editing on first release level only
$allowEditingOnFirstReleaseLevelOnly = [
	'suitableForBeginners',
	'eventType',
	'title',
	'instructorNotes',
	'author',
	'organizers',
	'instructor',
	'mountainguide',
	'courseLevel',
	'courseTypeLevel0',
	'courseTypeLevel1',
	'eventDates',
	'durationInfo',
	'tourType',
	'tourTechDifficulty',
	'requirements',
	'leistungen',
	'addMinAndMaxMembers',
	'minMembers',
	'maxMembers',
	'setRegistrationPeriod',
	'registrationStartDate', // do not add 'registrationEndDate'
	'disableOnlineRegistration',
	'allowDeregistration',
	'deregistrationLimit',
];

foreach ($allowEditingOnFirstReleaseLevelOnly as $field) {
	$GLOBALS['TL_DCA']['tl_calendar_events']['fields'][$field]['allowEditingOnFirstReleaseLevelOnly'] = true;
}

// DoNotCopy - Settings
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['published']['eval']['doNotCopy'] = true;
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['courseId']['eval']['doNotCopy'] = true;
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['author']['eval']['doNotCopy'] = false;
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['startDate']['eval']['doNotCopy'] = false;
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['endDate']['eval']['doNotCopy'] = false;
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['startTime']['eval']['doNotCopy'] = false;
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['endTime']['eval']['doNotCopy'] = false;
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['eventReleaseLevel']['eval']['doNotCopy'] = false;
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['setRegistrationPeriod']['eval']['doNotCopy'] = true;
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['registrationStartDate']['eval']['doNotCopy'] = true;
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['registrationEndDate']['eval']['doNotCopy'] = true;
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['eventState']['eval']['doNotCopy'] = true;
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['executionState']['eval']['doNotCopy'] = true;
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['tourAvalancheConditions']['eval']['doNotCopy'] = true;
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['tourSpecialIncidents']['eval']['doNotCopy'] = true;
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['tourWeatherConditions']['eval']['doNotCopy'] = true;
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['eventSubstitutionText']['eval']['doNotCopy'] = true;
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['eventReportAdditionalNotices']['eval']['doNotCopy'] = true;
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['filledInEventReportForm']['eval']['doNotCopy'] = true;
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['disableOnlineRegistration']['eval']['doNotCopy'] = false;
$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['rescheduledEventDate']['eval']['doNotCopy'] = true;

// Event feedback: the field is removed in Feature\EventFeedback\DataContainer\CalendarEvents
// if the feedback is not set up completely on the calendar. See docs/features/event-feedback.md
PaletteManipulator::create()
	->addLegend('sac_event_feedback_legend', 'gallery_legend', PaletteManipulator::POSITION_BEFORE)
	->addField('enableOnlineEventFeedback', 'sac_event_feedback_legend', PaletteManipulator::POSITION_APPEND)
	->applyToPalette('default', 'tl_calendar_events')
	->applyToPalette(EventType::TOUR, 'tl_calendar_events')
	->applyToPalette(EventType::LAST_MINUTE_TOUR, 'tl_calendar_events')
	->applyToPalette(EventType::COURSE, 'tl_calendar_events')
	->applyToPalette(EventType::GENERAL_EVENT, 'tl_calendar_events');

$GLOBALS['TL_DCA']['tl_calendar_events']['fields']['enableOnlineEventFeedback'] = [
	'exclude'   => true,
	'filter'    => true,
	'inputType' => 'checkbox',
	'eval'      => ['tl_class' => 'w50'],
	'sql'       => "char(1) NOT NULL default ''",
];
