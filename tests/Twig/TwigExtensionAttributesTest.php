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

namespace Markocupic\SacEventToolBundle\Tests\Twig;

use Markocupic\SacEventToolBundle\Twig\Extension\TwigAvatarManager;
use Markocupic\SacEventToolBundle\Twig\Extension\TwigCsrfTokenManager;
use Markocupic\SacEventToolBundle\Twig\Extension\TwigEventDataManager;
use Markocupic\SacEventToolBundle\Twig\Extension\TwigLoggedInFrontendUserManager;
use Markocupic\SacEventToolBundle\Twig\Extension\TwigQrCodeManager;
use Markocupic\SacEventToolBundle\Twig\Extension\TwigSchemaOrgDataManager;
use Markocupic\SacEventToolBundle\Twig\Extension\TwigScssManager;
use Markocupic\SacEventToolBundle\Twig\Extension\TwigStringUtilManager;
use PHPUnit\Framework\TestCase;
use Twig\Attribute\AsTwigFilter;
use Twig\Attribute\AsTwigFunction;

/**
 * The Twig functions and filters are registered with attributes.
 * The names are used in the templates and must not change by accident.
 */
class TwigExtensionAttributesTest extends TestCase
{
    public function testRegistersTheTwigFunctions(): void
    {
        $expected = [
            'add_event_schema_org_data',
            'current_user_backend_account',
            'getAvatarResourcePath',
            'getEventQrCode',
            'get_csrf_token',
            'get_event_by_pk',
            'get_event_data',
            'get_event_schema_org_data',
            'get_logged_in_frontend_user',
            'has_backend_account',
            'has_logged_in_frontend_user',
            'substr',
        ];

        $this->assertSame($expected, $this->getNames(AsTwigFunction::class));
    }

    public function testRegistersTheTwigFilters(): void
    {
        $expected = [
            'convert_basic_entities',
            'decode_entities',
            'revert_input_encoding',
            'scss',
        ];

        $this->assertSame($expected, $this->getNames(AsTwigFilter::class));
    }

    public function testTheScssFilterIsSafeForHtml(): void
    {
        $attributes = (new \ReflectionMethod(TwigScssManager::class, 'scssParser'))->getAttributes(AsTwigFilter::class);

        $this->assertCount(1, $attributes);
        $this->assertSame(['html'], $attributes[0]->newInstance()->isSafe);
    }

    /**
     * @param class-string $attributeClass
     *
     * @return list<string>
     */
    private function getNames(string $attributeClass): array
    {
        $classes = [
            TwigAvatarManager::class,
            TwigCsrfTokenManager::class,
            TwigEventDataManager::class,
            TwigLoggedInFrontendUserManager::class,
            TwigQrCodeManager::class,
            TwigSchemaOrgDataManager::class,
            TwigScssManager::class,
            TwigStringUtilManager::class,
        ];

        $names = [];

        foreach ($classes as $class) {
            foreach ((new \ReflectionClass($class))->getMethods() as $method) {
                foreach ($method->getAttributes($attributeClass) as $attribute) {
                    $names[] = $attribute->newInstance()->name;
                }
            }
        }

        sort($names);

        return $names;
    }
}
