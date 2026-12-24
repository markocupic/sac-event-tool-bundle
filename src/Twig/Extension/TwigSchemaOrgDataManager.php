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
use Contao\Events;
use Contao\FrontendTemplate;
use Markocupic\SacEventToolBundle\Util\CalendarEventsUtil;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Attribute\AsTwigFunction;

class TwigSchemaOrgDataManager
{
    private Adapter $events;

    public function __construct(
        private readonly CalendarEventsUtil $calendarEventsUtil,
        private readonly ContaoFramework $framework,
        private readonly RequestStack $requestStack,
        private readonly string $sacevtSectionName,
    ) {
        $this->events = $this->framework->getAdapter(Events::class);
    }

    #[AsTwigFunction('add_event_schema_org_data')]
    public function addEventSchemaOrgData(CalendarEventsModel $model, FrontendTemplate $template): void
    {
        $this->framework->initialize();

        $template->addSchemaOrg($this->getEventSchemaOrgData($model, $template));
    }

    #[AsTwigFunction('get_event_schema_org_data')]
    public function getEventSchemaOrgData(CalendarEventsModel $model, FrontendTemplate $template): array
    {
        $this->framework->initialize();

        $request = $this->requestStack->getCurrentRequest();

        $jsonLd = $this->events->getSchemaOrgData($model);
        $jsonLd['location'] = $model->location;
        $jsonLd['tourguide'] = implode(', ', $this->calendarEventsUtil->getInstructorNamesAsArray($model));

        $mainSection = $this->sacevtSectionName;

        $organizers = array_map(
            static fn ($el) => $mainSection.': '.$el,
            $this->calendarEventsUtil->getEventOrganizersAsArray($model, 'title'),
        );

        $jsonLd['organizer'] = [
            '@type' => 'Organization',
            'name' => implode(', ', $organizers),
            'url' => $request->getSchemeAndHttpHost(),
        ];

        if ($template->addImage && $template->figure) {
            $jsonLd['image'] = $template->figure->getSchemaOrgData();
        }

        return $jsonLd;
    }
}
