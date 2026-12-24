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

namespace Markocupic\SacEventToolBundle\Controller\FrontendModule;

use Contao\CoreBundle\Controller\FrontendModule\AbstractFrontendModuleController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsFrontendModule;
use Contao\CoreBundle\Exception\ResponseException;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\ModuleModel;
use Markocupic\SacEventToolBundle\Feature\UserExport\UserExporter;
use Markocupic\SacEventToolBundle\Feature\UserExport\UserExportFormFactory;
use Markocupic\SacEventToolBundle\Feature\UserExport\UserExportRequest;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Frontend module: exports the backend users or the frontend members with their roles or
 * groups as CSV file. The form and the export are shared with the backend module
 * (see docs/features/user-export.md).
 */
#[AsFrontendModule(self::TYPE, category: 'sac_event_tool_frontend_modules')]
class CsvUserExportController extends AbstractFrontendModuleController
{
    public const string TYPE = 'csv_user_export';

    public function __construct(
        private readonly UserExporter $userExporter,
        private readonly UserExportFormFactory $userExportFormFactory,
    ) {
    }

    protected function getResponse(FragmentTemplate $template, ModuleModel $model, Request $request): Response
    {
        $form = $this->userExportFormFactory->create($request, Request::METHOD_POST);

        if ($form->validate() && UserExportFormFactory::FORM_ID === $request->request->get('FORM_SUBMIT')) {
            $exportRequest = UserExportRequest::fromArray($request->request->all());

            if (null !== $exportRequest) {
                throw new ResponseException($this->userExporter->createResponse($exportRequest));
            }
        }

        $template->set('form', $form->generate());

        return $template->getResponse();
    }
}
