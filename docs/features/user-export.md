# Feature: Export Benutzer und Mitglieder

Bundle: `markocupic/sac-event-tool-bundle`
Ort: `src/Feature/UserExport/` (Namespace `Markocupic\SacEventToolBundle\Feature\UserExport`), Tests unter `tests/Feature/UserExport/`

## Ziel

Backend-Benutzer und Mitglieder lassen sich mit ihren Rollen bzw. Gruppen als CSV-Datei exportieren. Den Export gibt es als Backend-Modul und als Frontend-Modul; beide verwenden dasselbe Formular und denselben Export.

## Exporte

| Export | Tabelle | Datensätze | Filter |
|---|---|---|---|
| `user-role-export` | `tl_user` | aktive Backend-Benutzer | SAC-Benutzerrollen (`tl_user_role`) |
| `user-group-export` | `tl_user` | aktive Backend-Benutzer | Benutzergruppen (`tl_user_group`) |
| `member-group-export` | `tl_member` | SAC-Mitglieder (`isSacMember = 1`) | Mitgliedergruppen (`tl_member_group`) |

- Mehrere gewählte Rollen oder Gruppen sind ODER-verknüpft. Ohne Auswahl werden alle Datensätze exportiert.
- Pro Rolle bzw. Gruppe entsteht eine Zeile, ausser «Rollen einzeilig darstellen» ist gewählt.
- Die exportierten Spalten stehen in `UserExportType::getColumns()`. Das Passwort ist nie dabei.

## Backend-Modul

- Menüeintrag «Export Benutzer und Mitglieder» in der Gruppe «SAC Module», Route `/contao/sac_user_export`.
- Zugriff: Admins und Benutzer, denen das Modul `sac_user_export` in der Benutzergruppe freigegeben ist. Ohne Freigabe erscheint der Menüeintrag nicht und der Aufruf wird abgelehnt.

## Frontend-Modul

`csv_user_export` (`Controller\FrontendModule\CsvUserExportController`). Der Zugriff wird wie bisher über den Seiten- bzw. Modulschutz von Contao gesteuert.

## Protokoll

Jeder Export wird im Contao-System-Log festgehalten: Export, Benutzer, Anzahl Zeilen und Filter.

## Klassen

| Klasse | Aufgabe |
|---|---|
| `UserExportType` | Die drei Exporte mit Tabelle, Spalten, Filterspalte und Formularfeld. |
| `UserExportRequest` | Liest die Formulardaten (`fromArray()`), lässt nur gültige Exporte und IDs zu. |
| `UserExportFormFactory` | Baut das Formular für Frontend und Backend. |
| `UserExporter` | Lädt die Datensätze, baut die Zeilen (`Export\UserExportHelper`), protokolliert und liefert die CSV-Antwort. |
| `Controller\UserExportController` | Backend-Modul. |
| `EventListener\BackendMenuListener` | Menüeintrag (über `EventListener\AbstractBackendModuleMenuListener`). |
