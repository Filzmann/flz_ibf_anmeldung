# Manuelles Abnahmeprotokoll – FLZ IBF-Anmeldung

Dieses Formular dokumentiert die Abnahme des exakten Release-Artefakts. Keine
Signaturen, Salts, Secrets oder vollständigen geschützten URLs eintragen. Pro
Fall genau ein Ergebnis markieren und Abweichungen begründen. Es werden
ausschließlich neutrale Testdaten verwendet; keine personenbezogenen
Echtdaten.

## Kopfdaten

| Feld | Eintrag |
|---|---|
| Datum / Prüfer*in | |
| Umgebung / WordPress / PHP | |
| Plugin-Version / vollständiger Git-Commit | |
| Artefaktname / SHA-256 | |
| Neutrale Testseite | |

## Automatisierte Nachweise

| Nachweis | Kommando / Lauf | Ergebnis / Beleg |
|---|---|---|
| PR-/`main`-CI / PHP 8.1 und 8.5 | Workflow-Lauf / vollständiger Commit | |
| PHP-Syntax und Smoke-Tests | `./scripts/check-fast` | |
| PHP-Line-Coverage / Baseline / Ziel 85 % | | |
| Reproduzierbarkeit und Archivinhalt | | |

## Manuelle Prüffälle

| ID | Prüfschritte | Erwartetes Ergebnis | Ergebnis | Warum / Beleg / Abweichung |
|---|---|---|---|---|
| IBF-01 | Fortbildung anlegen (alle Felder + Zusatzfeld „Organisationseinheit"), speichern, sichtbar schalten. | Fortbildung erscheint im Frontend und im Backend. | [ ] erfolgreich [ ] nicht erfolgreich | |
| IBF-02 | Seite mit `[ibf_anmeldung]` und Block öffnen, Formular absenden (gültige Daten). | Anmeldung mit Status „angemeldet“, Eingangsbestätigung per E-Mail mit Hinweis auf Zusage nach Anmeldeschluss. | [ ] erfolgreich [ ] nicht erfolgreich | |
| IBF-03 | Gleiche E-Mail erneut absenden. | Ablehnung mit Hinweis auf bestehende Anmeldung; kein weiterer Datensatz. | [ ] erfolgreich [ ] nicht erfolgreich | |
| IBF-04 | Anmeldeschluss in der Vergangenheit setzen, Formular öffnen. | Formular geschlossen, nur Info; serverseitiges Absenden wird abgelehnt. | [ ] erfolgreich [ ] nicht erfolgreich | |
| IBF-05 | Abmeldelink aus der E-Mail aufrufen. | Status „abgemeldet“; bei bestätigter Person Nachrücker-Vorschlag + Info-Mail. | [ ] erfolgreich [ ] nicht erfolgreich | |
| IBF-06 | Im Auswahlmodus (nach Anmeldeschluss) Anmeldungen bestätigen, bis Kapazität erreicht. | Weitere Bestätigungen werden abgelehnt und klar gekennzeichnet; Rest per Bulk auf Warteliste. | [ ] erfolgreich [ ] nicht erfolgreich | |
| IBF-07 | CSV-Export als `ibf_verwaltung` und als Rolle ohne Capability aufrufen. | Export nur mit Capability; Inhalt enthält alle Felder korrekt escaped. | [ ] erfolgreich [ ] nicht erfolgreich | |
| IBF-08 | Wartelisten-Reihenfolge über Prioritätsfeld ändern, speichern. | Reihenfolge der Warteliste folgt Priorität, dann Anmeldedatum. | [ ] erfolgreich [ ] nicht erfolgreich | |
| IBF-09 | Formulare ohne Nonce / mit Honeypot / manipuliertem Token absenden. | Alle Requests werden abgelehnt, keine Datenänderung, keine Mail. | [ ] erfolgreich [ ] nicht erfolgreich | |
| IBF-10 | Privacy-Exporter und -Eraser für eine Test-E-Mail ausführen. | Export liefert die Anmeldedaten; Eraser entfernt sie. | [ ] erfolgreich [ ] nicht erfolgreich | |

## Abschlussentscheidung

| Feld | Eintrag |
|---|---|
| Gesamtentscheidung | [ ] abgenommen [ ] nicht abgenommen |
| Datum / Prüfer*in | |
| Abweichungen / Risiken | |
