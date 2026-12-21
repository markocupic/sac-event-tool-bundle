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

namespace Markocupic\SacEventToolBundle\Util;

class DcaOperationsUtil
{
    /**
     * Sorts DCA operations by the given order.
     * Operations that are not listed in $order are appended at the end.
     *
     * @param array<int|string, mixed> $operations
     * @param list<string>             $order
     *
     * @return array<int|string, mixed>
     */
    public static function sortOperations(array $operations, array $order): array
    {
        // Name => [key, value]; for name-only operations ('edit', '!edit') the name is the value
        $byName = [];

        foreach ($operations as $key => $value) {
            $name = \is_string($value) ? ltrim($value, '!') : (string) $key;
            $byName[$name] = [$key, $value];
        }

        $sorted = [];

        // First the requested order, then all remaining operations
        foreach ([...$order, ...array_keys($byName)] as $name) {
            $name = (string) $name;

            if (!isset($byName[$name])) {
                continue;
            }

            [$key, $value] = $byName[$name];
            unset($byName[$name]);

            if (\is_int($key)) {
                $sorted[] = $value;
            } else {
                $sorted[$key] = $value;
            }
        }

        return $sorted;
    }
}
