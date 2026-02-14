<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Random Decision Assistant</title>
        <meta name="max-reroll" content="{{ (int) config('decision.max_reroll', 2) }}" />
        <meta name="max-prompt-chars" content="{{ (int) config('decision.groq.max_input_chars', 20000) }}" />
        <style>
            @import url("https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap");

            :root {
                color-scheme: light;
                --bg: #f4f6ff;
                --bg-2: #eef2ff;
                --ink: #0f172a;
                --muted: #5b6275;
                --accent: #6366f1;
                --accent-2: #f97316;
                --glass: rgba(255, 255, 255, 0.68);
                --glass-strong: rgba(255, 255, 255, 0.85);
                --glass-border: rgba(255, 255, 255, 0.6);
                --shadow: 0 22px 60px rgba(15, 23, 42, 0.18);
                --shadow-soft: 0 10px 24px rgba(15, 23, 42, 0.12);
            }

            * {
                box-sizing: border-box;
            }

            body {
                margin: 0;
                min-height: 100vh;
                font-family: "Manrope", sans-serif;
                color: var(--ink);
                background: radial-gradient(circle at top left, #ffffff 0%, var(--bg) 38%, var(--bg-2) 100%);
                overflow-x: hidden;
                position: relative;
            }

            body::before,
            body::after {
                content: "";
                position: fixed;
                width: 420px;
                height: 420px;
                border-radius: 50%;
                filter: blur(70px);
                opacity: 0.55;
                z-index: 0;
            }

            body::before {
                top: -160px;
                left: -120px;
                background: radial-gradient(circle, rgba(99, 102, 241, 0.6), transparent 70%);
            }

            body::after {
                bottom: -180px;
                right: -140px;
                background: radial-gradient(circle, rgba(249, 115, 22, 0.55), transparent 70%);
            }

            .page {
                max-width: 1140px;
                margin: 0 auto;
                padding: 36px 22px 70px;
                position: relative;
                z-index: 1;
                animation: fadeIn 0.7s ease;
            }

            @keyframes fadeIn {
                from {
                    opacity: 0;
                    transform: translateY(10px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }

            header {
                display: flex;
                flex-direction: column;
                gap: 8px;
                margin-bottom: 26px;
            }

            h1 {
                font-size: clamp(30px, 4vw, 44px);
                margin: 0;
                letter-spacing: -0.02em;
            }

            p.lead {
                margin: 0;
                color: var(--muted);
                max-width: 680px;
            }

            .grid {
                display: grid;
                grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr);
                gap: 22px;
            }

            .card {
                background: var(--glass);
                border: 1px solid var(--glass-border);
                border-radius: 20px;
                padding: 22px;
                box-shadow: var(--shadow);
                backdrop-filter: blur(16px);
                transition: transform 0.35s ease, box-shadow 0.35s ease;
            }

            .card:hover {
                transform: translateY(-2px);
                box-shadow: 0 26px 70px rgba(15, 23, 42, 0.2);
            }

            label {
                font-weight: 700;
                font-size: 12px;
                text-transform: uppercase;
                letter-spacing: 0.12em;
                color: var(--muted);
            }

            textarea {
                width: 100%;
                min-height: 140px;
                margin-top: 10px;
                border-radius: 16px;
                border: 1px solid rgba(148, 163, 184, 0.4);
                padding: 16px;
                font-size: 16px;
                resize: vertical;
                font-family: inherit;
                background: var(--glass-strong);
                box-shadow: inset 0 1px 2px rgba(15, 23, 42, 0.08);
                transition: border 0.2s ease, box-shadow 0.2s ease;
            }

            textarea:focus {
                outline: none;
                border-color: rgba(99, 102, 241, 0.6);
                box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.15);
            }

            .field-meta {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-top: 8px;
                font-size: 13px;
                color: var(--muted);
            }

            .controls {
                display: grid;
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 12px;
                margin-top: 16px;
            }

            select,
            button {
                width: 100%;
                border-radius: 14px;
                border: 1px solid rgba(148, 163, 184, 0.4);
                padding: 12px 14px;
                font-size: 15px;
                font-family: inherit;
                background: var(--glass-strong);
            }

            button {
                border: none;
                background: linear-gradient(135deg, rgba(99, 102, 241, 0.95), rgba(79, 70, 229, 0.95));
                color: #fff;
                cursor: pointer;
                box-shadow: 0 16px 28px rgba(79, 70, 229, 0.28);
                transition: transform 0.2s ease, box-shadow 0.2s ease, filter 0.2s ease;
            }

            button:hover:enabled {
                transform: translateY(-1px) scale(1.01);
                box-shadow: 0 18px 34px rgba(79, 70, 229, 0.35);
                filter: brightness(1.03);
            }

            button:disabled {
                opacity: 0.55;
                cursor: not-allowed;
                box-shadow: none;
            }

            .secondary {
                background: rgba(255, 255, 255, 0.6);
                color: var(--ink);
                border: 1px solid rgba(148, 163, 184, 0.4);
                box-shadow: none;
            }

            .options {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
                gap: 12px;
                margin-top: 18px;
            }

            .option-card {
                border: 1px solid rgba(148, 163, 184, 0.3);
                border-radius: 16px;
                padding: 14px;
                background: rgba(255, 255, 255, 0.78);
                box-shadow: var(--shadow-soft);
                opacity: 0;
                transform: translateY(10px) scale(0.98);
                transition: opacity 0.3s ease, transform 0.3s ease;
            }

            .option-card h4 {
                margin: 0 0 6px 0;
                font-size: 16px;
            }

            .option-card p {
                margin: 0;
                color: var(--muted);
                font-size: 14px;
            }

            .option-card.revealed {
                opacity: 1;
                transform: translateY(0) scale(1);
                animation: sparkle 0.45s ease;
            }

            @keyframes sparkle {
                0% {
                    box-shadow: 0 0 0 rgba(99, 102, 241, 0);
                }
                100% {
                    box-shadow: 0 14px 24px rgba(99, 102, 241, 0.2);
                }
            }

            .wheel-area {
                margin-top: 20px;
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 10px;
            }

            .wheel-frame {
                position: relative;
                width: min(360px, 80vw);
                aspect-ratio: 1 / 1;
                padding: 14px;
                border-radius: 50%;
                background: rgba(255, 255, 255, 0.6);
                border: 1px solid rgba(255, 255, 255, 0.7);
                box-shadow: 0 30px 70px rgba(15, 23, 42, 0.22);
                backdrop-filter: blur(18px);
                display: grid;
                place-items: center;
                animation: float 6s ease-in-out infinite;
            }

            @keyframes float {
                0%, 100% {
                    transform: translateY(0);
                }
                50% {
                    transform: translateY(-6px);
                }
            }

            #wheelCanvas {
                width: 100%;
                height: 100%;
                border-radius: 50%;
                background: radial-gradient(circle at 30% 30%, #ffffff 0%, #f1f5f9 40%, #e2e8f0 100%);
            }

            .wheel-pointer {
                position: absolute;
                top: -4px;
                left: 50%;
                transform: translateX(-50%);
                width: 0;
                height: 0;
                border-left: 16px solid transparent;
                border-right: 16px solid transparent;
                border-bottom: 30px solid rgba(249, 115, 22, 0.95);
                filter: drop-shadow(0 6px 10px rgba(0, 0, 0, 0.2));
                z-index: 2;
            }

            .wheel-center {
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                width: 60px;
                height: 60px;
                border-radius: 50%;
                background: radial-gradient(circle at 30% 30%, #2e2a55, #0f172a);
                color: #fff;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 12px;
                font-weight: 700;
                letter-spacing: 0.12em;
                text-transform: uppercase;
                z-index: 1;
                box-shadow: inset 0 2px 8px rgba(255, 255, 255, 0.2);
            }

            .chosen {
                margin-top: 18px;
                padding: 20px;
                border-radius: 18px;
                background: linear-gradient(135deg, rgba(99, 102, 241, 0.15), rgba(14, 165, 233, 0.12));
                border: 1px solid rgba(99, 102, 241, 0.35);
                box-shadow: 0 20px 40px rgba(99, 102, 241, 0.18);
                transform: translateY(8px);
                opacity: 0;
                transition: opacity 0.4s ease, transform 0.4s ease;
            }

            .chosen.visible {
                opacity: 1;
                transform: translateY(0);
            }

            .chosen h3 {
                margin: 0 0 8px 0;
                font-size: 20px;
            }

            .next-steps {
                margin-top: 14px;
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
                gap: 10px;
            }

            .next-step-btn {
                background: rgba(255, 255, 255, 0.75);
                color: var(--ink);
                border: 1px solid rgba(148, 163, 184, 0.4);
                box-shadow: 0 12px 24px rgba(15, 23, 42, 0.1);
                font-size: 13px;
            }

            .next-step-btn:hover:enabled {
                transform: translateY(-1px) scale(1.01);
                box-shadow: 0 16px 28px rgba(15, 23, 42, 0.15);
            }

            .spinner {
                display: none;
                align-items: center;
                gap: 12px;
                margin-top: 12px;
                padding: 10px 14px;
                border-radius: 14px;
                background: rgba(255, 255, 255, 0.6);
                border: 1px solid rgba(255, 255, 255, 0.7);
                backdrop-filter: blur(12px);
            }

            .spinner.active {
                display: inline-flex;
            }

            .spinner-ring {
                width: 28px;
                height: 28px;
                border: 3px solid rgba(148, 163, 184, 0.4);
                border-top-color: var(--accent-2);
                border-radius: 50%;
                animation: spin 0.8s linear infinite;
            }

            @keyframes spin {
                to {
                    transform: rotate(360deg);
                }
            }

            .status {
                margin-top: 12px;
                font-size: 13px;
                color: var(--muted);
                display: block;
            }

            .history {
                display: flex;
                flex-direction: column;
                gap: 10px;
                margin-top: 12px;
            }

            .history-item {
                border: 1px solid rgba(148, 163, 184, 0.3);
                border-radius: 16px;
                padding: 12px 14px;
                background: rgba(255, 255, 255, 0.7);
                box-shadow: var(--shadow-soft);
            }

            .history-item h4 {
                margin: 0 0 6px;
                font-size: 15px;
            }

            .history-item span {
                color: var(--muted);
                font-size: 13px;
            }

            @media (max-width: 960px) {
                .grid {
                    grid-template-columns: 1fr;
                }

                .controls {
                    grid-template-columns: 1fr;
                }

                .wheel-frame {
                    width: min(320px, 80vw);
                }
            }
        </style>
    </head>
    <body>
        <div class="page">
            <header>
                <h1>Random Decision Assistant</h1>
                <p class="lead">Generate fast options, spin the wheel, and get a clear next step.</p>
            </header>

            <div class="grid">
                <section class="card">
                    <label for="prompt">Your decision</label>
                    <textarea id="prompt" maxlength="{{ (int) config('decision.groq.max_input_chars', 20000) }}" placeholder="Example: Should I launch the beta this Friday or wait a week?"></textarea>
                    <div class="field-meta">
                        <span id="promptHint">Keep it concise for better results.</span>
                        <span id="promptCount">0 / 0</span>
                    </div>

                    <div class="controls">
                        <div>
                            <label for="optionCount">Options</label>
                            <select id="optionCount">
                                <option value="2">2</option>
                                <option value="3" selected>3</option>
                                <option value="4">4</option>
                            </select>
                        </div>
                        <div>
                            <label for="mode">Mode</label>
                            <select id="mode">
                                <option value="practical" selected>Practical</option>
                                <option value="fun">Fun</option>
                                <option value="safe">Safe</option>
                            </select>
                        </div>
                        <div>
                            <label>&nbsp;</label>
                            <button id="generateBtn">Generate</button>
                        </div>
                    </div>

                    <div id="options" class="options"></div>
                    <div class="wheel-area">
                        <div class="wheel-frame">
                            <div class="wheel-pointer"></div>
                            <canvas id="wheelCanvas" width="360" height="360" aria-label="Decision wheel"></canvas>
                            <div class="wheel-center">Spin</div>
                        </div>
                        <div class="spinner" id="spinnerFallback">
                            <div class="spinner-ring"></div>
                            <div id="spinnerText">Spinning...</div>
                        </div>
                    </div>
                    <div id="chosen" class="chosen" style="display:none;"></div>
                    <div id="nextSteps" class="next-steps" style="display:none;"></div>

                    <div class="controls" style="margin-top: 18px;">
                        <div>
                            <button id="rerollBtn" class="secondary" disabled>Reroll</button>
                        </div>
                        <div>
                            <span class="status" id="statusText"></span>
                            <span class="status" id="sourceText"></span>
                        </div>
                    </div>
                </section>

                <section class="card">
                    <label>Recent decisions</label>
                    <div id="history" class="history"></div>
                </section>
            </div>
        </div>
        <script>
            const apiBase = "/api/decisions";
            const maxReroll = parseInt(document.querySelector('meta[name="max-reroll"]').content, 10) || 2;
            const maxPromptChars =
                parseInt(document.querySelector('meta[name="max-prompt-chars"]').content, 10) || 20000;
            const state = {
                decisionId: null,
                options: [],
                chosen: null,
                rerollCount: 0,
                busy: false,
                pendingPrompt: null,
            };

            const promptEl = document.getElementById("prompt");
            const promptCountEl = document.getElementById("promptCount");
            const promptHintEl = document.getElementById("promptHint");
            const optionCountEl = document.getElementById("optionCount");
            const modeEl = document.getElementById("mode");
            const generateBtn = document.getElementById("generateBtn");
            const rerollBtn = document.getElementById("rerollBtn");
            const optionsEl = document.getElementById("options");
            const chosenEl = document.getElementById("chosen");
            const nextStepsEl = document.getElementById("nextSteps");
            const spinnerFallbackEl = document.getElementById("spinnerFallback");
            const spinnerTextEl = document.getElementById("spinnerText");
            const statusTextEl = document.getElementById("statusText");
            const sourceTextEl = document.getElementById("sourceText");
            const historyEl = document.getElementById("history");
            const wheelCanvas = document.getElementById("wheelCanvas");

            const wheel = {
                canvas: wheelCanvas,
                ctx: null,
                size: 0,
                rotation: 0,
                options: [],
                revealedCount: 0,
                supported: false,
            };

            const wheelColors = ["#e7e5ff", "#dbeafe", "#ffe4e6", "#fef3c7"];

            const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));
            const revealDelayMs = 120;

            const truncate = (text, max) => {
                if (!text) return "";
                return text.length > max ? `${text.slice(0, max - 3)}...` : text;
            };

            promptEl.maxLength = maxPromptChars;
            if (promptHintEl) {
                promptHintEl.textContent = `Max ${maxPromptChars} characters for reliable results.`;
            }

            const updatePromptCount = () => {
                if (!promptCountEl) return;
                promptCountEl.textContent = `${promptEl.value.length} / ${maxPromptChars}`;
            };

            updatePromptCount();
            promptEl.addEventListener("input", updatePromptCount);

            const initWheel = () => {
                if (!wheel.canvas || !wheel.canvas.getContext) {
                    wheel.supported = false;
                    return;
                }

                wheel.ctx = wheel.canvas.getContext("2d");
                wheel.supported = true;
                resizeWheel();
                window.addEventListener("resize", resizeWheel);
            };

            const resizeWheel = () => {
                if (!wheel.supported) return;
                const size = wheel.canvas.clientWidth;
                if (!size) return;
                const ratio = window.devicePixelRatio || 1;
                wheel.canvas.width = size * ratio;
                wheel.canvas.height = size * ratio;
                wheel.ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
                wheel.size = size;
                drawWheel();
            };

            const drawWheel = () => {
                if (!wheel.supported || !wheel.ctx || !wheel.size) return;
                const ctx = wheel.ctx;
                const size = wheel.size;
                const radius = size / 2;
                ctx.clearRect(0, 0, size, size);

                ctx.save();
                ctx.translate(radius, radius);

                const count = Math.max(wheel.options.length, 1);
                const slice = (2 * Math.PI) / count;

                for (let i = 0; i < count; i++) {
                    const start = wheel.rotation + i * slice;
                    const end = start + slice;

                    ctx.beginPath();
                    ctx.moveTo(0, 0);
                    ctx.arc(0, 0, radius - 6, start, end);
                    ctx.closePath();
                    ctx.fillStyle = i < wheel.revealedCount ? wheelColors[i % wheelColors.length] : "#f1ebe4";
                    ctx.fill();
                    ctx.strokeStyle = "#eadfd4";
                    ctx.lineWidth = 2;
                    ctx.stroke();

                    if (i < wheel.revealedCount && wheel.options[i]) {
                        const label = truncate(wheel.options[i].label || "", 18);
                        const mid = start + slice / 2;
                        ctx.save();
                        ctx.rotate(mid);
                        ctx.translate(radius * 0.62, 0);
                        ctx.rotate(Math.PI / 2);
                        ctx.fillStyle = "#0f172a";
                        ctx.font = "600 14px 'Manrope', sans-serif";
                        ctx.textAlign = "center";
                        ctx.textBaseline = "middle";
                        ctx.fillText(label, 0, 0);
                        ctx.restore();
                    }
                }

                const highlight = ctx.createRadialGradient(
                    -radius * 0.35,
                    -radius * 0.35,
                    radius * 0.1,
                    0,
                    0,
                    radius
                );
                highlight.addColorStop(0, "rgba(255, 255, 255, 0.6)");
                highlight.addColorStop(0.6, "rgba(255, 255, 255, 0.15)");
                highlight.addColorStop(1, "rgba(255, 255, 255, 0)");
                ctx.fillStyle = highlight;
                ctx.fillRect(-radius, -radius, radius * 2, radius * 2);

                ctx.beginPath();
                ctx.arc(0, 0, radius - 4, 0, Math.PI * 2);
                ctx.strokeStyle = "rgba(255, 255, 255, 0.55)";
                ctx.lineWidth = 3;
                ctx.stroke();

                ctx.restore();
            };

            const resetWheel = (options) => {
                wheel.options = options || [];
                wheel.rotation = 0;
                wheel.revealedCount = 0;
                drawWheel();
            };

            const revealOptions = async () => {
                const cards = Array.from(optionsEl.querySelectorAll(".option-card"));
                for (let i = 0; i < cards.length; i++) {
                    cards[i].classList.add("revealed");
                    wheel.revealedCount = i + 1;
                    drawWheel();
                    await sleep(revealDelayMs);
                }
            };

            const animateSpin = (start, end, duration) =>
                new Promise((resolve) => {
                    const startTime = performance.now();
                    const step = (now) => {
                        const progress = Math.min((now - startTime) / duration, 1);
                        const eased = 1 - Math.pow(1 - progress, 3);
                        wheel.rotation = start + (end - start) * eased;
                        drawWheel();
                        if (progress < 1) {
                            requestAnimationFrame(step);
                        } else {
                            resolve();
                        }
                    };
                    requestAnimationFrame(step);
                });

            const spinToIndex = async (index) => {
                if (!wheel.supported || wheel.options.length === 0) {
                    return;
                }
                const slice = (2 * Math.PI) / wheel.options.length;
                const base = -Math.PI / 2 - (index + 0.5) * slice;
                let target = base + 2 * Math.PI * 4;
                if (target <= wheel.rotation) {
                    const extraTurns = Math.ceil((wheel.rotation - target) / (2 * Math.PI) + 1);
                    target += extraTurns * 2 * Math.PI;
                }
                await animateSpin(wheel.rotation, target, 2600);
            };

            const renderOptions = (options) => {
                optionsEl.innerHTML = "";
                options.forEach((option) => {
                    const card = document.createElement("div");
                    card.className = "option-card";
                    card.innerHTML = `
                        <h4>${option.label}</h4>
                        <p>${option.rationale}</p>
                    `;
                    optionsEl.appendChild(card);
                });
            };

            const renderNextSteps = (options) => {
                if (!nextStepsEl) return;
                nextStepsEl.innerHTML = "";
                if (!options || options.length === 0) {
                    nextStepsEl.style.display = "none";
                    return;
                }

                options.forEach((option) => {
                    if (!option || !option.next_step) {
                        return;
                    }
                    const button = document.createElement("button");
                    button.type = "button";
                    button.className = "next-step-btn";
                    button.textContent = `Try: ${option.label}`;
                    button.title = option.next_step;
                    button.addEventListener("click", () => useNextStep(option));
                    nextStepsEl.appendChild(button);
                });

                nextStepsEl.style.display = nextStepsEl.children.length ? "grid" : "none";
            };

            const renderChosen = (option) => {
                if (!option) {
                    chosenEl.style.display = "none";
                    chosenEl.innerHTML = "";
                    chosenEl.classList.remove("visible");
                    if (nextStepsEl) {
                        nextStepsEl.style.display = "none";
                        nextStepsEl.innerHTML = "";
                    }
                    return;
                }
                chosenEl.style.display = "block";
                chosenEl.innerHTML = `
                    <h3>Chosen: ${option.label}</h3>
                    <p>${option.rationale}</p>
                    <p><strong>Next step:</strong> ${option.next_step}</p>
                `;
                chosenEl.classList.add("visible");
                renderNextSteps(state.options);
            };

            const setFallbackSpinner = (active, text = "Spinning...") => {
                if (!spinnerFallbackEl) return;
                spinnerTextEl.textContent = text;
                spinnerFallbackEl.classList.toggle("active", active);
            };

            const buildNextPrompt = (option) => {
                if (!option || !option.next_step) return "";
                const base = option.next_step.trim();
                if (base.length === 0) return "";
                if (base.endsWith("?")) {
                    return base;
                }
                const cleaned = base.replace(/\.$/, "");
                return `What should I do next after: ${cleaned}?`;
            };

            const setStatus = (text) => {
                statusTextEl.textContent = text || "";
            };

            const setSource = (source, reason) => {
                if (!source) {
                    sourceTextEl.textContent = "";
                    return;
                }
                const label = source === "groq" ? "Groq" : "Fallback";
                const suffix = reason ? ` (${reason})` : "";
                sourceTextEl.textContent = `Source: ${label}${suffix}`;
            };

            const setRerollEnabled = (enabled) => {
                rerollBtn.disabled = !enabled;
            };

            const extractDecision = (payload) => (payload && payload.decision ? payload.decision : null);

            const updateStateFromPayload = (payload) => {
                const decision = extractDecision(payload);
                if (!decision) {
                    return;
                }
                state.decisionId = decision.id;
                state.options = payload.options || [];
                state.chosen = payload.chosen_option || null;
                state.rerollCount = decision.reroll_count || 0;
                setRerollEnabled(state.decisionId && state.rerollCount < maxReroll);

                if (payload.generation && payload.generation.source) {
                    setSource(payload.generation.source, payload.generation.reason);
                }
            };

            const fetchHistory = async () => {
                try {
                    const response = await fetch(apiBase);
                    const data = await response.json();
                    const items = data.decisions || [];
                    historyEl.innerHTML = "";
                    if (items.length === 0) {
                        historyEl.innerHTML = "<span>No decisions yet.</span>";
                        return;
                    }
                    items.forEach((item) => {
                        const record = item.decision ? item.decision : item;
                        const chosenLabel = record.chosen_option_label || record.chosen_option_id || "---";
                        const entry = document.createElement("div");
                        entry.className = "history-item";
                        entry.innerHTML = `
                            <h4>${record.prompt_text || "Untitled decision"}</h4>
                            <span>Status: ${record.status || "---"} | Chosen: ${chosenLabel}</span>
                        `;
                        historyEl.appendChild(entry);
                    });
                } catch (error) {
                    historyEl.innerHTML = "<span>Could not load history.</span>";
                }
            };

            const requestDecision = async (endpoint, body = null) => {
                const response = await fetch(endpoint, {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: body ? JSON.stringify(body) : null,
                });
                const payload = await response.json();
                if (!response.ok) {
                    throw new Error(payload?.error?.message || "Request failed.");
                }
                return payload;
            };

            const useNextStep = (option) => {
                const nextPrompt = buildNextPrompt(option);
                if (!nextPrompt) {
                    return;
                }

                if (state.busy) {
                    state.pendingPrompt = nextPrompt;
                    setStatus("Queued next step...");
                    return;
                }

                promptEl.value = nextPrompt;
                updatePromptCount();
                window.scrollTo({ top: 0, behavior: "smooth" });
                generateDecision();
            };

            const spinToChosen = async (chosenId) => {
                if (!chosenId) {
                    return;
                }
                const index = state.options.findIndex((option) => option.id === chosenId);
                if (index < 0) {
                    return;
                }
                if (!wheel.supported) {
                    setFallbackSpinner(true, "Spinning...");
                    await sleep(700);
                    setFallbackSpinner(false);
                    return;
                }
                await spinToIndex(index);
            };

            const generateDecision = async () => {
                const prompt = promptEl.value.trim();
                if (state.busy) {
                    return;
                }
                if (!prompt) {
                    setStatus("Please enter a decision prompt.");
                    return;
                }
                if (prompt.length > maxPromptChars) {
                    setStatus(`Prompt is too long (max ${maxPromptChars} characters).`);
                    return;
                }

                state.busy = true;
                generateBtn.disabled = true;
                rerollBtn.disabled = true;
                setStatus("Generating options...");
                renderChosen(null);
                setFallbackSpinner(true, "Generating...");
                setSource(null);

                try {
                    const payload = await requestDecision(apiBase, {
                        prompt_text: prompt,
                        option_count: parseInt(optionCountEl.value, 10),
                        mode: modeEl.value,
                    });

                    updateStateFromPayload(payload);
                    renderOptions(state.options);
                    resetWheel(state.options);

                    const pickPromise = requestDecision(`${apiBase}/${state.decisionId}/pick`);

                    setStatus("Revealing options...");
                    await revealOptions();

                    setStatus("Waiting for pick...");
                    const pickPayload = await pickPromise;
                    updateStateFromPayload(pickPayload);

                    setStatus("Spinning...");
                    setFallbackSpinner(false);
                    await spinToChosen(state.chosen?.id);
                    renderChosen(state.chosen);
                    setStatus("Decision picked.");
                } catch (error) {
                    setStatus(error.message || "Unable to generate options.");
                } finally {
                    state.busy = false;
                    generateBtn.disabled = false;
                    fetchHistory();

                    if (state.pendingPrompt) {
                        const queued = state.pendingPrompt;
                        state.pendingPrompt = null;
                        promptEl.value = queued;
                        updatePromptCount();
                        generateDecision();
                    }
                }
            };

            const rerollDecision = async () => {
                if (!state.decisionId || state.busy) {
                    return;
                }

                state.busy = true;
                rerollBtn.disabled = true;
                setStatus("Rerolling...");
                setFallbackSpinner(true, "Rerolling...");

                try {
                    const payload = await requestDecision(`${apiBase}/${state.decisionId}/reroll`);
                    updateStateFromPayload(payload);
                    await spinToChosen(state.chosen?.id);
                    renderChosen(state.chosen);
                    setStatus("Rerolled.");
                } catch (error) {
                    setStatus(error.message || "Unable to reroll.");
                } finally {
                    state.busy = false;
                    setFallbackSpinner(false);
                    setRerollEnabled(state.decisionId && state.rerollCount < maxReroll);
                    fetchHistory();
                }
            };

            generateBtn.addEventListener("click", generateDecision);
            rerollBtn.addEventListener("click", rerollDecision);

            initWheel();
            fetchHistory();
        </script>
    </body>
</html>
