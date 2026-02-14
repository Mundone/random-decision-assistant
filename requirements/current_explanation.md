# Current System Explanation (Non-PHP Developer Friendly)

This document describes the **real current state** of the Random Decision Assistant system. It is written for developers who are not familiar with PHP or Laravel.

---

## A) System Overview

**What this system does**
- You enter a decision prompt (2-4 options, mode: practical/fun/safe).
- The backend generates structured options (label, rationale, next_step).
- The UI shows a roulette wheel and picks one option.
- You can reroll a limited number of times.
- History is per-user and isolated by a cookie (`rda_sid`).

**How decisions are generated**
- When `GROQ_API_KEY` exists, the backend calls the Groq LLM and expects strict JSON.
- If Groq fails and a key is present, the API returns an error (502). It does **not** silently fallback.
- If no Groq key exists, a deterministic fallback generator creates contextual options from the prompt.

**How Groq API is used**
- HTTP POST to `https://api.groq.com/openai/v1/chat/completions`.
- Requests JSON-only output (`response_format: { "type": "json_object" }`).
- The response is parsed and validated before use.
- File: `backend/app/Services/OptionGenerator.php`.

**How random picking works**
- The system uses a deterministic hash to pick an index.
- Hash input = `seed + decision_id`.
- This makes the same seed pick the same option.
- File: `backend/app/Services/DecisionPicker.php`.

**How reroll works**
- Reroll generates a new seed and picks a different option (if possible).
- Reroll is limited by `MAX_REROLL` (default 2).
- If the limit is reached, API returns 409 with error code `REROLL_LIMIT`.
- File: `backend/app/Services/DecisionPicker.php`.

**Cookie-based isolation (`rda_sid`)**
- Every request gets a session ID from cookie `rda_sid`.
- If the cookie is missing or invalid, a new UUID is created and set.
- All decisions are stored with `session_id` and filtered by it.
- Another user cannot see your decisions because their cookie is different.
- Files: `backend/app/Http/Middleware/EnsureDecisionSession.php`, `backend/app/Http/Controllers/DecisionController.php`.

---

## B) Architecture

### Main pieces
- **Laravel backend** serves API + Blade UI.
- **API routes** live in `backend/routes/api.php`.
- **Controllers** validate and orchestrate responses.
- **Services** handle Groq calls and deterministic picking.
- **Database** uses a `decisions` table (SQLite in production container).
- **Cookies** isolate per-user decision history.
- **Health endpoint** is available at `/health` (custom) and `/up` (Laravel health route config).

### Route layer
- API endpoints (JSON): `backend/routes/api.php`.
- Web endpoints: `backend/routes/web.php`.

### Controller layer
- `DecisionController` handles create, pick, reroll, feedback, list, show.
- `HealthController` returns `{ "status": "OK" }`.

### Service layer
- `OptionGenerator` calls Groq or fallback.
- `DecisionPicker` does deterministic pick and reroll.

### Repository layer
- **No repository layer exists** in the current codebase.

### Database layer
- `decisions` table (UUID id, JSON options, session_id, etc.).
- Migrations:
  - `backend/database/migrations/2026_02_13_000000_create_decisions_table.php`
  - `backend/database/migrations/2026_02_13_120000_add_session_id_to_decisions_table.php`

### Session & cookies
- Cookie name: `rda_sid`.
- Cookie is excluded from Laravel encryption (see `backend/bootstrap/app.php`).
- Cookie is HttpOnly, SameSite=Lax, 30-day lifetime.

---

## C) Frontend (Blade UI)

File: `backend/resources/views/app.blade.php`

### Visual flow
1) User enters prompt and clicks **Generate**.
2) UI calls `POST /api/decisions`.
3) Options are rendered as cards and appear one-by-one with a short reveal animation.
4) UI calls `POST /api/decisions/{id}/pick` and waits for the chosen option.
5) The roulette wheel spins and stops on the chosen option.
6) Chosen details (label, rationale, next_step) appear in a highlighted box.
7) Reroll triggers `POST /api/decisions/{id}/reroll` and spins again.

### Spinner and casino-style animation
- A **canvas roulette wheel** is drawn and animated with `requestAnimationFrame`.
- The wheel spins with easing until it lands on the chosen segment.
- If canvas is not supported, a fallback ring spinner appears.

### Dynamic option logic
- Options appear one-by-one in cards and on the wheel.
- The wheel displays labels around the circle (2-4 segments).
- The chosen segment is aligned to the top pointer.

### Selection display
- The chosen option is shown as:
  - Title: `Chosen: {label}`
  - Rationale paragraph
  - Next step paragraph
- Next-step buttons allow starting a new decision based on chosen option text.

---

## D) Environment Variables

These are **actually used** in code or entrypoint:

**App and runtime**
- `APP_NAME` (display name)
- `APP_ENV` (default set to `production` in Dockerfile)
- `APP_DEBUG` (default set to `false` in Dockerfile)
- `APP_KEY` (required for Laravel encryption)
- `APP_URL` (used for URL generation)
- `LOG_CHANNEL` (often set to `stderr` in containers)

**Groq**
- `GROQ_API_KEY` (if set, Groq is required)
- `GROQ_MODEL` (default: `llama-3.3-70b-versatile`)
- `GROQ_TIMEOUT_MS` (default: 6000)
- `GROQ_MAX_INPUT_CHARS` (default: 20000)

**Decision logic**
- `MAX_REROLL` (default: 2)

**Docs**
- `SWAGGER_ENABLED` (default: false; hides `/docs` in prod)

**Container entrypoint**
- `MIGRATE_ON_START` (when `true`, runs `php artisan migrate --force` on boot)
- `DB_CONNECTION` (expects `sqlite` for container setup)
- `DB_DATABASE` (path to sqlite file, e.g. `/var/www/html/database/database.sqlite`)

Source: `backend/config/decision.php`, `backend/entrypoint.sh`, `backend/config/app.php`, `backend/config/database.php`.

---

## E) Docker Architecture

### Build overview
- **Multi-stage** build.
  - Stage 1: `composer:2.7` installs PHP dependencies.
  - Stage 2: `php:8.3-fpm-alpine` runs the app.

### Stage 1 (Composer)
- Copies `composer.json`, `composer.lock`, and project files.
- Deletes `bootstrap/cache/*.php` to avoid stale provider errors.
- Runs Composer without dev deps and without scripts.
- Runs `php artisan package:discover` explicitly.

### Stage 2 (Runtime)
- Installs nginx + supervisor + php extensions.
- Runs both **php-fpm** and **nginx** in one container.
- Uses `supervisord` to keep both services alive.

### entrypoint.sh responsibilities
- Warns if `.env` is missing.
- Creates SQLite file if needed.
- Fixes permissions for `storage/` and `bootstrap/cache`.
- Runs migrations when `MIGRATE_ON_START=true`.
- Starts supervisord.

### BOM and Windows line endings handling
- Dockerfile includes a `strip_bom` function and `sed -i 's/\r$//'`.
- Purpose: remove UTF-8 BOM and CRLF issues that break shell scripts on Linux.
- Files cleaned: `entrypoint.sh`, `supervisord.conf`, `nginx.conf`.

### Why `--platform=linux/amd64` may be required
- OCI instance uses **amd64** CPU.
- If you build on Apple Silicon or ARM, you must build for amd64 to avoid `exec format error`.
- On Windows/amd64 you can omit it, but using it is safe.

Dockerfile path: `backend/Dockerfile`.

---

## F) Production Setup on OCI

### Deployment flow
1) Build Docker image locally.
2) Export to `rda.tar`.
3) Upload with FileZilla to OCI.
4) Load image on OCI.
5) Create `.env` on OCI (never commit).
6) Run container with volume for SQLite.

### Volume usage
- Docker volume `rda-db` stores SQLite file persistently.
- Mounted to `/var/www/html/database` in the container.

### Port mapping
- Container port 80 mapped to host port 80.
- Public URL: `http://130.162.40.172`.

### Security list
- Allow **port 80** inbound (TCP).
- Block other ports like 8000.

### HTTPS
- HTTPS is **not** enabled in this setup.
- This is a minimal single-container deployment.

### Health check
- Use `curl http://127.0.0.1/health` on the server.
- Or `curl http://SERVER_IP/health` from outside.

---

## G) Known Constraints

- **No SSL/TLS** (HTTP only).
- **Free-tier OCI** has low CPU and RAM.
- **SQLite limits** concurrency and scale.
- **Groq API rate limits** can block generation.
- **No horizontal scaling** (single container).

---

## Appendix: Key File Map

Backend
- `backend/routes/api.php` (API routes)
- `backend/routes/web.php` (UI + docs + health)
- `backend/app/Http/Controllers/DecisionController.php`
- `backend/app/Services/OptionGenerator.php`
- `backend/app/Services/DecisionPicker.php`
- `backend/app/Http/Middleware/EnsureDecisionSession.php`
- `backend/database/migrations/*decisions*.php`

Frontend
- `backend/resources/views/app.blade.php`

Docker
- `backend/Dockerfile`
- `backend/nginx.conf`
- `backend/supervisord.conf`
- `backend/entrypoint.sh`
