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

    /**
     * @param bool $backendStyles true: the fields get the CSS classes of the Contao backend (tl_select, tl_mselect, tl_submit)
     */
    public function create(Request $request, string $method, bool $backendStyles = false): Form
    {
        $form = $this->createForm(self::FORM_ID, $method);
        $form->setAction($request->getUri());

        $selectClass = $backendStyles ? ['class' => 'tl_select'] : [];
        $multiSelectEval = $backendStyles ? ['multiple' => true, 'class' => 'tl_mselect'] : ['multiple' => true];
        $submitClass = $backendStyles ? ['class' => 'tl_submit'] : [];

        $form->addFormField(UserExportRequest::FIELD_EXPORT_TYPE, [
            'label' => ['Export auswählen', ''],
            'inputType' => 'select',
            'options' => UserExportType::getOptions(),
            'eval' => $selectClass,
        ]);

        $form->addFormField(UserExportType::UserRoles->getFilterFieldName(), [
            'label' => ['Benutzerrollen-Filter (ODER-Verknüpfung)', ''],
            'inputType' => 'select',
            'options' => $this->userExportHelper->getAvailableUserRoles(),
            'eval' => $multiSelectEval,
        ]);

        $form->addFormField(UserExportType::UserGroups->getFilterFieldName(), [
            'label' => ['Backend-Benutzergruppen-Filter (ODER-Verknüpfung)', ''],
            'inputType' => 'select',
            'options' => $this->userExportHelper->getAvailableUserGroups(),
            'eval' => $multiSelectEval,
        ]);

        $form->addFormField(UserExportType::MemberGroups->getFilterFieldName(), [
            'label' => ['Frontend-Benutzergruppen-Filter (ODER-Verknüpfung)', ''],
            'inputType' => 'select',
            'options' => $this->userExportHelper->getAvailableMemberGroups(),
            'eval' => $multiSelectEval,
        ]);

        $form->addFormField(UserExportRequest::FIELD_KEEP_ROLES_IN_ONE_LINE, [
            'label' => ['', 'Rollen einzeilig darstellen'],
            'inputType' => 'checkbox',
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

    protected function createForm(string $id, string $method): Form
    {
        return new Form($id, $method);
    }
}
