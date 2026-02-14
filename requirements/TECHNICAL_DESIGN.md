# TECHNICAL_DESIGN.md
# Random Decision Assistant (Laravel + SQLite + Gemini)

## 1) High-level Architecture
- Laravel 12 app (single container)
- SQLite database (persisted volume)
- Gemini (free API) call to generate options (best-effort)
- UI: Blade page + small JS (fetch API)

No nginx required.
Expose app on port 80 on OCI.

## 2) Data Model
### Table: decisions
- id (uuid or big integer)
- prompt_text (text)
- mode (string, default "practical")
- option_count (tinyint, 2..4)
- options_json (text)         # JSON array of {id,label,rationale,next_step}
- chosen_option_id (string)   # matches one option's id
- rng_seed (string)           # store seed used for selection
- reroll_count (int default 0)
- status (string: GENERATED / PICKED)
- feedback (string nullable: GOOD/NEUTRAL/BAD)
- created_at, updated_at

Indexes:
- created_at
- status

## 3) API Endpoints
### POST /api/decisions
Body:
- prompt_text (string, required)
- option_count (2-4, optional default 3)
- mode ("practical"|"fun"|"safe", optional)

Behavior:
1) Validate input
2) Generate options via Gemini (or fallback generator)
3) Save decision with options_json, status=GENERATED
Return:
- decision_id
- options [..]

### POST /api/decisions/{id}/pick
Body optional:
- seed (string optional) # if not given generate on server

Behavior:
1) Load decision
2) Select random option (uniform)
3) Save chosen_option_id, rng_seed, status=PICKED
Return:
- chosen option
- all options

### POST /api/decisions/{id}/reroll
Rules:
- allow only if reroll_count < MAX_REROLL (env; default 2)
- select a different option if possible
Return chosen option.

### POST /api/decisions/{id}/feedback
Body:
- feedback: GOOD|NEUTRAL|BAD

### GET /api/decisions
List recent decisions.

### GET /api/decisions/{id}
Get decision details.

### GET /health
Return OK.

## 4) Gemini Integration
### Config
- GEMINI_API_KEY in .env
- GEMINI_MODEL default (env) e.g. "gemini-1.5-flash" (or whatever you use)
- GEMINI_TIMEOUT_MS (e.g. 4000)

### Prompt strategy (structured output)
You will ask Gemini to return strict JSON.

System prompt (conceptual):
- Generate N distinct options.
- For each option produce:
  - id (short)
  - label
  - rationale
  - next_step
- Keep content safe and non-harmful.
- If prompt is high-stakes, be conservative and include "seek professional advice" phrasing.

If Gemini returns invalid JSON:
- fallback generator produces simple options:
  - Option A: Do it
  - Option B: Don’t do it
  - Option C (if count=3): Postpone / gather more info
  - Option D (if count=4): Ask someone / compromise
These are not “smart” but keep system functioning.

## 5) Random selection
To be reproducible:
- seed = random UUID (server)
- deterministic pick = hash(seed + decision_id) % option_count
Store seed and chosen option id.

This prevents “random changes” on refresh.

## 6) UI Flow
Single page `/`:
- Textarea prompt
- Dropdown option_count (2–4)
- Dropdown mode
- Button: Generate Options
- Render options cards
- Button: Spin (or auto-spin after 1 second)
- Spinner animation (client-side)
- Call /pick endpoint and display result

Reroll:
- Button “Reroll” calls /reroll
- Disable if max rerolls reached

History:
- Simple table below: recent decisions, chosen option, feedback

## 7) OpenAPI / Swagger (lightweight)
Avoid heavy packages.
Implement:
- Route `GET /openapi.json` returns an OpenAPI JSON file (static or generated).
- Route `GET /docs` serves Swagger UI HTML that loads `/openapi.json` using Swagger UI CDN.

Gate docs:
- Only enable if SWAGGER_ENABLED=true
- Optionally require X-API-KEY for /docs

## 8) Deployment (OCI 512MB safe)
- Build image locally and push (GHCR/Docker Hub), then pull on OCI.
- Use sqlite file mounted as volume.
- Avoid node builds on OCI.

Port mapping:
- Host 80 -> container 8000 (Laravel)

## 9) Error format (consistent)
Return JSON:
{
  "error": { "code": "VALIDATION_ERROR", "message": "...", "details": {...} }
}

## 10) Testing
- Unit tests:
  - deterministic pick given seed
  - reroll limit enforced
  - fallback generator works
- Feature tests:
  - create decision -> options length correct
  - pick -> status updates

