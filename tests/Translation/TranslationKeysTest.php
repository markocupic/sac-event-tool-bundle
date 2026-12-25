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

namespace Markocupic\SacEventToolBundle\Tests\Translation;

use Contao\CoreBundle\Routing\ScopeMatcher;
use Contao\System;
use Contao\TestCase\ContaoTestCase;
use Symfony\Component\Finder\Finder;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Every translation key that is written out in the PHP classes and in the Twig templates
 * has to exist in the language files of the bundle. A typo in a key would otherwise
 * only be noticed in the browser, where the key itself is displayed.
 *
 * Keys that are composed at runtime ('MSC.'.$eventType) cannot be checked.
 */
class TranslationKeysTest extends ContaoTestCase
{
    /**
     * Keys of the Contao core and of other bundles.
     */
    private const array FOREIGN_KEYS = [
        'DCA.pasteafter.1',
        'MSC.backBT',
        'MSC.backBTTitle',
        'MSC.save',
    ];

    private array|null $backupLang = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->backupLang = $GLOBALS['TL_LANG'] ?? null;
    }

    protected function tearDown(): void
    {
        if (null === $this->backupLang) {
            unset($GLOBALS['TL_LANG']);
        } else {
            $GLOBALS['TL_LANG'] = $this->backupLang;
        }

        $this->resetStaticProperties([System::class]);

        parent::tearDown();
    }

    public function testFindsTranslationKeysInTheSources(): void
    {
        $keys = $this->findTranslationKeys();

        // Guard against a broken pattern: the test must not pass because nothing was found.
        $this->assertGreaterThan(100, \count($keys));
        $this->assertArrayHasKey('ERR.evt_ners_registrationNotFound', $keys);
        $this->assertArrayHasKey('MSC.bhs_dashb_sacEvents', $keys);
    }

    public function testAllTranslationKeysExistInTheLanguageFiles(): void
    {
        $translations = $this->loadLanguageFiles();
        $missing = [];

        foreach ($this->findTranslationKeys() as $key => $file) {
            if (\in_array($key, self::FOREIGN_KEYS, true)) {
                continue;
            }

            if (!$this->hasTranslation($translations, $key)) {
                $missing[] = $key.' (used in '.$file.')';
            }
        }

        $this->assertSame([], $missing, "Translation keys without an entry in contao/languages/en:\n".implode("\n", $missing));
    }

    public function testListOfForeignKeysIsUpToDate(): void
    {
        $keys = $this->findTranslationKeys();
        $translations = $this->loadLanguageFiles();
        $obsolete = [];

        foreach (self::FOREIGN_KEYS as $key) {
            if (!isset($keys[$key]) || $this->hasTranslation($translations, $key)) {
                $obsolete[] = $key;
            }
        }

        $this->assertSame([], $obsolete, 'These keys are no longer used or are defined by the bundle itself. Remove them from FOREIGN_KEYS.');
    }

    /**
     * @return array<string, string> translation key => first file that uses it
     */
    private function findTranslationKeys(): array
    {
        $projectDir = \dirname(__DIR__, 2);
        $key = "'([A-Za-z_]+(?:\\.[A-Za-z0-9_]+)+)'";

        $patterns = [
            // $translator->trans('MSC.key', [], 'contao_default')
            'php' => '/->trans\(\s*'.$key.'\s*[,)]/',
            // {{ 'MSC.key'|trans }}
            'twig' => '/'.$key.'\s*\|\s*trans\b/',
        ];

        $finder = (new Finder())
            ->files()
            ->in([$projectDir.'/src', $projectDir.'/templates', $projectDir.'/contao/templates'])
            ->name(['*.php', '*.twig'])
            ->sortByName()
        ;

        $keys = [];

        foreach ($finder as $file) {
            $pattern = $patterns[$file->getExtension()];

            if (!preg_match_all($pattern, $file->getContents(), $matches)) {
                continue;
            }

            foreach ($matches[1] as $match) {
                $keys[$match] ??= str_replace('\\', '/', substr($file->getPathname(), \strlen($projectDir) + 1));
            }
        }

        ksort($keys);

        return $keys;
    }

    /**
     * Includes all language files of the bundle and returns $GLOBALS['TL_LANG'].
     */
    private function loadLanguageFiles(): array
    {
        // default.php asks the request stack for the current request
        $container = $this->getContainerWithContaoConfiguration();
        $container->set('request_stack', new RequestStack());
        $container->set('contao.routing.scope_matcher', $this->createMock(ScopeMatcher::class));
        System::setContainer($container);

        $GLOBALS['TL_LANG'] = [];

        $finder = (new Finder())
            ->files()
            ->in(\dirname(__DIR__, 2).'/contao/languages/en')
            ->name('*.php')
            ->sortByName()
        ;

        foreach ($finder as $file) {
            (static function (string $path): void {
                include $path;
            })($file->getPathname());
        }

        return $GLOBALS['TL_LANG'];
    }

    private function hasTranslation(array $translations, string $key): bool
    {
        $current = $translations;

        foreach (explode('.', $key) as $segment) {
            if (!\is_array($current) || !\array_key_exists($segment, $current)) {
                return false;
            }

            $current = $current[$segment];
        }

        return true;
    }
}
