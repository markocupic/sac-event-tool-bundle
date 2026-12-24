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

use Contao\CoreBundle\Framework\Adapter;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\StringUtil;
use Twig\Attribute\AsTwigFilter;
use Twig\Attribute\AsTwigFunction;

class TwigStringUtilManager
{
    public function __construct(private readonly ContaoFramework $framework)
    {
    }

    #[AsTwigFilter('convert_basic_entities')]
    public function convertBasicEntities(string $str): string
    {
        return $this->getStringUtil()->convertBasicEntities($str);
    }

    #[AsTwigFilter('decode_entities')]
    public function decodeEntities(string $str): string
    {
        return $this->getStringUtil()->decodeEntities($str);
    }

    #[AsTwigFilter('revert_input_encoding')]
    public function revertInputEncoding(string $str): string
    {
        return $this->getStringUtil()->revertInputEncoding($str);
    }

    #[AsTwigFunction('substr')]
    public function substr($strString, $intNumberOfChars, string $strEllipsis = ' …'): string
    {
        return $this->getStringUtil()->substr($strString, $intNumberOfChars, $strEllipsis);
    }

    private function getStringUtil(): Adapter
    {
        return $this->framework->getAdapter(StringUtil::class);
    }
}
