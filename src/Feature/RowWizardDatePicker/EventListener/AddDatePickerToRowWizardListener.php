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

namespace Markocupic\SacEventToolBundle\Feature\RowWizardDatePicker\EventListener;

use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\Date;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Adds a date/time picker to the text columns of a row wizard (Contao 5.7+) that
 * have the regular expression "date", "time" or "datim":
 *
 * 'myField' => [
 *     'inputType' => 'rowWizard',
 *     'fields' => [
 *         'date' => ['inputType' => 'text', 'eval' => ['rgxp' => 'date']],
 *     ],
 * ],
 *
 * The Contao core adds the date picker and converts the value to a timestamp in
 * DC_Table, but only for the field itself and not for the columns of a row wizard.
 * This listener therefore
 * - attaches the Stimulus controller "sacevt--backend--row-wizard-date-picker" to the input
 * - converts the entered value to a timestamp when the field is saved. The row wizard
 *   converts the timestamp back to the date format when the field is loaded.
 *
 * See docs/features/row-wizard-date-picker.md
 */
#[AsHook('loadDataContainer', priority: -100)]
class AddDatePickerToRowWizardListener
{
    public const STIMULUS_CONTROLLER = 'sacevt--backend--row-wizard-date-picker';

    private const SUPPORTED_RGXP = ['date', 'time', 'datim'];

    public function __construct(
        private readonly ContaoFramework $framework,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function __invoke(string $table): void
    {
        if (!\is_array($GLOBALS['TL_DCA'][$table]['fields'] ?? null)) {
            return;
        }

        foreach ($GLOBALS['TL_DCA'][$table]['fields'] as $fieldName => $field) {
            if ('rowWizard' !== ($field['inputType'] ?? null) || !\is_array($field['fields'] ?? null)) {
                continue;
            }

            foreach ($field['fields'] as $columnName => $column) {
                if (!$this->supports($column)) {
                    continue;
                }

                $GLOBALS['TL_DCA'][$table]['fields'][$fieldName]['fields'][$columnName] = $this->addDatePicker($column);
            }
        }
    }

    /**
     * Returns the timestamp of a date/time that has been entered in the given format.
     * Empty values and values that are not a string are returned unchanged.
     */
    public static function convertToTimestamp(mixed $value, string $format): mixed
    {
        if (!\is_string($value) || '' === $value) {
            return $value;
        }

        try {
            return (new Date($value, $format))->tstamp;
        } catch (\OutOfBoundsException) {
            throw new \RuntimeException(\sprintf('Invalid date or time "%s" (expected format: "%s").', $value, $format));
        }
    }

    private function supports(mixed $column): bool
    {
        if (!\is_array($column) || 'text' !== ($column['inputType'] ?? null)) {
            return false;
        }

        if (!\in_array($column['eval']['rgxp'] ?? null, self::SUPPORTED_RGXP, true)) {
            return false;
        }

        // The column already has a Stimulus controller (or the hook has been called twice)
        return !isset($column['eval']['data-controller']);
    }

    /**
     * @param array<string, mixed> $column
     *
     * @return array<string, mixed>
     */
    private function addDatePicker(array $column): array
    {
        $rgxp = $column['eval']['rgxp'];
        $format = (string) $this->framework->getAdapter(Date::class)->getFormatFromRgxp($rgxp);
        $attributePrefix = 'data-'.self::STIMULUS_CONTROLLER;

        // Eval keys starting with "data-" are rendered as attributes of the input
        $column['eval']['data-controller'] = self::STIMULUS_CONTROLLER;
        $column['eval'][$attributePrefix.'-type-value'] = $rgxp;
        $column['eval'][$attributePrefix.'-format-value'] = $format;
        $column['eval'][$attributePrefix.'-label-value'] = $this->translator->trans('MSC.rowWizardDatePicker.'.$rgxp, [], 'contao_default');

        $saveCallbacks = \is_array($column['save_callback'] ?? null) ? $column['save_callback'] : [];
        $saveCallbacks[] = static fn (mixed $value): mixed => self::convertToTimestamp($value, $format);

        $column['save_callback'] = $saveCallbacks;

        return $column;
    }
}
