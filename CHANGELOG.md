# Changelog

Alle wesentlichen Änderungen an `flz_ibf_anmeldung` werden in dieser Datei
dokumentiert. Ein Datum wird erst bei einer tatsächlichen Veröffentlichung
ergänzt.

## Unreleased

- Erstimplementierung: Custom Post Types `ibf_fortbildung` und `ibf_anmeldung`,
  Rolle/Capability `ibf_verwaltung`, öffentliches Anmeldeformular (Shortcode
  `[ibf_anmeldung]` und Block `flz-ibf/anmeldung`) mit Dubletten-Schutz und
  automatischem Anmeldeschluss, Statusmodell
  (angemeldet/bestaetigt/warteliste/abgemeldet), Verwaltungs-Tabelle mit
  Bulk-Aktionen, Auswahlmodus und CSV-Export, Wartelisten-Nachrücken mit
  Vorschlags- und Info-Mail, konfigurierbarer Mail-Absender, Privacy-Exporter
  und -Eraser. Keine Composer-Abhängigkeiten, keine externen Dienste.
