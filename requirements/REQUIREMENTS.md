# REQUIREMENTS.md
# Project: Random Decision Assistant (RDA)

## 1) Purpose
A minimal-input decision helper:
- User pastes any decision question (short or long).
- System generates 2–4 reasonable options fast.
- UI shows options, then a “spinner” animation.
- System randomly selects one option (because user wants randomness / offload decision-making).
- Result includes a short, useful explanation and (optional) a “what to do next” micro-step.

Key differentiator vs typical LLM chat:
- The user is not asking “what should I do?” and reading paragraphs.
- The user wants: **options → random pick → action**.

## 2) User Stories
### US1 — Generate options
As a user, I paste a decision question and click one button.
I get 2–4 options within a few seconds.

### US2 — Random pick
As a user, I click “Spin” (or it auto-spins after options appear).
The system randomly selects one option and shows it clearly.

### US3 — Reroll (controlled randomness)
As a user, I can reroll (limited times) if I hate the result.
The system logs rerolls.

### US4 — Save history
As a user, I can see my past decisions and what was picked.

### US5 — Outcome feedback (optional but valuable)
As a user, later I can mark the outcome:
- “Good / Neutral / Bad”
This lets the system learn my preferences (lightweight).

## 3) Non-goals (keep scope tight)
- No accounts/passwords initially.
- No complex personalization UI.
- No long chat threads.
- No heavy frontend frameworks.

## 4) Input/Output UX Requirements
### Input must be minimal
- One text box.
- Optional: “Number of options (2–4)” default 3.
- Optional: “Mode” (Practical / Fun / Safe) default Practical.

### Output must be useful
For each option:
- Short label (<= 8 words)
- 1 sentence rationale (<= 20 words)

For the selected option:
- Big highlight
- 1 sentence “why this might work”
- 1 concrete next step (micro-action)

## 5) AI behavior requirements
- Generate options that are distinct, not synonyms.
- Avoid dangerous/illegal suggestions.
- If decision contains medical/legal/financial high-stakes: show a warning and keep suggestions conservative.

## 6) Randomness requirements
- Default: uniform random among options.
- Reroll limit: 2 per decision (configurable).
- Log the RNG seed used (for reproducibility/debugging).

## 7) Performance & reliability
- Must run on low resource server (512MB RAM).
- If AI API fails: fallback to template-based options (basic heuristic) and still allow random pick.
- Response times target: options in <5 seconds (best effort).

## 8) Data storage
Use SQLite.

Store:
- decision prompt
- generated options (JSON)
- chosen option
- timestamps
- reroll count
- optional user feedback

## 9) Basic security
- Simple API key header for write actions (optional).
- Rate limit by IP (basic).

## 10) Deliverables
- Minimal web UI (Blade + vanilla JS)
- API endpoints
- OpenAPI spec (lightweight)
- Docker deployable
- README with curl examples
