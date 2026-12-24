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

use Codefog\HasteBundle\Form\Form;
use Contao\Config;
use Contao\CoreBundle\Framework\ContaoFramework;
use Markocupic\SacEventToolBundle\Config\EventType;
use Symfony\Component\HttpFoundation\Request;

/**
 * Builds the export form of the frontend module and the backend module.
 */
class EventMemberExportFormFactory
{
    public const string FORM_ID = 'form-event-member-export';

    public function __construct(
        private readonly ContaoFramework $framework,
    ) {
    }

    /**
     * @param bool $backendStyles true: the fields get the CSS classes of the Contao backend (tl_text, tl_select, tl_submit)
     */
    public function create(Request $request, string $method, bool $backendStyles = false): Form
    {
        $form = $this->createForm(self::FORM_ID, $method);
        $form->setAction($request->getUri());

        $textClass = $backendStyles ? ['class' => 'tl_text'] : [];
        $selectClass = $backendStyles ? ['class' => 'tl_select'] : [];
        $submitClass = $backendStyles ? ['class' => 'tl_submit'] : [];

        $form->addFormField(EventMemberExportFilter::FIELD_EVENT_TYPE, [
            'label' => ['Event-Typ auswählen', ''],
            'inputType' => 'select',
            'options' => [
                EventMemberExportFilter::ALL_EVENT_TYPES => 'Alle Events',
                EventType::TOUR => 'Tour',
                EventType::COURSE => 'Kurs',
            ],
            'eval' => $selectClass,
        ]);

        $form->addFormField(EventMemberExportFilter::FIELD_START_DATE, [
            // Contao renders a native date picker for "rgxp date", which submits the date as Y-m-d
            'label' => 'Startdatum',
            'inputType' => 'text',
            'eval' => ['rgxp' => 'date', 'mandatory' => true, ...$textClass],
        ]);

        $form->addFormField(EventMemberExportFilter::FIELD_END_DATE, [
            'label' => 'Enddatum',
            'inputType' => 'text',
            'eval' => ['rgxp' => 'date', 'mandatory' => true, ...$textClass],
        ]);

        $form->addFormField(EventMemberExportFilter::FIELD_MOUNTAIN_GUIDE, [
            'label' => ['Bergführer', 'Nur Events mit Bergführer exportieren'],
            'inputType' => 'checkbox',
            'eval' => [],
        ]);

        $form->addFormField('submit', [
            'label' => 'Export starten',
            'inputType' => 'submit',
            'value' => 'Export starten',
            'default' => 'Export starten',
            'eval' => $submitClass,
        ]);

        return $form;
    }

    /**
     * The format the dates have to be entered in (Contao setting "dateFormat").
     */
    public function getDateFormat(): string
    {
        return (string) $this->framework->getAdapter(Config::class)->get('dateFormat') ?: 'd.m.Y';
    }

    protected function createForm(string $id, string $method): Form
    {
        return new Form($id, $method);
    }
}
