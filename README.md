# 🎲 Random Decision Assistant

> When overthinking meets artificial intelligence… and a roulette wheel decides your destiny.

Random Decision Assistant is an AI-powered decision tool that generates 2–4 intelligent, context-aware options using Groq LLM — then spins a casino-style wheel to randomly choose one.

Because sometimes…
you don’t need more thinking.
You need momentum.

---

## ✨ What Makes This Different?

Most AI apps try to “solve” your problem.

This one does something more human:

1. You describe your situation.
2. AI generates realistic options.
3. A roulette wheel spins.
4. One choice is selected.
5. You move forward.

It blends:
- AI reasoning
- Behavioral psychology
- Randomness as a productivity tool
- Entertainment-grade UX

Minimal input.
Maximum action.

---

## 🎯 Example Use Cases

- “Should I eat sandwich or hotdog?”
- “My girlfriend said X, did Y. What should I do?”
- “Should I quit my job or stay?”
- “Do I start the side project or rest today?”
- “Gym or skip?”

Instead of analysis paralysis…
You spin.

---

## 🧠 How It Works

### 1️⃣ AI Option Generation
The backend calls **Groq LLM** to generate:
- 2–4 actionable choices
- Clear, distinct directions
- Short explanations

### 2️⃣ Controlled Randomization
The frontend:
- Displays options dynamically
- Animates a roulette-style spinner
- Randomly selects one option
- Reveals explanation after selection

### 3️⃣ User Isolation
Each user:
- Gets a unique cookie-based ID
- Sees only their own decisions
- No accounts required

Private. Simple. Stateless.

---

## 🏗 Architecture Overview

- **Backend**: Laravel API
- **AI Provider**: Groq (LLM)
- **Database**: SQLite (production-friendly for small instances)
- **Web Server**: Nginx + PHP-FPM
- **Process Manager**: Supervisor
- **Containerized**: Docker (amd64 compatible)
- **Deployment Target**: OCI Free Tier

Built intentionally minimal.
Built intentionally explainable.

---

## 🚀 Live Flow

1. User submits a decision question.
2. Backend calls Groq.
3. Options are returned.
4. UI animates wheel.
5. Selection happens.
6. Decision stored per-session.
7. User can reroll (limited times).

---

## 🔐 No Login Required

Session isolation is handled via:

- `rda_sid` cookie
- Per-session decision history
- No shared visibility

Other users never see your decisions.

---

## 🐳 Deployment

Fully Dockerized production image:

- Multi-stage build
- Optimized Composer install
- BOM-safe entrypoint
- SQLite auto-init
- Optional auto-migration
- Port 80 exposed directly

Runs on a small OCI instance without SSL.

---

## 🧩 Why This Project Exists

This is not just a toy.

It demonstrates:

- Clean service-layer architecture
- AI API integration
- Rate-limit handling
- Environment configuration
- Production Docker setup
- Nginx + FPM orchestration
- Supervisor configuration
- Stateful UI without authentication
- Session-level data isolation
- Real-world deployment to cloud infrastructure

It’s small.
But architecturally honest.

---

## 🎰 Philosophy

Randomness is underrated.

Sometimes:
- You already know your options.
- You’re just stuck choosing.
- You need motion, not more logic.

This tool creates structured randomness.

And that unlocks action.

---

## ⚠ Known Constraints

- No HTTPS (OCI free deployment)
- SQLite (not horizontally scalable)
- Groq rate limits apply
- Single-container architecture

Designed intentionally lightweight.

---

## 🧪 Health Check

GET /health


Returns:


{ "status": "OK" }


---

## 💡 Future Ideas

- Mood-based decision weighting
- Confidence scoring
- Probability bias control
- AI tone modes (rational / bold / chaotic)
- Analytics on decision patterns
- Mobile-optimized spinner physics

---

## 🎭 Final Thought

Some tools give answers.

This one gives momentum.

Spin wisely.
