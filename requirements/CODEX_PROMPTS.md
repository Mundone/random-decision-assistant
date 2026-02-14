# CODEX_PROMPTS.md
# Codex Execution Plan + Prompts (copy/paste)

## Ground rules (paste once at top)
You are working in a Laravel 12 repository with SQLite.
Do NOT add heavy infrastructure (redis, queues, websockets).
Controllers must be thin. Business logic in service classes.
All endpoints must return consistent JSON error format.
If Gemini fails, fallback must still work.

---

## Prompt 1 — Create migrations + model
Implement:
- Decision model
- Migration for decisions table as described in TECHNICAL_DESIGN.md
Use UUID primary key if easy; otherwise bigint is ok.

Also add DecisionFactory if needed for tests.

---

## Prompt 2 — Add services
Create:
- app/Services/OptionGenerator.php
  - method generateOptions(promptText, count, mode): returns array of options
  - calls Gemini via HTTP client (Guzzle) using GEMINI_API_KEY
  - requests strict JSON
  - validates JSON structure
  - falls back to heuristic options on any failure

- app/Services/DecisionPicker.php
  - method pick(decision, seed): deterministic pick using hash(seed + decision_id)
  - method reroll(decision): increments reroll_count and picks a different option if possible
  - enforce MAX_REROLL from env (default 2)

---

## Prompt 3 — API controllers + routes
Add API routes:
POST /api/decisions
POST /api/decisions/{id}/pick
POST /api/decisions/{id}/reroll
POST /api/decisions/{id}/feedback
GET  /api/decisions
GET  /api/decisions/{id}
GET  /health

Implement controllers:
- DecisionController
- HealthController

Validation:
- prompt_text required
- option_count in [2..4]
- mode in [practical, fun, safe]

Responses must include:
- decision data
- options array
- chosen option when applicable

---

## Prompt 4 — Minimal web UI (Blade + vanilla JS)
Create:
- routes/web.php: GET / returns a Blade view
- resources/views/app.blade.php
- minimal CSS (inline ok) + JS with fetch()

UI requirements:
- textarea for prompt
- option_count dropdown 2-4 default 3
- mode dropdown
- button Generate
- show options cards
- spinner animation (fake spin) then call /api/decisions/{id}/pick
- show chosen option large
- reroll button (disabled when max reached)
- history list (fetch GET /api/decisions)

No Vite build required.

---

## Prompt 5 — OpenAPI + Docs (lightweight)
Implement:
- public/openapi.json (or storage/app/openapi.json) describing endpoints
- GET /openapi.json returns file contents
- GET /docs returns simple HTML that loads Swagger UI via CDN and points to /openapi.json

Gate:
- Only enable /docs if env SWAGGER_ENABLED=true else 404

---

## Prompt 6 — Tests
Add tests:
- Create decision returns N options
- Pick sets chosen_option_id and status
- Deterministic pick: same seed returns same option
- Reroll limit enforced (returns 409 or 400 with error code)
- Fallback generator used when GEMINI_API_KEY missing

Use sqlite in-memory for tests.

---

## Prompt 7 — README and run instructions
Write README.md:
- what it is
- local run (php artisan serve) and docker run
- env vars: GEMINI_API_KEY, SWAGGER_ENABLED, MAX_REROLL
- curl examples for create/pick/reroll/feedback
- explain deterministic randomness (seed stored) and why

---

## Local next steps (you do now)
1) Create these files in repo root:
- REQUIREMENTS.md (from earlier)
- TECHNICAL_DESIGN.md (from earlier)
- CODEX_PROMPTS.md (this file)

2) Add .env values:
- GEMINI_API_KEY=...
- SWAGGER_ENABLED=true
- MAX_REROLL=2

3) Run:
php artisan migrate
php artisan serve

4) After Codex changes:
php artisan test

---

## Deployment note (OCI 512MB)
Do NOT build Node/Vite on OCI.
Serve Blade UI only.
Build docker image locally and push, then pull on OCI.
