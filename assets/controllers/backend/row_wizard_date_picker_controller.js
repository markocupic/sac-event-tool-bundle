/*
 * This file is part of SAC Event Tool Bundle.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license GPL-3.0-or-later
 * For the full copyright and license information,
 * please view the LICENSE file that was distributed with this source code.
 * @link https://github.com/markocupic/sac-event-tool-bundle
 */

import {Controller} from '@hotwired/stimulus';

const GENERATED_ATTRIBUTE = 'data-sacevt-row-wizard-date-picker-generated';

const NATIVE_INPUT_TYPES = {
    date: 'date',
    time: 'time',
    datim: 'datetime-local',
};

const CALENDAR_ICON = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>';
const CLOCK_ICON = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>';

// Tokens of the PHP date format that Contao supports (see Contao\Date::getRegexp())
const FORMAT_TOKENS = {
    d: {pattern: '(\\d{2})', part: 'day', pad: 2},
    j: {pattern: '(\\d{1,2})', part: 'day', pad: 1},
    m: {pattern: '(\\d{2})', part: 'month', pad: 2},
    n: {pattern: '(\\d{1,2})', part: 'month', pad: 1},
    Y: {pattern: '(\\d{4})', part: 'year', pad: 4},
    y: {pattern: '(\\d{2})', part: 'shortYear', pad: 2},
    H: {pattern: '(\\d{2})', part: 'hour', pad: 2},
    G: {pattern: '(\\d{1,2})', part: 'hour', pad: 1},
    h: {pattern: '(\\d{2})', part: 'hour12', pad: 2},
    g: {pattern: '(\\d{1,2})', part: 'hour12', pad: 1},
    i: {pattern: '(\\d{2})', part: 'minute', pad: 2},
    s: {pattern: '(\\d{2})', part: 'second', pad: 2},
    A: {pattern: '(AM|PM)', part: 'meridiem'},
    a: {pattern: '(am|pm)', part: 'meridiem'},
};

/**
 * Adds a date/time picker to a text input that expects a date or time in the
 * Contao date format (e.g. "d.m.Y"). Used for the columns of a row wizard, see
 * Feature\RowWizardDatePicker\EventListener\AddDatePickerToRowWizardListener.
 *
 * <input type="text"
 *     data-controller="sacevt--backend--row-wizard-date-picker"
 *     data-sacevt--backend--row-wizard-date-picker-type-value="date"
 *     data-sacevt--backend--row-wizard-date-picker-format-value="d.m.Y"
 *     data-sacevt--backend--row-wizard-date-picker-label-value="Datum wählen">
 *
 * The controller adds a button and an invisible native input (date, time or
 * datetime-local) next to the text input. The button opens the picker of the
 * browser and the selected value is written to the text input in the Contao
 * format. The text input stays the only field that is submitted.
 */
export default class extends Controller {
    static values = {
        type: {type: String, default: 'date'},
        format: {type: String, default: 'Y-m-d'},
        label: {type: String, default: ''},
    };

    connect() {
        // Remove elements that have been cloned together with the row
        this.#removeGeneratedElements();

        // Do not add a picker to the disabled inputs of the "ghost" row
        if (this.element.disabled) {
            return;
        }

        this.onButtonClick = this.#open.bind(this);
        this.onNativeChange = this.#writeToInput.bind(this);

        this.nativeInput = document.createElement('input');
        this.nativeInput.type = NATIVE_INPUT_TYPES[this.typeValue] ?? 'date';
        this.nativeInput.className = 'sacevt-row-wizard-date-picker-native';
        this.nativeInput.tabIndex = -1;
        this.nativeInput.setAttribute('aria-hidden', 'true');
        this.nativeInput.setAttribute(GENERATED_ATTRIBUTE, '');
        this.nativeInput.addEventListener('change', this.onNativeChange);

        this.button = document.createElement('button');
        this.button.type = 'button';
        this.button.className = 'sacevt-row-wizard-date-picker-toggle';
        this.button.innerHTML = 'time' === this.typeValue ? CLOCK_ICON : CALENDAR_ICON;
        this.button.setAttribute(GENERATED_ATTRIBUTE, '');
        this.button.addEventListener('click', this.onButtonClick);

        if ('' !== this.labelValue) {
            this.button.title = this.labelValue;
            this.button.setAttribute('aria-label', this.labelValue);
        }

        this.element.after(this.button, this.nativeInput);
    }

    disconnect() {
        this.button?.removeEventListener('click', this.onButtonClick);
        this.nativeInput?.removeEventListener('change', this.onNativeChange);
        this.button?.remove();
        this.nativeInput?.remove();

        this.button = null;
        this.nativeInput = null;
    }

    #removeGeneratedElements() {
        const parent = this.element.parentNode;

        if (!parent) {
            return;
        }

        for (const element of parent.querySelectorAll(`[${GENERATED_ATTRIBUTE}]`)) {
            if (element.parentNode === parent) {
                element.remove();
            }
        }
    }

    #open() {
        // Show the current value of the text input in the picker
        const parts = this.#parse(this.element.value);
        this.nativeInput.value = parts ? this.#toNativeValue(parts) : '';

        if ('function' === typeof this.nativeInput.showPicker) {
            try {
                this.nativeInput.showPicker();

                return;
            } catch {
                // Fall back to focus and click
            }
        }

        this.nativeInput.focus();
        this.nativeInput.click();
    }

    #writeToInput() {
        const parts = this.#fromNativeValue(this.nativeInput.value);

        if (!parts) {
            return;
        }

        this.element.value = this.#format(parts);
        this.element.dispatchEvent(new Event('input', {bubbles: true}));
        this.element.dispatchEvent(new Event('change', {bubbles: true}));
    }

    /**
     * Splits the PHP date format into tokens and literal characters.
     */
    #getFormatParts() {
        const parts = [];
        const format = this.formatValue;

        for (let i = 0; i < format.length; i++) {
            const char = format[i];

            if ('\\' === char && i + 1 < format.length) {
                parts.push({literal: format[++i]});
            } else if (FORMAT_TOKENS[char]) {
                parts.push({token: char, ...FORMAT_TOKENS[char]});
            } else {
                parts.push({literal: char});
            }
        }

        return parts;
    }

    /**
     * Parses a value in the Contao format, returns null if it does not match.
     */
    #parse(value) {
        const formatParts = this.#getFormatParts();
        const tokens = formatParts.filter((part) => part.token);
        const pattern = formatParts
            .map((part) => part.token ? part.pattern : part.literal.replace(/[.*+?^${}()|[\]\\/]/g, '\\$&'))
            .join('');

        const matches = new RegExp(`^${pattern}$`).exec(String(value ?? '').trim());

        if (!matches) {
            return null;
        }

        const now = new Date();
        const result = {year: now.getFullYear(), month: now.getMonth() + 1, day: now.getDate(), hour: 0, minute: 0, second: 0};
        let hour12 = null;
        let meridiem = null;

        tokens.forEach((token, index) => {
            const match = matches[index + 1];

            if ('meridiem' === token.part) {
                meridiem = match.toLowerCase();
            } else if ('hour12' === token.part) {
                hour12 = Number(match);
            } else if ('shortYear' === token.part) {
                result.year = 2000 + Number(match);
            } else {
                result[token.part] = Number(match);
            }
        });

        if (null !== hour12) {
            result.hour = (hour12 % 12) + ('pm' === meridiem ? 12 : 0);
        }

        return result;
    }

    /**
     * Formats the date parts in the Contao format.
     */
    #format(parts) {
        const hour12 = parts.hour % 12 || 12;

        return this.#getFormatParts()
            .map((part) => {
                if (!part.token) {
                    return part.literal;
                }

                switch (part.part) {
                    case 'meridiem':
                        return 'A' === part.token ? (parts.hour < 12 ? 'AM' : 'PM') : (parts.hour < 12 ? 'am' : 'pm');
                    case 'hour12':
                        return String(hour12).padStart(part.pad, '0');
                    case 'shortYear':
                        return String(parts.year % 100).padStart(2, '0');
                    default:
                        return String(parts[part.part]).padStart(part.pad, '0');
                }
            })
            .join('');
    }

    /**
     * Returns the value for the native input (date, time or datetime-local).
     */
    #toNativeValue(parts) {
        const pad = (value, length = 2) => String(value).padStart(length, '0');
        const date = `${pad(parts.year, 4)}-${pad(parts.month)}-${pad(parts.day)}`;
        const time = `${pad(parts.hour)}:${pad(parts.minute)}`;

        switch (this.typeValue) {
            case 'time':
                return time;
            case 'datim':
                return `${date}T${time}`;
            default:
                return date;
        }
    }

    /**
     * Parses the value of the native input, returns null if it is empty.
     */
    #fromNativeValue(value) {
        const matches = /^(?:(\d{4})-(\d{2})-(\d{2}))?T?(?:(\d{2}):(\d{2})(?::(\d{2}))?)?$/.exec(value ?? '');

        if (!matches || '' === value) {
            return null;
        }

        const now = new Date();

        return {
            year: Number(matches[1] ?? now.getFullYear()),
            month: Number(matches[2] ?? now.getMonth() + 1),
            day: Number(matches[3] ?? now.getDate()),
            hour: Number(matches[4] ?? 0),
            minute: Number(matches[5] ?? 0),
            second: Number(matches[6] ?? 0),
        };
    }
}
