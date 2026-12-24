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
use Markocupic\SacEventToolBundle\Feature\EventMemberExport\EventMemberExporter;
use Markocupic\SacEventToolBundle\Feature\EventMemberExport\EventMemberExportFilter;
use Markocupic\SacEventToolBundle\Feature\EventMemberExport\EventMemberExportFormFactory;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Frontend module: exports the registrations of the events of a period as CSV file.
 * The form and the export are shared with the backend module
 * (see docs/features/event-member-export.md).
 */
#[AsFrontendModule(CsvEventMemberExportController::TYPE, category: 'sac_event_tool_frontend_modules', template: 'mod_csv_event_member_export')]
class CsvEventMemberExportController extends AbstractFrontendModuleController
{
    public const string TYPE = 'csv_event_member_export';

    public function __construct(
        private readonly EventMemberExporter $eventMemberExporter,
        private readonly EventMemberExportFormFactory $eventMemberExportFormFactory,
    ) {
    }

    protected function getResponse(FragmentTemplate $template, ModuleModel $model, Request $request): Response
    {
        $form = $this->eventMemberExportFormFactory->create($request, Request::METHOD_POST);
        $dateFormat = $this->eventMemberExportFormFactory->getDateFormat();

        if ($form->isSubmitted() && $form->validate()) {
            $filter = EventMemberExportFilter::fromArray($request->request->all(), $dateFormat);

            if (null !== $filter) {
                throw new ResponseException($this->eventMemberExporter->createResponse($filter));
            }
        }

        $template->set('form', $form->generate());
        $template->set('dateFormat', $dateFormat);

        return $template->getResponse();
    }
}
