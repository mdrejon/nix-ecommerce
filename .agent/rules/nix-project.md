---
trigger: always_on
---

<!-- NIX-PROJECT-RULES:START -->
# NIX eCommerce — project rules for AI agents (read before doing anything)

**STOP. Before writing any code, read `agents/AGENT_INSTRUCTIONS.md` and follow its workflow exactly.**

Quick summary (the full rules are in that file):
1. Read `agents/AGENT_INSTRUCTIONS.md`, `docs/README.md`, the last 5 entries of `docs/PROGRESS_LOG.md`,
   and the tracker at the top of `docs/BACKEND_DEVELOPMENT.md` (tasks `B-xx`) or
   `docs/FRONTEND_DEVELOPMENT.md` (tasks `F-xx`). Backend work: also `agents/BACKEND_AGENT.md` and `docs/DATABASE_STRUCTURE.md` (the only schema authority);
   frontend work: also `agents/FRONTEND_AGENT.md`.
2. Work on exactly one task. Only start it when all its dependencies are `DONE`.
3. Set the task to `IN_PROGRESS` in the tracker before coding; follow the task's steps and acceptance criteria.
4. Verify (`php artisan test`, `vendor/bin/pint --dirty`, `npm run build`).
5. Mark `DONE` only when everything passes, tick the acceptance boxes, and append an entry to `docs/PROGRESS_LOG.md`.
6. The static design folders `frontend/` and `backend/` were removed in F-40 (view them with `git show 7459694:<path>`). Never change the locked decisions in
   `agents/AGENT_INSTRUCTIONS.md` §5 without the user's approval.
7. Reply to the user in Bangla unless asked otherwise; code and docs stay in English.
<!-- NIX-PROJECT-RULES:END -->

