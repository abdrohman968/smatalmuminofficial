# Repository Instructions — smatalmuminofficial

This is the repository root for the active SMA Terpadu Al-Mu'min website application. The application source lives beside this file in folders such as `app/`, `public/`, `routes/`, `database/`, and `tests/`.

`refactor-v2.0/` is a **workstream/documentation subfolder**, not the application root and not a second application. Resolve application paths from this repository root, never from inside `refactor-v2.0/`.

For any task under Refactor V2:
1. Read `refactor-v2.0/AGENTS.md`.
2. Read `refactor-v2.0/docs/ai-refactor/00-START-HERE.md`.
3. Read only the task document and skill required by the current task.
4. Treat `docs/design.md` at repository root as the existing shared design-token baseline. For the public homepage, also apply the scoped direction in `refactor-v2.0/docs/design.md`.

Release order (set by user; recorded in commit `709d77a`, 2026-12-08): **Lokal -> Commit, Push -> Deploy ke Production**.
Production target is https://smatalmuminofficial.my.id/. Panel/server credentials are kept
outside this repository in the local memory file
`C:\Users\SPC STYLE 5\.config\kilo\memory\smatalmuminofficial-production.md`; this repo is
public, so never write those credentials into any tracked file, report, or package.

Global safeguards:
- The app is used locally and is deployed. Default to read-only inspection unless the user explicitly assigns an implementation task.
- Inspect `git status --short`, current branch, and diffs before editing. Never discard, reset, stash, or overwrite user changes.
- Do not deploy, push, merge, run production migrations, or modify production data unless explicitly requested in a separate task.
- Never print, copy, commit, or include `.env`, credentials, private uploads, database dumps, logs, or Git internals in generated packages or reports.
- Preserve existing PHP/MVC architecture, routes, sessions, authorization, database contracts, and working features. No blind rewrite or new framework/dependency.
- Use one implementer per working tree. Other agents must review read-only until the implementer finishes.
- Report evidence and test results honestly as PASS, FAIL, or NOT RUN. Do not claim browser, integration, or production verification that was not performed.
