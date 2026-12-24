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

use Contao\CalendarEventsModel;
use Contao\CoreBundle\Framework\Adapter;
use Contao\CoreBundle\Framework\ContaoFramework;
use Markocupic\SacEventToolBundle\Util\CalendarEventsUtil;
use Twig\Attribute\AsTwigFunction;

class TwigEventDataManager
{
    private Adapter $calendarEventsModel;

    public function __construct(
        private readonly CalendarEventsUtil $calendarEventsUtil,
        private readonly ContaoFramework $framework,
    ) {
        $this->calendarEventsModel = $this->framework->getAdapter(CalendarEventsModel::class);
    }

    #[AsTwigFunction('get_event_data')]
    public function getEventData(CalendarEventsModel $model, string $prop): mixed
    {
        $this->framework->initialize();

        return $this->calendarEventsUtil->getEventData($model, $prop);
    }

    #[AsTwigFunction('get_event_by_pk')]
    public function getEventByPk($id): CalendarEventsModel|null
    {
        $this->framework->initialize();

        return $this->calendarEventsModel->findById($id);
    }
}
