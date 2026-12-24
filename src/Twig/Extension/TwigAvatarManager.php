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

namespace Markocupic\SacEventToolBundle\Twig\Extension;

use Contao\MemberModel;
use Contao\UserModel;
use Markocupic\SacEventToolBundle\Avatar\Avatar;
use Twig\Attribute\AsTwigFunction;

class TwigAvatarManager
{
    public function __construct(private readonly Avatar $avatar)
    {
    }

    /**
     * Get the resource path to the avatar inside your Twig template.
     *
     * Inside your Twig template: #user# -> \Contao\UserModel or \Contao\MemberModel
     * {{ getAvatarResourcePath(#user#) }}.
     *
     * @see: https://docs.contao.org/dev/framework/asset-management.
     */
    #[AsTwigFunction('getAvatarResourcePath')]
    public function getAvatarResourcePath(MemberModel|UserModel|null $userModel): string
    {
        return $this->avatar->getAvatarResourcePath($userModel);
    }
}
