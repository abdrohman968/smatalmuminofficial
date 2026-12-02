---
name: safe-audit
description: Read-only audit of the active smatalmuminofficial repository. Use before proposing changes when the user asks for analysis, bug discovery, or a baseline review.
---

# Safe Audit Skill

## Goal
Produce a short, evidence-based audit without modifying the working tree, database, or deployment.

## Procedure
1. Read root `AGENTS.md`, then `refactor-v2.0/AGENTS.md` and `refactor-v2.0/docs/ai-refactor/00-START-HERE.md`.
2. Resolve repository root by locating `composer.json`, `app/`, `routes/`, and `public/`. Treat `refactor-v2.0/` as a subfolder.
3. Run read-only preflight: `git status --short`, branch, `git diff --stat`, and inspect current diff. Do not reset, stash, checkout, or overwrite files.
4. Inspect only source files relevant to the user's requested task. Trace route → controller → service/repository (if relevant) → view → CSS/JS.
5. For each finding record: priority P0–P4, evidence path/line/selector/route, reproduction, impact, recommended correction, and whether it is in scope.
6. Separate confirmed bug/error from design preference, technical debt, and unverified suspicion.
7. Provide at most 10 material findings and a small ordered task plan.

## Forbidden
- Do not edit or generate application code.
- Do not run migrations, seeders, destructive commands, or production requests.
- Do not print `.env`, credentials, personal data, private uploads, SQL dumps, or log contents containing sensitive data.
- Do not claim runtime/browser/load tests were performed unless actually run.

## Output
Use `refactor-v2.0/docs/ai-refactor/04-WORKFLOW-AND-OUTPUT.md`, but explicitly mark implementation as NOT RUN because this skill is read-only.
