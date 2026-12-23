# Feature: Datums- und Zeitwähler im Row-Wizard

Bundle: `markocupic/sac-event-tool-bundle`
Ort: `src/Feature/RowWizardDatePicker/` (Namespace `Markocupic\SacEventToolBundle\Feature\RowWizardDatePicker`)

## Ziel

Textspalten eines `rowWizard` (Contao 5.7+), die ein Datum oder eine Zeit erwarten, erhalten einen Datums- bzw. Zeitwähler, und der Wert wird als Zeitstempel gespeichert.

Der Contao-Core ergänzt den Datumswähler und die Umwandlung in einen Zeitstempel nur beim Feld selbst (`DC_Table`), nicht bei den Spalten eines `rowWizard`.

## Regeln

- Berücksichtigt werden alle Felder mit `'inputType' => 'rowWizard'` und deren Spalten unter `fields`, sofern die Spalte `'inputType' => 'text'` und in `eval` den `rgxp` `date`, `time` oder `datim` hat. Das gilt für alle Tabellen.
- Der Wähler richtet sich nach dem `rgxp`: `date` → Datum, `time` → Zeit, `datim` → Datum und Zeit.
- Das Textfeld bleibt bestehen und ist das einzige Feld, das übermittelt wird. Der Wert steht darin im Contao-Format (`dateFormat`, `timeFormat` bzw. `datimFormat`) und kann weiterhin von Hand eingegeben werden.
- Beim Speichern wird der Wert in einen Zeitstempel umgewandelt, leere Werte bleiben leer. Beim Laden wandelt der `rowWizard` den Zeitstempel wieder in das Contao-Format um.
- Spalten, die in `eval` bereits ein `data-controller` haben, werden nicht verändert.

## Beispiel

```php
'myDates' => [
    'inputType' => 'rowWizard',
    'fields'    => [
        'date' => [
            'label'     => &$GLOBALS['TL_LANG']['tl_my_table']['date'],
            'inputType' => 'text',
            'eval'      => ['rgxp' => 'date'],
        ],
    ],
    'sql'       => 'blob NULL',
],
```

## Beteiligte Dateien

- `EventListener/AddDatePickerToRowWizardListener.php` (`loadDataContainer`-Hook): hängt den Stimulus-Controller samt Typ, Format und Beschriftung an die Spalte und ergänzt den Save-Callback `convertToTimestamp()`.
- `assets/controllers/backend/row_wizard_date_picker_controller.js` (Stimulus-Controller `sacevt--backend--row-wizard-date-picker`): fügt neben dem Textfeld einen Button und ein unsichtbares natives Eingabefeld (`date`, `time` oder `datetime-local`) ein. Der Button öffnet den Wähler des Browsers, die Auswahl wird im Contao-Format ins Textfeld geschrieben.
- `assets/styles/backend/scss/components/_row_wizard_date_picker.scss`: Darstellung von Button und Eingabefeld.
- `contao/languages/*/default.php`: Beschriftungen `MSC.rowWizardDatePicker.date|time|datim`.

## Verwendung im Event-Tool

- `tl_calendar_events.eventDates` (Spalte `new_repeat`, `rgxp` `date`).
