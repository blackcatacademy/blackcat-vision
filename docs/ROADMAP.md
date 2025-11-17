# blackcat-vision Roadmap

**Role**: Computer vision AI.

**Key Integrations**: Document capture, identity verification modules integrated with auth/security.

## Stage 1 – Foundation ✅
- `config/example.vision.php` + `VisionConfig` loader s `${env:}`/`${file:}` placeholdery a profily z `blackcat-config`.
- CLI/runtime (`bin/vision`, `VisionRuntime`) s příkazy `datasets:*`, `models:*`, `pipeline:plan|run`, `security:check`, `integrations:status`, `metrics:print`.
- Pipeline runner zapisuje NDJSON predikce, telemetrii (`VisionMetrics`), volitelně dává záznam do `blackcat-database` (outbox mirror), crypto envelope (`blackcat-crypto`), auth token (`blackcat-auth`) a orchestrator dispatch.
- `SecurityScanner` + aktualizované README/ROADMAP + `tests/SmokeTest.php` = sledovatelný základ Stage 1.

## Stage 2 – Integration
- Přepnout persistence na skutečné `blackcat-database` tabulky/migrace a přidat messaging hooky (`blackcat-messaging` + `blackcat-data` ingest).
- Přidat kontraktní testy na `blackcat-orchestrator`, `blackcat-auth`, `blackcat-crypto` a dokumentovat installer hooks (`blackcat-cli`, `blackcat-installer`).
- Rozšířit telemetry o OTLP/exporter a expose HTTP/gRPC endpoint (`/pipelines/run`, `/datasets`) pro FE/edge služby.

## Stage 3 – Advanced Capabilities
- Deliver differentiating features promised in computer vision AI scope.
- Harden multi-tenant, HA, and governance controls.
- Publish guides + API surface for AI installer + marketplace discovery.

## Follow-ups
- Iterate with `ECOSYSTEM.md` updates and cross-repo RFCs.
- Track adoption metrics through blackcat-usage + payout incentives.

## Stage 4 – Cross-Ecosystem Automation
- Wire blackcat-vision services into installer/orchestrator pipelines for push-button deployments.
- Expand contract tests covering dependencies listed in ECOSYSTEM.md.
- Publish metrics/controls so observability, security, and governance repos can reason about blackcat-vision automatically.

## Stage 5 – Continuous AI Augmentation
- Ship AI-ready manifests/tutorials enabling GPT installers to compose blackcat-vision stacks autonomously.
- Add self-healing + policy feedback loops leveraging blackcat-agent, blackcat-governance, and marketplace signals.
- Feed anonymized adoption data to blackcat-usage and reward contributors via blackcat-payout.
