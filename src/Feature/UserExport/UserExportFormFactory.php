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

use Codefog\HasteBundle\Form\Form;
use Markocupic\SacEventToolBundle\Export\UserExportHelper;
use Symfony\Component\HttpFoundation\Request;

/**
 * Builds the export form of the frontend module and the backend module.
 */
class UserExportFormFactory
{
    public const string FORM_ID = 'form-user-export';

    public function __construct(
        private readonly UserExportHelper $userExportHelper,
    ) {
    }

    public function create(Request $request, string $method): Form
    {
        $form = $this->createForm(self::FORM_ID, $method);
        $form->setAction($request->getUri());

        $form->addFormField(UserExportRequest::FIELD_EXPORT_TYPE, [
            'label' => ['Export auswählen', ''],
            'inputType' => 'select',
            'options' => UserExportType::getOptions(),
        ]);

        $form->addFormField(UserExportType::UserRoles->getFilterFieldName(), [
            'label' => ['Benutzerrollen-Filter (ODER-Verknüpfung)', ''],
            'inputType' => 'select',
            'options' => $this->userExportHelper->getAvailableUserRoles(),
            'eval' => ['multiple' => true],
        ]);

        $form->addFormField(UserExportType::UserGroups->getFilterFieldName(), [
            'label' => ['Backend-Benutzergruppen-Filter (ODER-Verknüpfung)', ''],
            'inputType' => 'select',
            'options' => $this->userExportHelper->getAvailableUserGroups(),
            'eval' => ['multiple' => true],
        ]);

        $form->addFormField(UserExportType::MemberGroups->getFilterFieldName(), [
            'label' => ['Frontend-Benutzergruppen-Filter (ODER-Verknüpfung)', ''],
            'inputType' => 'select',
            'options' => $this->userExportHelper->getAvailableMemberGroups(),
            'eval' => ['multiple' => true],
        ]);

        $form->addFormField(UserExportRequest::FIELD_KEEP_ROLES_IN_ONE_LINE, [
            // Contao labels a single checkbox with the first element
            'label' => ['Rollen und Gruppen einzeilig darstellen', 'Alle Rollen bzw. Gruppen einer Person stehen in einer Zeile statt in je einer eigenen.'],
            'inputType' => 'checkbox',
        ]);

        $form->addFormField('submit', [
            'label' => 'Export starten',
            'inputType' => 'submit',
            'value' => 'Export starten',
            'default' => 'Export starten',
        ]);

        return $form;
    }

    protected function createForm(string $id, string $method): Form
    {
        return new Form($id, $method);
    }
}
