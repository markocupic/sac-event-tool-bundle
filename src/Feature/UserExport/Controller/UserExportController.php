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

namespace Markocupic\SacEventToolBundle\Feature\UserExport\Controller;

use Contao\CoreBundle\Controller\AbstractBackendController;
use Contao\CoreBundle\Exception\AccessDeniedException;
use Contao\CoreBundle\Security\ContaoCorePermissions;
use Markocupic\SacEventToolBundle\Feature\UserExport\UserExporter;
use Markocupic\SacEventToolBundle\Feature\UserExport\UserExportFormFactory;
use Markocupic\SacEventToolBundle\Feature\UserExport\UserExportRequest;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Backend module: exports the backend users or the frontend members with their roles or
 * groups as CSV file. The backend counterpart of the frontend module "csv_user_export".
 */
#[Route('/%contao.backend.route_prefix%/sac_user_export', name: self::class, defaults: ['_scope' => 'backend'])]
class UserExportController extends AbstractBackendController
{
    public const string BACKEND_MODULE_TYPE = 'sac_user_export';

    public const string BACKEND_MODULE_CATEGORY = 'sac_be_modules';

    public function __construct(
        private readonly Security $security,
        private readonly TranslatorInterface $translator,
        private readonly UserExporter $userExporter,
        private readonly UserExportFormFactory $userExportFormFactory,
    ) {
    }

    public function __invoke(Request $request): Response
    {
        $this->checkPermission();

        $this->initializeContaoFramework();

        // POST: the form widgets of Contao only read their values from the POST data
        $form = $this->userExportFormFactory->create($request, Request::METHOD_POST, true);

        if ($form->isSubmitted() && $form->validate()) {
            $exportRequest = UserExportRequest::fromArray($request->request->all());

            if (null !== $exportRequest) {
                return $this->userExporter->createResponse($exportRequest);
            }
        }

        $headline = $this->translator->trans('MOD.'.self::BACKEND_MODULE_TYPE.'.0', [], 'contao_modules');

        // The form starts a file download: Turbo is disabled in the template (data-turbo="false")
        return $this->render('@MarkocupicSacEventTool/Backend/UserExport/user_export.html.twig', [
            'title' => $headline,
            'headline' => $headline,
            'form' => $form->generate(),
        ]);
    }

    private function checkPermission(): void
    {
        if ($this->security->isGranted('ROLE_ADMIN')) {
            return;
        }

        if ($this->security->isGranted(ContaoCorePermissions::USER_CAN_ACCESS_MODULE, self::BACKEND_MODULE_TYPE)) {
            return;
        }

        throw new AccessDeniedException('Access denied');
    }
}
