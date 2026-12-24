# Feature: Export Event-Teilnehmer

Bundle: `markocupic/sac-event-tool-bundle`
Ort: `src/Feature/EventMemberExport/` (Namespace `Markocupic\SacEventToolBundle\Feature\EventMemberExport`), Tests unter `tests/Feature/EventMemberExport/`

## Ziel

Die Anmeldungen (`tl_calendar_events_member`) aller Events eines Zeitraums lassen sich als CSV-Datei exportieren. Den Export gibt es als Backend-Modul und als Frontend-Modul; beide verwenden dasselbe Formular und denselben Export.

## Fachliche Regeln

- Berücksichtigt werden Events, deren Startdatum im gewählten Zeitraum liegt. Start- und Endtag gehören dazu.
- Filter «Event-Typ»: alle Events, nur Touren oder nur Kurse.
- Filter «Bergführer»: nur Events mit Bergführer/in.
- Pro Anmeldung entsteht eine Zeile, sortiert nach Startdatum des Events und Nachname. Der Anmeldestatus spielt keine Rolle.
- Die Datumsfelder sind Datumswähler des Browsers; sie senden ISO-Daten (`2026-12-24`). Daten im Datumsformat der Contao-Einstellungen (z.B. `24.12.2026`) werden ebenfalls angenommen.
- Die Festnetznummer (`phone`) ist nicht Teil der Anmeldung. Sie wird über die SAC-Mitgliedernummer aus `tl_member` gelesen und fehlt bei Gästen.
- Die Spalten stehen in `EventMemberExporter::COLUMNS`.

## Backend-Modul

- Menüeintrag «Export Event-Teilnehmer» in der Gruppe «SAC Module», Route `/contao/sac_event_member_export`.
- Zugriff: Admins und Benutzer, denen das Modul `sac_event_member_export` in der Benutzergruppe freigegeben ist. Ohne Freigabe erscheint der Menüeintrag nicht und der Aufruf wird abgelehnt.

## Frontend-Modul

`csv_event_member_export` (`Controller\FrontendModule\CsvEventMemberExportController`). Der Zugriff wird wie bisher über den Seiten- bzw. Modulschutz von Contao gesteuert.

## Protokoll

Jeder Export wird im Contao-System-Log festgehalten: Benutzer, Anzahl Zeilen, Zeitraum und Filter.

## Klassen

| Klasse | Aufgabe |
|---|---|
| `EventMemberExportFilter` | Liest die Formulardaten (`fromArray()`), prüft Event-Typ und Daten. |
| `EventMemberExportFormFactory` | Baut das Formular für Frontend und Backend. |
| `EventMemberExporter` | Lädt Events und Anmeldungen, baut die Zeilen, protokolliert und liefert die CSV-Antwort. |
| `Controller\EventMemberExportController` | Backend-Modul. |
| `EventListener\BackendMenuListener` | Menüeintrag (über `EventListener\AbstractBackendModuleMenuListener`). |
