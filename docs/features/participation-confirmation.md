# Feature: Teilnahme erst ab dem Starttag bestätigen

Bundle: `markocupic/sac-event-tool-bundle`
Ort: `src/Feature/ParticipationConfirmation/` (Namespace `Markocupic\SacEventToolBundle\Feature\ParticipationConfirmation`), Tests unter `tests/Feature/ParticipationConfirmation/`

## Ziel

Die Teilnahme einer angemeldeten Person (`tl_calendar_events_member.hasParticipated`) soll nicht bestätigt werden können, bevor der Event begonnen hat.

## Fachliche Regeln

- Die Teilnahme kann ab 00:00 Uhr des Starttags bestätigt werden (`tl_calendar_events.startDate`), in der Zeitzone des Servers.
- Verschobene Events (`eventState = 'event_rescheduled'`): Es gilt das Verschiebedatum (`rescheduledEventDate`, der neue Starttag). Ist noch kein Verschiebedatum eingetragen, kann die Teilnahme gar nicht bestätigt werden.
- Die Regel gilt für alle Backend-Benutzer, auch für Admins.
- Eine bereits bestätigte Teilnahme kann jederzeit wieder entfernt werden.
- Die bisherige Regel bleibt bestehen: Bestätigen ist nur bei Anmeldungen mit dem Status «Bestätigt» oder «Warteliste» möglich.

## Umsetzung

| Baustein | Aufgabe |
|---|---|
| `ParticipationConfirmationPeriod` | Berechnet den Zeitpunkt, ab dem bestätigt werden kann (ohne Abhängigkeiten, statisch). |
| `ParticipationConfirmationGuard` | Service: prüft einen Event und liefert den übersetzten Grund, weshalb noch nicht bestätigt werden kann. |
| `AccessDecision\CalendarEventsMember::toggleParticipationStateButton()` | Teilnehmerliste: zeigt die Operation vor dem Starttag ausgegraut und ohne Link, der Grund steht im Tooltip. |
| `AccessDecision\CalendarEventsMember::allowToggleParticipation()` | Lehnt den direkten Aufruf von `act=toggle&field=hasParticipated` vor dem Starttag ab (Nicht-Admins). |
| `AccessDecision\CalendarEventsMember::disableParticipationConfirmationBeforeEventStart()` | Bearbeitungsformular: deaktiviert die Checkbox vor dem Starttag, der Grund steht im Hilfetext. |
| `DataContainer\CalendarEventsMember::preventInvalidParticipationConfirmation()` | `save_callback` des Feldes: lehnt das Setzen vor dem Starttag ab. Das ist die eigentliche Absicherung, sie gilt auch für Admins, den Toggle und «Mehrere bearbeiten». |

Sprachschlüssel: `MSC.participationConfirmationTooEarly`, `MSC.participationConfirmationNoRescheduledDate`.

## Nicht abgedeckt

Code, der `hasParticipated` direkt in die Datenbank schreibt (ohne DataContainer), wird nicht geprüft. Solcher Code sollte `ParticipationConfirmationGuard::isAllowed()` aufrufen.
