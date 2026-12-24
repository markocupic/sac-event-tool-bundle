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

    public function create(Request $request, string $method): Form
    {
        $form = $this->createForm(self::FORM_ID, $method);
        $form->setAction($request->getUri());

        // Show the expected date format with an example
        $example = date($this->getDateFormat());

        $form->addFormField(EventMemberExportFilter::FIELD_EVENT_TYPE, [
            'label' => ['Event-Typ auswählen', ''],
            'inputType' => 'select',
            'options' => [
                EventMemberExportFilter::ALL_EVENT_TYPES => 'Alle Events',
                EventType::TOUR => 'Tour',
                EventType::COURSE => 'Kurs',
            ],
        ]);

        $form->addFormField(EventMemberExportFilter::FIELD_START_DATE, [
            'label' => \sprintf('Startdatum (z.B. %s)', $example),
            'inputType' => 'text',
            'eval' => ['rgxp' => 'date', 'mandatory' => true],
        ]);

        $form->addFormField(EventMemberExportFilter::FIELD_END_DATE, [
            'label' => \sprintf('Enddatum (z.B. %s)', $example),
            'inputType' => 'text',
            'eval' => ['rgxp' => 'date', 'mandatory' => true],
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
