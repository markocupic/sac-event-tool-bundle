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

use Markocupic\SacEventToolBundle\Controller\BackendModule\SacBackendUserRolesExportController;
use Markocupic\SacEventToolBundle\Feature\EventFeedback\Controller\FrontendModule\EventFeedbackFormController;
use Markocupic\SacEventToolBundle\Feature\EventMemberExport\Controller\EventMemberExportController;
use Markocupic\SacEventToolBundle\Feature\EventStats\Controller\EventStatsController;
use Markocupic\SacEventToolBundle\Feature\UserExport\Controller\UserExportController;
use Markocupic\SacEventToolBundle\Controller\FrontendModule\CsvEventMemberExportController;
use Markocupic\SacEventToolBundle\Controller\FrontendModule\CsvUserExportController;
use Markocupic\SacEventToolBundle\Controller\FrontendModule\EventDeregistrationController;
use Markocupic\SacEventToolBundle\Controller\FrontendModule\EventFilterFormController;
use Markocupic\SacEventToolBundle\Controller\FrontendModule\EventListController;
use Markocupic\SacEventToolBundle\Controller\FrontendModule\EventRegistrationCheckoutLinkController;
use Markocupic\SacEventToolBundle\Controller\FrontendModule\EventRegistrationController;
use Markocupic\SacEventToolBundle\Controller\FrontendModule\JahresprogrammExportController;
use Markocupic\SacEventToolBundle\Controller\FrontendModule\MemberDashboardAvatarUploadController;
use Markocupic\SacEventToolBundle\Controller\FrontendModule\MemberDashboardDeleteProfileController;
use Markocupic\SacEventToolBundle\Controller\FrontendModule\MemberDashboardEditProfileController;
use Markocupic\SacEventToolBundle\Controller\FrontendModule\MemberDashboardPastEventsController;
use Markocupic\SacEventToolBundle\Controller\FrontendModule\PilatusExportController;
use Markocupic\SacEventToolBundle\Controller\FrontendModule\PrintTourListButtonController;
use Markocupic\SacEventToolBundle\Controller\FrontendModule\TourDifficultyListController;

// Backend Modules
$GLOBALS['TL_LANG']['MOD']['sac_be_modules'] = ['SAC Module'];
$GLOBALS['TL_LANG']['MOD']['calendar'] = ['SAC Event-Tool'];
$GLOBALS['TL_LANG']['MOD']['sac_course_main_types_tool'] = ['Kurs-Hauptkategorien'];
$GLOBALS['TL_LANG']['MOD']['sac_course_sub_types_tool'] = ['Kurs-Unterkategorien'];
$GLOBALS['TL_LANG']['MOD']['sac_event_journey_tool'] = ['Event Anreise-Art-Tool'];
$GLOBALS['TL_LANG']['MOD']['sac_event_organizer_tool'] = ['Organisierende Gruppen'];
$GLOBALS['TL_LANG']['MOD']['sac_event_release_tool'] = ['Event-Freigabestufen-Tool'];
$GLOBALS['TL_LANG']['MOD']['sac_event_type_tool'] = ['SAC Event-Art-Tool'];
$GLOBALS['TL_LANG']['MOD']['sac_member_database'] = ['SAC Mitgliederdatenbank'];
$GLOBALS['TL_LANG']['MOD']['sac_section_tool'] = ['SAC Sektionen und OG'];
$GLOBALS['TL_LANG']['MOD']['sac_tour_difficulty_tool'] = ['Schwierigkeitsgrade für Touren'];
$GLOBALS['TL_LANG']['MOD']['sac_tour_type_tool'] = ['Tourentypen'];
$GLOBALS['TL_LANG']['MOD']['sac_user_role_tool'] = ['Vereinsfunktionen-Tool'];
$GLOBALS['TL_LANG']['MOD']['sac_permission_tool'] = ['Permission-Tool'];
$GLOBALS['TL_LANG']['MOD']['sac_event_completion_reminder_log'] = ['Reminder für Event-Abschluss', 'Versandprotokoll der Reminder an offene Aufgaben nach dem Event-Abschluss.'];
$GLOBALS['TL_LANG']['MOD']['event_registration_reminder_notification'] = ['Reminder für Event-Anmeldungen', 'Versandprotokoll der Reminder an Leiter mit unbearbeiteten Event-Anmeldungen.'];
$GLOBALS['TL_LANG']['MOD'][SacBackendUserRolesExportController::BACKEND_MODULE_TYPE] = ['Export Vereinsfunktionen'];
$GLOBALS['TL_LANG']['MOD'][UserExportController::BACKEND_MODULE_TYPE] = ['Export Benutzer und Mitglieder', 'Backend-Benutzer und Mitglieder mit ihren Rollen und Gruppen als CSV-Datei exportieren.'];
$GLOBALS['TL_LANG']['MOD'][EventMemberExportController::BACKEND_MODULE_TYPE] = ['Export Event-Teilnehmer', 'Anmeldungen der Events eines Zeitraums als CSV-Datei exportieren.'];
$GLOBALS['TL_LANG']['MOD'][EventStatsController::BACKEND_MODULE_TYPE] = ['SAC Pilatus Event Statistiken', 'SAC Pilatus Event Statistiken ansehen.'];
$GLOBALS['TL_LANG']['MOD']['event_feedback'] = ['Event Feedback', 'Abgegebene Event-Auswertungen der Teilnehmenden.'];
$GLOBALS['TL_LANG']['MOD']['event_feedback_reminder'] = ['Event Feedback Reminder', 'Geplante Aufforderungen an die Teilnehmenden, die Event-Auswertung auszufüllen.'];
$GLOBALS['TL_LANG']['MOD']['sac_pilatus_surveys'] = ['SAC-Pilatus Umfragen'];
$GLOBALS['TL_LANG']['MOD']['abo_survey'] = ['Abo-Umfrage', 'Eingaben der Mitglieder zur Abo-Umfrage (White Risk / SchweizMobil).'];

// Contao legacy frontend modules
$GLOBALS['TL_LANG']['FMD']['eventToolCalendarEventPreviewReader'] = ['Event Reader Vorschau'];
$GLOBALS['TL_LANG']['FMD']['sac_event_tool_frontend_modules'] = ['SAC Frontend Module'];

// Contao 5 ready frontend modules
$GLOBALS['TL_LANG']['FMD'][CsvEventMemberExportController::TYPE] = ['SAC-Event-Teilnehmer Export'];
$GLOBALS['TL_LANG']['FMD'][CsvUserExportController::TYPE] = ['SAC-Member- und Backend-User CSV-Export-Funktion'];
$GLOBALS['TL_LANG']['FMD'][EventFilterFormController::TYPE] = ['SAC-Event-Liste-Filter'];
$GLOBALS['TL_LANG']['FMD'][EventListController::TYPE] = ['SAC Event Auflistungs Modul'];
$GLOBALS['TL_LANG']['FMD'][EventRegistrationCheckoutLinkController::TYPE] = ['Link zur Checkout-Seite für Event-Anmeldung'];
$GLOBALS['TL_LANG']['FMD'][EventRegistrationController::TYPE] = ['SAC Event Registrierungsformular'];
$GLOBALS['TL_LANG']['FMD'][JahresprogrammExportController::TYPE] = ['SAC Event-Export für Jahresprogramm'];
$GLOBALS['TL_LANG']['FMD'][MemberDashboardAvatarUploadController::TYPE] = ['SAC Mitgliederkonto Dashboard - Avatar-Upload-Formular'];
$GLOBALS['TL_LANG']['FMD'][MemberDashboardDeleteProfileController::TYPE] = ['SAC Mitgliederkonto Dashboard - Profil löschen'];
$GLOBALS['TL_LANG']['FMD'][MemberDashboardEditProfileController::TYPE] = ['SAC Mitgliederkonto Dashboard - Profil bearbeiten'];
$GLOBALS['TL_LANG']['FMD'][MemberDashboardPastEventsController::TYPE] = ['SAC Mitgliederkonto Dashboard - Meine absolvierten Events'];
$GLOBALS['TL_LANG']['FMD'][PilatusExportController::TYPE] = ['SAC Event-Export 2021 für Monatszeitschrift'];
$GLOBALS['TL_LANG']['FMD'][TourDifficultyListController::TYPE] = ['Schwierigkeitsgrade Tabelle mit Erklärungen als Modalfenster'];
$GLOBALS['TL_LANG']['FMD'][PrintTourListButtonController::TYPE] = ['Tour-Liste drucken button'];
$GLOBALS['TL_LANG']['FMD'][EventDeregistrationController::TYPE] = ['SAC Mitgliederkonto Dashboard - Event-Abmeldeformular'];
$GLOBALS['TL_LANG']['FMD']['event_feedback'] = 'Event Feedback';
$GLOBALS['TL_LANG']['FMD'][EventFeedbackFormController::TYPE] = ['Event Feedback Formular', 'Zeigt angemeldeten Mitgliedern das Auswertungsformular eines Events (Link mit Token aus der Benachrichtigung).'];
