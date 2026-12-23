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

/**
 * Asks for confirmation before a click on the element is processed.
 *
 * <a href="…" data-controller="sacevt--backend--confirm-click"
 *    data-sacevt--backend--confirm-click-message-value="Are you sure?">…</a>
 *
 * The listener is registered in the capture phase, so that it runs before the
 * inline "onclick" handler of the element (e.g. AjaxRequest.toggleField() of the
 * Contao toggle operations) and before the Stimulus actions and Turbo.
 * If the user cancels, none of them is executed.
 */
export default class extends Controller {
    static values = {
        message: String,
    };

    connect() {
        this.onClick = this.#onClick.bind(this);
        this.element.addEventListener('click', this.onClick, {capture: true});
    }

    disconnect() {
        this.element.removeEventListener('click', this.onClick, {capture: true});
    }

    #onClick(event) {
        if ('' === this.messageValue || window.confirm(this.messageValue)) {
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();
    }
}
