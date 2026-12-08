# Roadmap – flz_ibf_anmeldung

## Aktueller Stand (08.12.2026, nach Retention-Feature)

- Fachlicher Stand: alle Spezifikationspunkte umgesetzt, inkl.
  Aufbewahrungsfrist mit automatischem DSGVO-Löschlauf (täglich über den
  gemeinsamen Cron-Hook `flz_ibf_erinnerung_cron` →
  `Flz_Ibf_Service::daily_maintenance()`; Protokoll ohne Personendaten auf
  der Anmeldeseite). Plugin-Header auf Zielbetrieb angepasst (Name
  „IBF-Anmeldung“, Author „ambulante dienste e.V.“, keine Fremdbezüge).
- Remote-Repo existiert: `github.com/Filzmann/flz_ibf_anmeldung` (public,
  `main` gepusht). CI-Workflow `.github/workflows/tests.yml` läuft auf push.
- Release-Gate in Phase 0 blockiert: die Komponente ist im Workspace-Inventar
  registriert (`config/workspace-components.tsv`), die Quality-Gates stehen auf
  `commit_gate=transition`, `ci_gate=pending`, `release_gate=blocked`
  (keine Release-Freigabe erfolgt). Letzter Remote-CI-Run: PHP 8.1 und
  PHP 8.5 **grün**, Job „Release-Artefakt“ **rot** (verlangt CHANGELOG-Abschnitt
  `0.1.0`; bis zur Release-Freigabe gewollt).
- Lokale Smoke-Tests und PHP-Syntax laufen über `./scripts/check-fast` (grün).

## Nächste Schritte

1. ci_gate voranbringen: Release-Artefakt-Job grün bekommen (CHANGELOG-
   Versionseintrag beim Release oder Workflow-Vertrag klären), dann
   `ci_gate=configured` → nach grünem Remote-Lauf `enforced`.
2. Phase 2: erste gemessene PHP-/JS-Coverage-Baseline, No-Regression-Ratsche.
3. Phase 3: manuelle Abnahme in `docs/manual-acceptance.md` mit neutralen
   Testdaten in der lokalen DDEV-Instanz (IBF-01…12 bereits automatisiert/HTTP
   belegt; Browser-Prüfung Tastatur/Screenreader/Kontrast/Responsiv offen).
4. Phasen 4/5: reproduzierbares Release-Artefakt und Release-Freigabe
   (separater Auftrag).
