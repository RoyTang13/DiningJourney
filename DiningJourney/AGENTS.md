# DiningJourney repository instructions

Read and follow [docs/followup/AGENTS.md](docs/followup/AGENTS.md) before working in this repository. The current task register and handover are [docs/followup/TASKS.md](docs/followup/TASKS.md) and [docs/followup/handover.md](docs/followup/handover.md). Maintain them at meaningful checkpoints.

## Daily work shortcuts: `start` and `continue`

When the user's message is exactly `start`, ignoring capitalization and surrounding whitespace, treat it as a request to begin or continue implementation work in this repository for the current session. Other explicit user instructions take precedence; do not interpret the word as this shortcut when it appears as part of another request.

When the user's message is exactly `continue`, ignoring capitalization and surrounding whitespace, resume the current or most recently started repository task from the latest conversation and follow-up records. Apply the same inspection, implementation, verification, status updates and safety boundaries below. If that task is complete or blocked, use the task register to select the next actionable item as described in step 2. If there is an active non-shortcut request, continue that request instead; explicit user instructions take precedence.

1. Read the follow-up instructions, personal task list, overall task register and handover. Check `git status`, inspect relevant code, tests and diagram workflows, and preserve existing uncommitted work.
2. Choose the next actionable item from the personal `docs/followup/TASKS.md`, starting with its current task and considering priority, dependencies and the latest verified progress. If that item is blocked, continue a related actionable item in the user's assigned work and explain the blocker. Respect the teammate's ownership and coordinate shared interfaces as recorded in the overall register.
3. Tell the user which task and scope you are starting, then implement a useful, coherent piece of work without waiting for another prompt. Follow applicable project instructions and skills, reuse existing components, and run appropriate focused tests and checks. Do not invent unresolved product decisions or claim an unverified branch works.
4. At meaningful checkpoints, update `docs/followup/TASKS.md`, `docs/followup/OVERALL_TASKS.md` and `docs/followup/handover.md` with the actual progress, date in Asia/Kuala_Lumpur, tests and outcomes, blockers, remaining work and next action. Mark a task complete only when its acceptance criteria and applicable verification have passed.
5. Report what was done and verified, along with failures and remaining work. If a decision or action requires permission, stop only the dependent part and continue safe, independent work where possible. This shortcut does not authorize destructive operations, deployment, commits, messages to other people, or changes beyond the task's normal scope.

These are chat shortcuts, not scheduled jobs: they run only when the user sends `start` or `continue` in a session where these repository instructions are available.
