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

use Codefog\HasteBundle\Form\Form;
use Codefog\HasteBundle\UrlParser;
use Contao\Controller;
use Contao\CoreBundle\Controller\FrontendModule\AbstractFrontendModuleController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsFrontendModule;
use Contao\CoreBundle\Exception\PageNotFoundException;
use Contao\CoreBundle\Exception\ResponseException;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\CoreBundle\Routing\ContentUrlGenerator;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\Dbafs;
use Contao\Environment;
use Contao\File;
use Contao\FilesModel;
use Contao\Folder;
use Contao\FrontendUser;
use Contao\MemberModel;
use Contao\Message;
use Contao\ModuleModel;
use Contao\PageModel;
use Markocupic\SacEventToolBundle\Download\BinaryFileDownload;
use Markocupic\SacEventToolBundle\Image\RotateImage;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Filesystem\Path;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

#[AsFrontendModule(MemberDashboardAvatarUploadController::TYPE, category: 'sac_event_tool_frontend_modules')]
class MemberDashboardAvatarUploadController extends AbstractFrontendModuleController
{
    public const string TYPE = 'member_dashboard_avatar_upload';

    private FrontendUser|null $user;

    private FragmentTemplate|null $template;

    public function __construct(
        private readonly BinaryFileDownload $binaryFileDownload,
        private readonly ContentUrlGenerator $contentUrlGenerator,
        private readonly ContaoFramework $framework,
        private readonly RotateImage $rotateImage,
        private readonly TokenStorageInterface $tokenStorage,
        private readonly UriSigner $uriSigner,
        private readonly UrlParser $urlParser,
        private readonly string $projectDir,
        private readonly string $sacevtUserFrontendAvatarDir,
        #[Autowire('%contao.image.valid_extensions%')]
        private readonly array $validExtensions,
    ) {
    }

    public function __invoke(Request $request, ModuleModel $model, string $section, array|null $classes = null, PageModel|null $page = null): Response
    {
        $this->user = $this->getUserFromToken();

        if (null !== $page) {
            // Neither cache nor search page
            $page->noSearch = 1;
            $page->cache = 0;
        }

        if (null !== $this->user && \in_array($request->query->get('do'), ['download-image', 'rotate-image', 'delete-image'], true)) {
            // This will also call $this->hasValidAvatar()
            $files = $this->getUserAvatarFile();

            if (null === $files || !$this->uriSigner->check($request->getUri())) {
                return throw new PageNotFoundException('Page not found: '.$request->getUri());
            }

            if ('rotate-image' === $request->query->get('do')) {
                $this->rotateImage->rotate(Path::join($this->projectDir, $files->path), 90);
                $this->framework->getAdapter(Controller::class)->redirect($this->contentUrlGenerator->generate($page));
            }

            if ('download-image' === $request->query->get('do')) {
                return throw new ResponseException($this->download($files));
            }

            if ('delete-image' === $request->query->get('do')) {
                $this->deleteAvatar();

                $this->framework->getAdapter(Controller::class)->redirect($this->contentUrlGenerator->generate($page));
            }
        }

        return parent::__invoke($request, $model, $section, $classes);
    }

    /**
     * @throws \Exception
     */
    protected function getResponse(FragmentTemplate $template, ModuleModel $model, Request $request): Response
    {
        // Do not allow for not authorized users
        if (null === $this->user) {
            throw new UnauthorizedHttpException('Not authorized. Please log in as frontend user.');
        }

        // Check for valid avatar image and valid upload directory
        $this->tidyAvatar();

        $user = $this->framework->getAdapter(MemberModel::class)->findById($this->user->id);

        $this->template = $template;

        $template->set('user', $user->row());
        $template->set('userModel', $user);
        $template->set('has_avatar', $this->hasValidAvatar());

        // This will also call $this->hasValidAvatar()
        $filesModel = $this->getUserAvatarFile();

        if (null !== $filesModel) {
            $template->set('avatar', $filesModel->row());
            $template->set('rotate_image_url', $this->uriSigner->sign($this->urlParser->addQueryString('do=rotate-image')));
            $template->set('download_image_url', $this->uriSigner->sign($this->urlParser->addQueryString('do=download-image')));
            $template->set('delete_image_url', $this->uriSigner->sign($this->urlParser->addQueryString('do=delete-image')));
        } else {
            $this->template->form = $this->generateAvatarForm($request);
        }

        // Add messages to the template
        $this->addMessagesToTemplate($request);

        return $this->template->getResponse();
    }

    private function getUserFromToken(): FrontendUser|null
    {
        $user = $this->tokenStorage
            ->getToken()
            ?->getUser()
        ;

        if ($user instanceof FrontendUser) {
            return $user;
        }

        return null;
    }

    private function deleteAvatar(): void
    {
        if (!$this->hasValidAvatar()) {
            return;
        }

        (new Folder($this->getUserAvatarUploadDir()))->purge();

        $file = $this->getUserAvatarFile();
        $file?->delete();

        $this->user->avatar = '';
        $this->user->save();
    }

    private function getUserAvatarFile(): FilesModel|null
    {
        if (!$this->hasValidAvatar()) {
            return null;
        }

        return $this->framework->getAdapter(FilesModel::class)->findOneByUuid($this->user->avatar);
    }

    private function getUserAvatarUploadDir(): string
    {
        return \sprintf(
            '%s/%s',
            $this->sacevtUserFrontendAvatarDir,
            $this->user->id,
        );
    }

    /**
     * @throws \Exception
     */
    private function tidyAvatar(): void
    {
        if ($this->hasValidAvatar()) {
            return;
        }

        $this->user->avatar = '';
        $this->user->save();

        $uploadFolder = new Folder($this->getUserAvatarUploadDir());
        $uploadFolder->purge();
        $uploadFolder->delete();
    }

    private function hasValidAvatar(): bool
    {
        // Validate avatar
        if (null === $this->user) {
            return false;
        }

        if (empty($this->user->avatar)) {
            return false;
        }

        $files = $this->framework->getAdapter(FilesModel::class)->findByUuid($this->user->avatar);

        if (null === $files) {
            return false;
        }

        if (!is_file($files->getAbsolutePath())) {
            return false;
        }

        if (!\in_array($files->extension, $this->validExtensions, true)) {
            return false;
        }

        if (!(new File($files->path))->isGdImage) {
            return false;
        }

        return true;
    }

    /**
     * @throws \Exception
     */
    private function generateAvatarForm(Request $request): string
    {
        // Set adapters
        $controllerAdapter = $this->framework->getAdapter(Controller::class);
        $environmentAdapter = $this->framework->getAdapter(Environment::class);
        $memberModelAdapter = $this->framework->getAdapter(MemberModel::class);
        $dbafsAdapter = $this->framework->getAdapter(Dbafs::class);

        $form = new Form(
            'form-avatar-upload',
            'POST',
        );

        $form->setAction($environmentAdapter->get('uri'));

        // Now let's add form fields:
        $form->addFormField('avatar', [
            'label' => 'Profilbild hochladen',
            'inputType' => 'upload',
            'eval' => ['class' => 'd-none custom-input-file', 'mandatory' => false],
        ]);

        // Add the submit-button
        $form->addFormField('submitButton', [
            'label' => 'Speichern',
            'inputType' => 'submit',
            'eval' => ['class' => 'd-none'],
        ]);

        // Create the folder if it not exists
        $uploadFolder = new Folder($this->getUserAvatarUploadDir());
        $dbafsAdapter->addResource($uploadFolder->path);

        $widget = $form->getWidget('avatar');
        $widget->addAttribute('accept', '.jpg,.jpeg,.png');
        $widget->extensions = 'jpg,jpeg,png';

        if ($form->validate()) {
            // Delete avatar
            if ($request->request->get('deleteAvatar')) {
                $this->deleteAvatar();
            }

            $widget = $form->getWidget('avatar');
            $arrFile = $widget->value;

            if (empty($arrFile['tmp_name'])) {
                // Reload page
                $controllerAdapter->reload();
            }

            $this->deleteAvatar();

            // Generate the target path
            $strAvatarRelativePath = Path::canonicalize(\sprintf(
                '%s/avatar-%s.%s',
                $uploadFolder->path,
                $this->user->id,
                strtolower(Path::getExtension($arrFile['name'])),
            ));

            $strAvatarAbsolutePath = Path::makeAbsolute($strAvatarRelativePath, $this->projectDir);

            $fs = new Filesystem();

            // Move picture from the system temp dir to the destination path.
            $fs->rename($arrFile['tmp_name'], $strAvatarAbsolutePath);

            // Assign the new avatar to the user
            $fileModel = $dbafsAdapter->addResource($strAvatarRelativePath);

            if ($fileModel) {
                $oMember = $memberModelAdapter->findById($this->user->id);
                $oMember->avatar = $fileModel->uuid;
                $oMember->save();
            }

            // Reload the page
            $controllerAdapter->reload();
        }

        return $form->generate();
    }

    private function download(FilesModel $files): Response
    {
        return $this->binaryFileDownload->sendFileToBrowser($files->getAbsolutePath());
    }

    /**
     * Add messages from session to template.
     */
    private function addMessagesToTemplate(Request $request): void
    {
        $messageAdapter = $this->framework->getAdapter(Message::class);

        $this->template->set('hasInfoMessage', false);
        $this->template->set('hasErrorMessage', false);

        $session = $request->getSession();

        if ($messageAdapter->hasInfo()) {
            $bag = $session->getFlashBag()->get('contao.FE.info');

            $this->template->set('hasInfoMessage', true);
            $this->template->set('infoMessage', $bag[0]);
            $this->template->set('infoMessages', $bag);
        }

        if ($messageAdapter->hasError()) {
            $bag = $session->getFlashBag()->get('contao.FE.error');

            $this->template->set('hasErrorMessage', true);
            $this->template->set('errorMessage', $bag[0]);
            $this->template->set('errorMessages', $bag);
        }

        $messageAdapter->reset();
    }
}
