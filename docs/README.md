# NIX eCommerce — Documentation Index

| Document | What it is |
|---|---|
| [../agents/AGENT_INSTRUCTIONS.md](../agents/AGENT_INSTRUCTIONS.md) | **Rules every AI agent must follow** (workflow, status updates, locked decisions) |
| [../agents/BACKEND_AGENT.md](../agents/BACKEND_AGENT.md) | Extra rules for backend tasks (`B-xx`) |
| [../agents/FRONTEND_AGENT.md](../agents/FRONTEND_AGENT.md) | Extra rules + HTML→Vue procedure for frontend tasks (`F-xx`) |
| [DATABASE_STRUCTURE.md](DATABASE_STRUCTURE.md) | **Complete database structure** — all tables, columns, FKs, relationships, ER diagrams, joins, enums, settings keys, JSON shapes, seed order |
| [BACKEND_DEVELOPMENT.md](BACKEND_DEVELOPMENT.md) | Backend plan + tracker: architecture, module system, business rules, tasks B-00…B-49 |
| [FRONTEND_DEVELOPMENT.md](FRONTEND_DEVELOPMENT.md) | Frontend plan + tracker: two Vue apps, asset loading, page mapping, tasks F-00…F-40 |
| [PROGRESS_LOG.md](PROGRESS_LOG.md) | Append-only log of every work session |
| [DOCS_INSTRUCTION.md](DOCS_INSTRUCTION.md) | Documentation agent (standby): generates user guide, user flows, use cases, backend flows in English + Bangla into `docs/user-guide/` |

## Project in one paragraph
One Laravel 13 application with **two Vue 3 apps** connected through Inertia.js:
the **Storefront** (`resources/js/storefront`, design from `frontend/`) and the **Panel**
(`resources/js/panel`, Admin + Vendor, design from `backend/admin` and `backend/vendor`).
Optional features (Blog, Ticket, Inventory, Refund, payment gateways …) are **modules** in
`modules/<Name>/`, each with its own migrations, routes, Vue pages and CSS that loads only on its pages.
The original static HTML design folders `frontend/` and `backend/` were removed in F-40 (2026-11-30);
read them from git history if needed: `git show 7459694:<path>`.

## Order of work
Backend and frontend run as two tracks. A frontend task starts only when its backend dependencies are `DONE`.
Recommended rhythm:
1. Backend Phase 0 (B-00 … B-09) and Frontend Phase 0–2 (F-00 … F-06) — foundation.
2. Then alternate: finish a backend feature (e.g. B-13 products) → build its pages (F-20).
3. Optional modules (B-44+ / F-38) only when you decide you need them.

---

## কীভাবে AI এজেন্টকে কাজ দেবেন (Bangla quick guide)

যেকোনো টুলে (Antigravity, Claude Code, Cursor, Windsurf, Cline/Roo + DeepSeek, OpenCode, Copilot …)
নিচের মতো লিখলেই হবে। এজেন্ট নিজে থেকে `agents/AGENT_INSTRUCTIONS.md` পড়ে, ট্র্যাকার দেখে, কাজ শেষে
স্ট্যাটাস `DONE` করে এবং `docs/PROGRESS_LOG.md`-এ লগ লিখবে।

**নির্দিষ্ট টাস্ক করাতে:**
```
Read agents/AGENT_INSTRUCTIONS.md first, then do task B-13 from docs/BACKEND_DEVELOPMENT.md.
Follow the workflow exactly and update the tracker and PROGRESS_LOG when finished.
```

**পরের টাস্ক নিজে বেছে নিতে (backend track):**
```
Read agents/AGENT_INSTRUCTIONS.md. Continue the backend track: pick the next TODO task in
docs/BACKEND_DEVELOPMENT.md whose dependencies are DONE, implement it, verify, and update progress.
```

**Frontend track:**
```
Read agents/AGENT_INSTRUCTIONS.md. Continue the frontend track: pick the next TODO task in
docs/FRONTEND_DEVELOPMENT.md whose dependencies (including B-xx) are DONE, implement it, verify, update progress.
```

**অর্ধেক কাজ থেমে গেলে:**
```
Read agents/AGENT_INSTRUCTIONS.md and the last PROGRESS_LOG entry, then resume the IN_PROGRESS task.
```

**নির্দিষ্ট মডিউল ধরে কাজ করাতে (ব্যাকএন্ড মডিউল অনুযায়ী ভাগ করা — BACKEND_DEVELOPMENT §2.3):**
```
Read agents/AGENT_INSTRUCTIONS.md. Work on the Inventory module: do the lowest-numbered ready task of that
module in docs/BACKEND_DEVELOPMENT.md, verify, and update progress.
```

**ইউজার ডকুমেন্টেশন বানাতে (যখন দরকার হবে):**
```
Read agents/AGENT_INSTRUCTIONS.md and docs/DOCS_INSTRUCTION.md. Generate the English and Bangla user docs
for module CORE-CATALOG following the template exactly. Do not change any code.
```

**অবস্থা জানতে:**
```
Read docs/BACKEND_DEVELOPMENT.md and docs/FRONTEND_DEVELOPMENT.md trackers and docs/PROGRESS_LOG.md,
and tell me which tasks are DONE, IN_PROGRESS, BLOCKED and what is next. Do not change any code.
```

টিপস
- এক সেশনে একটা টাস্ক — ছোট/দুর্বল মডেলে (ফ্রি টুল) এটা খুব জরুরি।
- প্রতিটা টাস্ক শেষে নিজে একবার ব্রাউজারে দেখে নিন, তারপর git commit করুন (`B-13: products CRUD`).
- কোনো সিদ্ধান্ত বদলাতে চাইলে (যেমন অন্য প্যাকেজ) আগে এজেন্টকে বলুন `docs` আপডেট করতে, তারপর কোড।
