# Random Decision Assistant

Minimal-input decision helper: paste a question, generate 2-4 options, and let the app randomly pick one with a clear next step. The UI includes a roulette wheel animation and keeps recent decisions private per anonymous session.

**Features**
- Groq-powered options with deterministic picks (seed + decision id).
- Roulette wheel with option reveal and spin animation.
- Session-scoped history using an anonymous cookie (`rda_sid`).
- Lightweight Swagger docs at `/docs` (gated by `SWAGGER_ENABLED`).

**Local Run**
1. Install dependencies.
```
composer install
```
2. Ensure a SQLite file exists.
```
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
```
3. Run migrations.
```
php artisan migrate
```
4. Start the app.
```
php artisan serve
```

**Docker Run (Dev)**
```
docker run --rm -p 8000:8000 -v "$PWD":/app -w /app laravelsail/php83-composer:latest php artisan serve --host=0.0.0.0 --port=8000
```

**Environment Variables**
- `GROQ_API_KEY`: API key for Groq (leave empty to use the contextual fallback generator).
- `GROQ_MODEL`: Groq model name (default `llama-3.3-70b-versatile`).
- `GROQ_TIMEOUT_MS`: Groq request timeout in ms (default `6000`).
- `GROQ_MAX_INPUT_CHARS`: max prompt length enforced by UI + API (default `20000`).
- `SWAGGER_ENABLED`: set to `true` to enable `/docs` (default is `false`).
- `MAX_REROLL`: max rerolls per decision (default `2`).

**Swagger**
- `GET /openapi.json` serves the OpenAPI spec.
- `GET /docs` serves Swagger UI (requires `SWAGGER_ENABLED=true`).

**cURL Examples**
Create a decision:
```
curl -X POST http://localhost:8000/api/decisions   -H "Content-Type: application/json"   -d '{"prompt_text":"Should we ship this Friday?","option_count":3,"mode":"practical"}'
```

Pick a decision (optional deterministic seed):
```
curl -X POST http://localhost:8000/api/decisions/{id}/pick   -H "Content-Type: application/json"   -d '{"seed":"my-seed"}'
```

Reroll:
```
curl -X POST http://localhost:8000/api/decisions/{id}/reroll
```

Feedback:
```
curl -X POST http://localhost:8000/api/decisions/{id}/feedback   -H "Content-Type: application/json"   -d '{"feedback":"GOOD"}'
```

**Deterministic Randomness**
When picking, the server hashes `seed + decision_id` to select an option. The chosen seed is stored so the same decision can be re-evaluated reproducibly, preventing picks from changing on refresh and aiding debugging or audits.

**Deployment**
See `deployment_instruction.md`.
