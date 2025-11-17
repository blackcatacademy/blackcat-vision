# BlackCat Vision

Computer‑vision sandbox for BlackCat installers. Stage 1 lays down a config driven runtime + CLI so AI workers can simulate document verification, camera anomaly detection, and push telemetry into the shared platform.

## What Stage 1 Ships
- **Config loader** – `config/example.vision.php` supports `${env:}` / `${file:}` placeholders and shared profiles from `blackcat-config`.
- **CLI/runtime** – `bin/vision` exposes `datasets:*`, `models:*`, `pipeline:*`, `security:check`, `integrations:status`, `metrics:print`.
- **Integrations** – optional bridges into `blackcat-database` (outbox mirror), `blackcat-crypto` (envelope sealing), `blackcat-auth` (client credentials), and `blackcat-orchestrator` (workflow dispatch).
- **Telemetry** – Prometheus counters land in `var/metrics.prom` (see `VisionMetrics`).
- **Security & tests** – `security:check` enforces model hash/signing policy and dataset encryption; `tests/SmokeTest.php` exercises pipeline planning/runs.

## Quick start
```bash
# 1) Install deps from sibling repos (optional but recommended)
export BLACKCAT_VISION_CLIENT_SECRET=$(openssl rand -base64 24)
export BLACKCAT_VISION_SIGNER=vision-dev

# 2) Inspect configuration + datasets
php bin/vision --config=config/example.vision.php datasets:list
php bin/vision --config=config/example.vision.php models:list
php bin/vision --config=config/example.vision.php pipeline:plan doc-id edge-classifier

# 3) Run a sample pipeline + security checks
php bin/vision --config=config/example.vision.php pipeline:run doc-id edge-classifier --limit=3
php bin/vision --config=config/example.vision.php security:check
php bin/vision --config=config/example.vision.php integrations:status
php bin/vision --config=config/example.vision.php metrics:print

# 4) Smoke tests
php tests/SmokeTest.php
```

Artifacts land in `var/` (`predictions.ndjson`, `reports/`, `metrics.prom`, `outbox.ndjson`). These are used by installers and `blackcat-analytics` to stitch telemetry flows.

## Integrations
- **Database** – the NDJSON outbox mirrors `blackcat-database` events and can be tailed by `blackcat-data` / `blackcat-analytics`.
- **Crypto** – when `blackcat-crypto` is available, predictions are sealed with the `vision.pipeline` context before persistence.
- **Auth** – `AuthBridge` requests service tokens via `blackcat-auth` if configured, enabling downstream APIs to trust pipeline calls.
- **Orchestrator** – each run registers a workflow dispatch (`vision.pipeline`) so `blackcat-orchestrator` or the mirror file can drive follow-up tasks.

See `docs/ROADMAP.md` for Stage 2+ plans (installer hooks, HA storage, security hardening).
