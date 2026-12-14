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

use Doctrine\DBAL\Connection;
use Markocupic\SacEventToolBundle\Feature\AboSurvey\DataContainer\AboSurveyContent;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

final class AboSurveyContentTest extends TestCase
{
    public function testRendersTheExplanation(): void
    {
        $translator = $this->createMock(TranslatorInterface::class);
        $translator
            ->expects($this->once())
            ->method('trans')
            ->with('tl_content.aboSurveyExplanation', [], 'contao_tl_content')
            ->willReturn('Nur Hauptleitende können teilnehmen.')
        ;

        $html = (new AboSurveyContent($this->createMock(Connection::class), $translator))->renderExplanation();

        $this->assertStringContainsString('class="tl_info"', $html);
        $this->assertStringContainsString('Nur Hauptleitende können teilnehmen.', $html);
    }

    public function testReturnsTheUserRoles(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection
            ->expects($this->once())
            ->method('fetchAllKeyValue')
            ->with($this->stringContains('tl_user_role'))
            ->willReturn([3 => 'Tourenleiter', 7 => 'Bergführer'])
        ;

        $this->assertSame([3 => 'Tourenleiter', 7 => 'Bergführer'], $this->createContent($connection)->getUserRoles());
    }

    public function testReturnsTheUsersWithTheirMemberNumber(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection
            ->expects($this->once())
            ->method('fetchAllAssociative')
            ->willReturn([
                ['id' => 1, 'lastname' => 'Muster', 'firstname' => 'Hans', 'sacMemberId' => 123456],
                ['id' => 2, 'lastname' => 'Beispiel', 'firstname' => 'Eva', 'sacMemberId' => 0],
                ['id' => 3, 'lastname' => 'Admin', 'firstname' => '', 'sacMemberId' => null],
            ])
        ;

        $this->assertSame(
            [1 => 'Muster Hans (123456)', 2 => 'Beispiel Eva', 3 => 'Admin'],
            $this->createContent($connection)->getUsers(),
        );
    }

    private function createContent(Connection $connection): AboSurveyContent
    {
        return new AboSurveyContent($connection, $this->createMock(TranslatorInterface::class));
    }
}
