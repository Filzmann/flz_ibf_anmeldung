# Manuelles Abnahmeprotokoll – FLZ IBF-Anmeldung

Dieses Formular dokumentiert die Abnahme des exakten Release-Artefakts. Keine
Signaturen, Salts, Secrets oder vollständigen geschützten URLs eintragen. Pro
Fall genau ein Ergebnis markieren und Abweichungen begründen. Es werden
ausschließlich neutrale Testdaten verwendet; keine personenbezogenen
Echtdaten.

## Kopfdaten

| Feld | Eintrag |
|---|---|
| Datum / Prüfer*in | 08.12.2026 / Agent (automatisierte DDEV-Nachweise; manuelle Fachabnahme steht noch aus) |
| Umgebung / WordPress / PHP | DDEV tagore-local, WordPress 7.1.4, PHP 8.3.21, MariaDB 10.11 |
| Plugin-Version / vollständiger Git-Commit | 0.1.0 / `76956dec0c613caaace6aca92acaab2b6723022e` |
| Artefaktname / SHA-256 | noch nicht gebaut (Release-Gate blockiert) |
| Neutrale Testseite | Seite mit `[ibf_anmeldung id="<id>"]`, neutrale Testdaten (anna@schule.test u. a.), nach dem Lauf gelöscht |

## Automatisierte Nachweise

| Nachweis | Kommando / Lauf | Ergebnis / Beleg |
|---|---|---|
| PR-/`main`-CI / PHP 8.1 und 8.5 | Workflow-Lauf / vollständiger Commit | noch nicht belegt (Phase 0, ci_gate=pending) |
| PHP-Syntax und Smoke-Tests | `./scripts/check-fast` | grün (php -l, 3 Smoke-Dateien, diff --check) |
| PHP-Line-Coverage / Baseline / Ziel 85 % | noch nicht gemessen (Phase 0, baseline=pending) | |
| Reproduzierbarkeit und Archivinhalt | noch nicht gebaut (release_gate=blocked) | |

### Automatisierter DDEV-Integrationsnachweis vom 08. Dezember 2026

Commit `76956dec0c613caaace6aca92acaab2b6723022e`, Plugin aktiv in
`tagore-local` (Symlink `wp-content/plugins/flz_ibf_anmeldung` geprüft).

- `ddev wp plugin list`: `flz_ibf_anmeldung active 0.1.0`; Rolle
  `ibf_verwalter` vorhanden; Administrator besitzt `ibf_verwaltung`;
  CPTs `ibf_fortbildung` (public) und `ibf_anmeldung` (nicht public)
  registriert; Shortcode `[ibf_anmeldung]` und Block `flz-ibf/anmeldung`
  registriert.
- Frontend HTTP 200: Testseite mit Shortcode zeigt Formular mit Nonce,
  Pflichtfeldern Name/E-Mail und Zusatzfeld `felder[organisationseinheit]`.
  Nach Setzen des Anmeldeschlusses auf gestern: kein Formular mehr, Info
  „ist geschlossen (Anmeldeschluss: …)“.
- Service in echter WP-Instanz (`ddev wp eval-file`): Anmeldung ok
  (Status `angemeldet`, Token vergeben), Dublette gleicher E-Mail
  (case-insensitive) abgelehnt, 3 Anmeldungen trotz Kapazität 2 angenommen
  (kein Platzlimit), Bestätigen 2x ok / 3. abgelehnt mit
  `kapazitaet_erreicht`, Warteliste ok, Token-Abmeldung einer bestätigten
  Person ergibt `nachruecker_vorgeschlagen` (älteste Warteliste markiert,
  Status bleibt `warteliste`), Counts und CSV-Export (BOM, Semikolon,
  Zusatzfeld-Spalte, kein Token im Export) korrekt.
- Formular-Handler (`Flz_Ibf_Frontend::handle_submit_request()`): gültiger
  Nonce ok, falscher Nonce `bad_nonce`, Honeypot `honeypot`, nach
  Anmeldeschluss `closed`; Redirect enthält `flz_ibf_msg=<code>`.
- Mailer: `pre_wp_mail`-Capture zeigt Eingangsbestätigung (mit Hinweis auf
  Anmeldeschluss und Abmeldelink mit Token) und Zusage nach Bestätigung
  mit korrektem Empfänger/Betreff. Tatsächlicher SMTP-Versand in dieser
  DDEV-Instanz schlägt fehl (`wp_mail()` liefert `false`, auch mit
  deaktiviertem Plugin — ursächlich ist die Container-Mail-Infrastruktur,
  nicht das Plugin; Roh-`sendmail` an Mailpit funktioniert).
- Admin-Seite als Administrator: rendert Tabelle mit Anmeldungen,
  Kapazitätsanzeige, CSV-Export-Link, Bulk-Aktionen, Nachrücker-Hinweis,
  Status-Badges; Picker ohne `fortbildung`-Parameter rendert Übersicht.
  Editor ohne `ibf_verwaltung`: Seite wird verweigert (`wp_die`) und
  `user_can(editor, edit_post, <fortbildung>)` ist nein (map_meta_cap).
- Bekannte Umgebungsbefunde (nicht durch dieses Plugin verursacht):
  `wp-admin/admin-post.php` liefert HTTP 500 wegen „Cannot redeclare
  flzest_local_appointment_timestamp()“ aus `flz_elternsprechtag`
  (Doppel-Include über Symlink/Realpath) — auch bei Dummy-Action ohne
  dieses Plugin; `wp_mail()` liefert `false` (siehe oben).
- Testdaten (Fortbildung, Seite, Anmeldungen, Probe-User) wurden nach dem
  Lauf entfernt; Plugin bleibt aktiv.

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
