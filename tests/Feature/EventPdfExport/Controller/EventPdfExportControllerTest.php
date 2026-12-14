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

namespace Markocupic\SacEventToolBundle\Tests\Feature\EventPdfExport\Controller;

use Contao\CalendarEventsModel;
use Contao\CoreBundle\Exception\AccessDeniedException;
use Contao\CoreBundle\Exception\PageNotFoundException;
use Contao\FrontendUser;
use Contao\TestCase\ContaoTestCase;
use Markocupic\SacEventToolBundle\Feature\EventPdfExport\Controller\EventPdfExportController;
use Markocupic\SacEventToolBundle\Feature\EventPdfExport\EventPdfDataProvider;
use Markocupic\SacEventToolBundle\Feature\EventPdfExport\EventPdfGenerator;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class EventPdfExportControllerTest extends ContaoTestCase
{
    private string|null $pdfFile = null;

    protected function tearDown(): void
    {
        if (null !== $this->pdfFile && is_file($this->pdfFile)) {
            unlink($this->pdfFile);
        }

        parent::tearDown();
    }

    public function testDeniesAccessToGuestsBeforeAnythingElse(): void
    {
        $framework = $this->mockContaoFramework();
        $framework->expects($this->never())->method('initialize');

        $generator = $this->createMock(EventPdfGenerator::class);
        $generator->expects($this->never())->method('generate');

        $controller = $this->createController(user: null, framework: $framework, generator: $generator);

        $this->expectException(AccessDeniedException::class);

        $controller(42);
    }

    public function testThrowsPageNotFoundIfTheEventDoesNotExist(): void
    {
        $generator = $this->createMock(EventPdfGenerator::class);
        $generator->expects($this->never())->method('generate');

        $controller = $this->createController(event: null, generator: $generator);

        $this->expectException(PageNotFoundException::class);

        $controller(42);
    }

    public function testThrowsPageNotFoundIfTheEventIsNotSupported(): void
    {
        $generator = $this->createMock(EventPdfGenerator::class);
        $generator->expects($this->never())->method('generate');

        $controller = $this->createController(supported: false, generator: $generator);

        $this->expectException(PageNotFoundException::class);

        $controller(42);
    }

    public function testSendsTheMemberVersionOfThePdfToLoggedInMembers(): void
    {
        $this->pdfFile = tempnam(sys_get_temp_dir(), 'pdf');
        file_put_contents($this->pdfFile, '%PDF-1.7');

        $generator = $this->createMock(EventPdfGenerator::class);
        $generator
            ->expects($this->once())
            ->method('generate')
            ->with($this->isInstanceOf(CalendarEventsModel::class), true)
            ->willReturn($this->pdfFile)
        ;

        $generator->method('getFilename')->willReturn('Kurs_W.27.BF.7_Skitechnik.pdf');
        $generator->method('isCacheEnabled')->willReturn(true);

        $response = $this->createController(generator: $generator)(42);

        $this->assertInstanceOf(BinaryFileResponse::class, $response);
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertSame('noindex, nofollow', $response->headers->get('X-Robots-Tag'));
        $this->assertStringContainsString('inline', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('Kurs_W.27.BF.7_Skitechnik.pdf', (string) $response->headers->get('Content-Disposition'));
        $this->assertTrue($response->headers->hasCacheControlDirective('private'));
    }

    public function testShowsAnErrorMessageIfTypstFails(): void
    {
        $generator = $this->createMock(EventPdfGenerator::class);
        $generator->method('generate')->willThrowException(new \RuntimeException('Typst is busy'));

        $response = $this->createController(generator: $generator)(42);

        $this->assertSame(Response::HTTP_INTERNAL_SERVER_ERROR, $response->getStatusCode());
        $this->assertStringContainsString('Das PDF konnte nicht erstellt werden', (string) $response->getContent());
    }

    private function createController(FrontendUser|null|false $user = false, CalendarEventsModel|null|false $event = false, bool $supported = true, mixed $framework = null, EventPdfGenerator|null $generator = null): EventPdfExportController
    {
        // false = logged-in member, null = guest
        if (false === $user) {
            $user = $this->createMock(FrontendUser::class);
        }

        if (false === $event) {
            $event = $this->mockClassWithProperties(CalendarEventsModel::class, ['id' => 42, 'published' => '1', 'eventType' => 'course']);
        }

        if (null === $framework) {
            $eventAdapter = $this->mockAdapter(['findById']);
            $eventAdapter->method('findById')->with(42)->willReturn($event);

            $framework = $this->mockContaoFramework([CalendarEventsModel::class => $eventAdapter]);
        }

        $dataProvider = $this->createMock(EventPdfDataProvider::class);
        $dataProvider->method('supports')->willReturn($supported);

        $security = $this->createMock(Security::class);
        $security->method('getUser')->willReturn($user);

        return new EventPdfExportController(
            $framework,
            $dataProvider,
            $generator ?? $this->createMock(EventPdfGenerator::class),
            $security,
        );
    }
}
