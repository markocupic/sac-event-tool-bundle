# TODO

## Umstieg auf Contao 5.7 (Support für Contao 5.3 entfernen)

Sobald alle Installationen auf Contao 5.7 laufen, die Kompatibilitätsschichten für
Contao 5.3 entfernen und alle Operationen konsequent mit `DataContainerOperation`
umsetzen. Die alte Signatur (`$href, $label, $title, $class, $attributes, …`) ist seit
Contao 5.6 deprecated und funktioniert in Contao 6 nicht mehr.

### Button-Callbacks

- [x] **sac-event-tool-bundle** – `src/DataContainer/CalendarEventsMember.php`
  - `config.onload`-Callback `registerGlobalOperationButtonCallbacks()` entfernen.
  - `legacyBackToEventSettingsButton()`, `legacySendEmailButton()` und `renderGlobalOperation()` entfernen.
  - `backToEventSettingsButton()` und `sendEmailButton()` wieder direkt per
    `#[AsCallback(table: 'tl_calendar_events_member', target: 'list.global_operations.<name>.button')]` registrieren.
- [x] **contao-backend-column-toggle** – `src/EventListener/DataContainer/ColumnToggleListener.php`
  - In `getButtonCallback()` die Weiche `class_exists(DataContainerGlobalOperationsBuilder::class)` und den Legacy-Rückgabewert entfernen.
- [x] **contao-umfrage-jahresprogramm** – `UmfrageJahresprogramm.php`
  - Globale Operation `export` (`generateSendEmailButton()`) noch mit alter Signatur → auf `DataContainerOperation` umstellen (`$operation->setUrl(…)`).
- [x] Operationen der Datensätze im sac-event-tool-bundle (`CalendarEvents`, `CalendarEventsMember`, `Calendar`, `CalendarContainer`, `CalendarEventsInstructorInvoice`, `ParticipantEventHistoryOperationListener`) – bereits auf `DataContainerOperation`.
- [x] **rotate_image** – `RotateImageListener` – bereits auf `DataContainerOperation`.

### contao-custom-global-operation

- [x] Deaktivierte Operationen unterstützen: `$operation->disable()` rendert in Contao 5.7+ kein `<a>`, sondern ein `<li>` mit ausgegrautem Icon.
  - `data-customglobop` zusätzlich über `listAttributes` ans `<li>` hängen (`LoadDataContainerListener`).
  - Im `ParseBackendTemplateListener` das ganze `<li>` verschieben statt nur den Link.
  - Für deaktivierte Icons jeweils eine `…--disabled.svg` bereitstellen (wie `square-check--disabled.svg`).
- [x] Contao-5.3-Teile entfernen: SCSS-Regel für das Icon als `background-image` (Contao 5.3) streichen, nur noch die `<img>`-Variante behalten.
- [x] `composer.json`: `contao/core-bundle` auf `^5.7 || ^6.0` setzen.

### Weitere Kompatibilitätsweichen für Contao 5.3 entfernen

- [x] `Cache\CacheTagInvalidator`: Weiche `contao.cache.entity_tags` (5.3) / `contao.cache.tag_manager` entfernen. In Contao 5.7 prüfen, welcher Service vorhanden ist.
- [x] Tests: `@dataProvider`-Annotationen entfernen, nur noch `#[DataProvider]` (PHPUnit 12). Weiche PHPUnit 9/12 in der CI entfernen.
- [x] `key=noref` aus dem `href` der globalen Operationen entfernen (samt Kommentar). Es verhinderte nur, dass der `StoreRefererListener` die Download-URL als Referer speichert. Diesen Listener gibt es ab Contao 5.7 nicht mehr; der Zurück-Link kommt aus dem `DcaUrlAnalyzer`.
  - `contao/dca/tl_abo_survey.php` (`AboSurveyTable::ACTION_EXPORT_CSV`)
  - `contao/dca/tl_calendar_events_instructor_invoice.php` (`generateInvoicePdf`, `generateTourRapportPdf`)
  - `contao/dca/tl_calendar_events_member.php` (`downloadEventRegistrationListCsv`, `downloadEventRegistrationListDocx`)
- [x] `DataContainer\CalendarContainer::filterRecordsContao53()` (`config.onload`) entfernen – ab Contao 5.7 filtert der Core-`UserRootListener` die Liste über `userRoot` im DCA.
- [ ] Alle Bundles nach weiteren Weichen durchsuchen: `class_exists`, `method_exists`, `interface_exists`, `version_compare`, `ContaoCoreBundle::getVersion`, `InstalledVersions`.
  - [x] sac-event-tool-bundle: durchsucht. Übrig ist nur `class_exists(BuildSearchHitOperationsEvent::class)` im `BackendEventSearchOperationsListener` (optionales Bundle, keine Versionsweiche). Entfernt: Chosen/MooTools-Zweig im Stimulus-Controller `member-autocomplete`.
  - [x] contao-custom-global-operation, contao-backend-column-toggle, contao-umfrage-jahresprogramm: erledigt, jeweils im Branch `contao57` (noch nicht gemergt und nicht getaggt).
  - [ ] contao-theme-sac-pilatus.
- [x] `composer.json`: Symfony-Komponenten auf `^7.4 || ^8.0` setzen. CI-Matrix und `UPGRADE.md` anpassen.
- [x] **sac-event-tool-bundle** – `src/EventListener/Contao/ParseBackendTemplateListener.php`: Block «Show a pop-up window if the participant is not confirmed …» (Suchmuster auf den Toggle-Link von Contao 5.3) entfernen. Ab Contao 5.7 kommt die Rückfrage aus `AccessDecision\CalendarEventsMember::toggleParticipationStateButton()` (Stimulus-Controller `sacevt--backend--confirm-click`); dort die Prüfung `instanceof HtmlAttributes` streichen.
- [x] **sac-event-tool-bundle** – Weichen zwischen MultiColumnWizard (Contao 5.3) und `rowWizard` (Contao 5.7) zurückbauen:
  - `contao/dca/tl_calendar_events.php`: Block `if (class_exists(RowWizard::class)) { … }` auflösen und die Felder `eventDates`, `instructor`, `tourTechDifficulty` und `tourProfile` direkt als `rowWizard` definieren (`fields` statt `eval.columnFields`, `'min' => 1` bei Pflichtfeldern, ohne `mcwColumnCount_…`). Die MultiColumnWizard-Definitionen und den Import `Contao\RowWizard` entfernen.
  - `src/DataContainer/CalendarEvents.php`: `listFixedDates()` (`columnsCallback` des MultiColumnWizard) löschen.
  - `src/EventListener/Contao/AddCustomRegexpListener.php`, `isValidDurationInfo()`: nur noch `eventDates[_rows]` zählen, den Zweig für den MultiColumnWizard entfernen.
  - `src/EventSubscriber/BackendAssetsSubscriber.php`: die MCW-Assets (`multicolumnwizard_be.js`, `multicolumnwizard.css`) entfernen.
  - `assets/styles/backend/scss/backend_main.scss`: Regel `[class*=mcwColumnCount_] .tl_help.tl_tip` entfernen.
  - `composer.json`: `menatwork/contao-multicolumnwizard-bundle` entfernen.

### Symfony 7.4 / Twig 3.21

- [x] `Messenger\Message\LowPriorityMessageInterface` samt Routing nach `contao_prio_low` durch `#[AsMessage(transport: 'contao_prio_low')]` an den Message-Klassen ersetzen. `UPGRADE.md` anpassen.
- [x] Voter: Signatur von `voteOnAttribute()`/`vote()` geprüft. Alle Voter haben `Vote|null $vote = null` – so verlangt es Symfony 7.4 und 8 (das Argument bleibt nullable). Eine Sonderbehandlung von `null` oder `func_get_arg()` gibt es nirgends, es ist nichts zu ändern.
- [x] Twig-Extensions auf die Attribute `#[AsTwigFilter]`/`#[AsTwigFunction]` umstellen (statt `AbstractExtension`).

### Neue Möglichkeiten ab Contao 5.7

- [ ] Exporte als Hintergrund-Jobs (Jobs-Framework, ab 5.7 mit Messenger): Jahresprogramm, Pilatus-Export, CSV-Exporte, Kursheft (`WorkshopBookletGenerator`, Typst). Fortschritt in der Job-Ansicht, Dateien als Job-Anhänge (seit 5.7 mehrere möglich).
- [ ] Backend-Suche (Loupe, DCA-Option `$config['backendSearch']`) für Events (`tl_calendar_events`), Anmeldungen (`tl_calendar_events_member`) und Tourenberichte (sac-event-blog-bundle). Berechtigungen beachten.
- [ ] DCA-Berechtigungen (contao/contao#9012) prüfen: Können sie Teile der eigenen Zugriffslogik (`DataContainer\AccessDecision`, Voter) ersetzen? Nur übernehmen, wenn das Verhalten gleich bleibt.
- [ ] Virtuelle Felder mit JSON-Speicher (contao/contao#8838) prüfen: Selten abgefragte Felder von `tl_calendar_events`/`tl_calendar_events_member` (nie gefiltert, sortiert oder durchsucht) in eine JSON-Spalte verschieben. Braucht eine Datenmigration.
- [ ] `ValueFormatter`/`RecordLabeler` statt eigener Formatierung von DCA-Werten (CSV-Exporte, Simple Tokens der Benachrichtigungen, Datensatz-Labels).
- [ ] Eigene Backend-Skripte (heute zusätzlich mit `turbo:load` initialisiert) durch die Core-Stimulus-Controller `toggle-sender`/`toggle-receiver` und `check-all` oder eigene Stimulus-Controller ersetzen.
- [ ] Eigene Datensatz-Darstellung (`child_record_callback`, HTML aus `label_callback`) in die Twig-Templates der DC_Table-Ansichten (`listView`, `parentView`, `treeView`) verschieben (siehe auch Punkt zu `child_record_callback` unten).
- [ ] **contao-theme-sac-pilatus**: Module für Login, Passwort ändern, Konto schliessen und Zwei-Faktor durch die neuen Inhaltselemente ersetzen, Theme-Templates und Styles anpassen.

### Zugriffslogik auf DataContainer-Voter umstellen

Kein Muss für Contao 5.7 (die heutige Lösung läuft weiterhin), aber der vorgesehene Weg. Die Klassen in
`src/DataContainer/AccessDecision/` (`CalendarEvents`, `CalendarEventsMember`) werten heute selbst `act`, `mode`
und `field` aus dem Request aus, werfen `AccessDeniedException` und schalten Buttons einzeln ab. Ein DC-Voter
(`contao_dc.<table>` mit `Create`-/`Read`-/`Update`-/`DeleteAction`) greift dagegen überall, wo `DC_Table` selbst
prüft (inkl. «Mehrere bearbeiten», Ausschneiden, Toggle, Versionen, Clipboard, Prefetch/Turbo), und der
`DefaultOperationsListener` deaktiviert die Standard-Buttons automatisch.

- [ ] **`tl_calendar_events_member`** (grösster Gewinn): neuen DC-Voter erstellen (z. B. `CalendarEventsMemberAccessVoter`
  auf Basis von `CAN_ADMINISTER_EVENT_REGISTRATIONS`), danach `checkPermission()` (Request-Auswertung) sowie die
  Button-Callbacks `editButton()` und `deleteButton()` in `AccessDecision\CalendarEventsMember` entfernen.
- [ ] **`tl_calendar_events`**: Regeln aus `AccessDecision\CalendarEvents` (`setPermissions()`, Prüfungen für
  delete/cut/toggle/editAll) in den bestehenden `CalendarEventsAccessVoter` verschieben (`CAN_WRITE_EVENT`,
  `CAN_DELETE_EVENT`, `CAN_CUT_EVENT`), danach `deleteIcon()`, `cutIcon()` und `copyIcon()` entfernen.
- [ ] Bleibt als Callback: Feldlogik (readonly-Felder, Freigabestufe hoch/runter) und eigene Operationen
  (`upgradeEventReleaseLevel`, `downgradeEventReleaseLevel`, `preview`, `toggleParticipationState`) – diese
  fragen dann nur noch den DC-Voter.
- [ ] Zusammen mit dem Punkt «DCA-Berechtigungen (contao/contao#9012)» oben angehen; Tests unter `tests/Security/Voter/`.
- [x] `tl_calendar`: Core-Voter `contao_calendar.security.calendar_access_voter` durch den eigenen `CalendarAccessVoter`
  ersetzt (Contao 5.7 verweigerte `ReadAction` ohne ID → Jahrescontainer liessen sich nicht öffnen).
- [x] `tl_calendar_container`: `userRoot` = `calendar_containers` (Liste nur freigeschaltete Container) und
  `ReadAction` im `CalendarContainerAccessVoter` prüft die Freischaltung.

### Weitere Prüfungen für Contao 6 (noch nicht erfasst)

- [ ] `label_callback`: String-Rückgaben werden in Contao 6 HTML-encodiert → bei HTML-Ausgabe `RecordLabel` mit `htmlLabel` zurückgeben.
- [ ] `child_record_callback` (in Contao 6 entfernt) → `label_callback` verwenden.
- [ ] `decodeEntities` / `useRawRequestData` in den DCAs entfernen (in Contao 6 entfernt, Eingaben werden roh gespeichert).
- [ ] Ausgaben ohne Twig (Hooks, Callbacks, die HTML zurückgeben) auf korrektes Escaping prüfen: In Contao 6 werden Eingaben nicht mehr encodiert gespeichert.
- [ ] Twig: `|insert_tag_raw` → `|insert_tag_html` (Reihenfolge `foo|raw|insert_tag_html`), Twig-Variable `request_token` → `contao.request_token`.
- [ ] Twig: `{{ insert_tag('insert_module::…')|raw }}` → `{{ frontend_module(…) }}`.
- [ ] Verbleibende `.html5`-Templates in Twig umwandeln.
- [x] `composer.json`: `contao/core-bundle` auf `^5.7 || ^6.0` setzen.

## Sonstiges

- [ ] Datums- und Zeitwähler für den `rowWizard` in ein eigenes Bundle auslagern (z. B. `markocupic/contao-row-wizard-date-picker`), damit er auch in anderen Bundles nutzbar ist. Die Lösung hängt nicht am Event-Tool:
  - verschieben: `src/Feature/RowWizardDatePicker/` (Listener `AddDatePickerToRowWizardListener`), `assets/controllers/backend/row_wizard_date_picker_controller.js`, `assets/styles/backend/scss/components/_row_wizard_date_picker.scss`, die Sprachtexte `MSC.rowWizardDatePicker.*` und `docs/features/row-wizard-date-picker.md`.
  - im neuen Bundle: eigener Encore-Build und eigener Stimulus-Präfix (statt `sacevt--backend--…`), Backend-Assets selbst einbinden, Tests für `convertToTimestamp()` und die DCA-Erkennung.
  - im Event-Tool: Bundle in der `composer.json` voraussetzen, die verschobenen Dateien samt `@import` in `backend_main.scss` und dem README-Eintrag entfernen.
- [ ] `assets/js/old___slidebox.js` löschen (wird nirgends verwendet), danach `npm run build`.
- [ ] `src/DataContainer/CalendarEvents.php` (`validateEventDates()`): `new Date(…)->tstamp` ohne Klammern benötigt PHP 8.4 – mit dem Umstieg auf Contao 5.7/PHP 8.4+ kein Problem mehr, sonst `(new Date(…))->tstamp`.
