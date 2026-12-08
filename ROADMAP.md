# Roadmap – flz_ibf_anmeldung

## Aktueller Stand

- Release-Gate in Phase 0 blockiert: Die Komponente ist im Workspace-Inventar
  registriert (`config/workspace-components.tsv`), die Quality-Gates stehen auf
  `commit_gate=transition`, `ci_gate=pending`, `release_gate=blocked`.
- Lokale Smoke-Tests und PHP-Syntax laufen über `./scripts/check-fast`.

## Nächste Schritte

1. Übernahmephase 1: Remote-CI-Workflow mit PHP-Matrix, danach `ci_gate=configured`.
2. Phase 2: erste gemessene PHP-/JS-Coverage-Baseline, No-Regression-Ratsche.
3. Phase 3: manuelle Abnahme in `docs/manual-acceptance.md` mit neutralen
   Testdaten in der lokalen DDEV-Instanz.
4. Phasen 4/5: reproduzierbares Release-Artefakt und Release-Freigabe.
