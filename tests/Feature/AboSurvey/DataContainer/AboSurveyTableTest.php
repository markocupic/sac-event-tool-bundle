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

namespace Markocupic\SacEventToolBundle\Tests\Feature\AboSurvey\DataContainer;

use Contao\CoreBundle\Exception\AccessDeniedException;
use Contao\CoreBundle\Exception\ResponseException;
use Contao\CoreBundle\Security\ContaoCorePermissions;
use Contao\DataContainer;
use Contao\TestCase\ContaoTestCase;
use Doctrine\DBAL\Connection;
use Markocupic\SacEventToolBundle\Feature\AboSurvey\AboSurveyCsvExport;
use Markocupic\SacEventToolBundle\Feature\AboSurvey\AboSurveyRepository;
use Markocupic\SacEventToolBundle\Feature\AboSurvey\DataContainer\AboSurveyTable;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;

class AboSurveyTableTest extends ContaoTestCase
{
    public function testReturnsTheEventOrganizerTitlesAsOptions(): void
    {
        $options = $this->createTable(titles: ['Skitouren', 'Hochtouren'])->getEventOrganizerOptions();

        $this->assertSame(['Skitouren' => 'Skitouren', 'Hochtouren' => 'Hochtouren'], $options);
    }

    public function testKeepsAStoredTitleThatNoLongerExists(): void
    {
        $dc = $this->mockClassWithProperties(DataContainer::class, ['activeRecord' => (object) ['eventOrganizer' => 'Alte Gruppe']]);

        $options = $this->createTable(titles: ['Skitouren'])->getEventOrganizerOptions($dc);

        $this->assertSame(['Skitouren' => 'Skitouren', 'Alte Gruppe' => 'Alte Gruppe'], $options);
    }

    public function testDoesNotAddAStoredTitleTwice(): void
    {
        $dc = $this->mockClassWithProperties(DataContainer::class, ['activeRecord' => (object) ['eventOrganizer' => 'Skitouren']]);

        $options = $this->createTable(titles: ['Skitouren'])->getEventOrganizerOptions($dc);

        $this->assertSame(['Skitouren' => 'Skitouren'], $options);
    }

    public function testDoesNothingWithoutTheExportAction(): void
    {
        $security = $this->createMock(Security::class);
        $security->expects($this->never())->method('isGranted');

        $this->createTable(request: new Request(['action' => 'edit']), security: $security)->exportCsv();
        $this->createTable(request: null, security: $security)->exportCsv();

        $this->addToAssertionCount(1);
    }

    public function testDeniesTheExportWithoutAccessToTheModule(): void
    {
        $security = $this->createMock(Security::class);
        $security
            ->expects($this->once())
            ->method('isGranted')
            ->with(ContaoCorePermissions::USER_CAN_ACCESS_MODULE, AboSurveyTable::BACKEND_MODULE_TYPE)
            ->willReturn(false)
        ;

        $this->expectException(AccessDeniedException::class);

        $this->createTable(request: new Request(['action' => AboSurveyTable::ACTION_EXPORT_CSV]), security: $security)->exportCsv();
    }

    public function testSendsTheCsvFile(): void
    {
        $security = $this->createMock(Security::class);
        $security->method('isGranted')->willReturn(true);

        try {
            $this->createTable(request: new Request(['action' => AboSurveyTable::ACTION_EXPORT_CSV]), security: $security)->exportCsv();
            $this->fail('A ResponseException should have been thrown.');
        } catch (ResponseException $e) {
            $this->assertStringContainsString(\sprintf('abo_umfrage_%s.csv', date('Y-m-d')), (string) $e->getResponse()->headers->get('Content-Disposition'));
        }
    }

    /**
     * @param array<string> $titles
     */
    private function createTable(array $titles = [], Request|null $request = null, Security|null $security = null): AboSurveyTable
    {
        $connection = $this->createMock(Connection::class);
        $connection->method('fetchFirstColumn')->willReturn($titles);
        $connection->method('fetchAllAssociative')->willReturn([]);

        $translator = $this->createMock(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);

        $requestStack = new RequestStack();

        if (null !== $request) {
            $requestStack->push($request);
        }

        return new AboSurveyTable(
            new AboSurveyCsvExport($connection, $translator),
            new AboSurveyRepository($connection),
            $requestStack,
            $security ?? $this->createMock(Security::class),
        );
    }
}
