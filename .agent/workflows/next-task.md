---
description: Do the next NIX eCommerce task (backend or frontend track) following the project workflow
---

1. Read `agents/AGENT_INSTRUCTIONS.md` completely and follow it.
2. Read `docs/README.md` and the last 5 entries of `docs/PROGRESS_LOG.md`.
3. Ask the user which track if not given: backend (`docs/BACKEND_DEVELOPMENT.md`) or frontend (`docs/FRONTEND_DEVELOPMENT.md`).
4. In that track's tracker, resume any `IN_PROGRESS` task; otherwise pick the first `TODO` task whose dependencies are all `DONE`.
5. Read the role file (`agents/BACKEND_AGENT.md` or `agents/FRONTEND_AGENT.md`).
6. Set the task to `IN_PROGRESS` with today's date and your agent name.
7. Implement the task exactly as described in its section.
8. Verify: `php artisan test`, `vendor/bin/pint --dirty`, `npm run build`, and every acceptance criterion.
9. Tick the acceptance boxes, set the status (`DONE` / `IN_PROGRESS` / `BLOCKED`), append a PROGRESS_LOG entry using the template.
10. Report to the user in Bangla: task id, status, how to test, next task id.
