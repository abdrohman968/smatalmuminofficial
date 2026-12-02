# Refactor V2 — Project Governance

## Project boundary

- Repository root: the parent directory containing `app/`, `public/`, `routes/`, `database/`, `tests/`, and `composer.json`.
- This folder: `refactor-v2.0/`, used only for refactor governance, task specs, references, and reports.
- Current authorized implementation scope: **LP-01 — public homepage only**.

## Non-negotiable rules

1. **Preserve behavior:** understand existing code and data flow before changing it. Do not rewrite a module to make it look cleaner.
2. **Small, reviewable changes:** one task and one implementation agent at a time. Prefer a small diff; LP-01 should normally touch no more than five source files.
3. **No scope expansion:** do not modify another menu/page, SPMB, CBT, portal, authentication, CMS, database, route, or shared public layout under LP-01.
4. **Compatibility:** preserve URLs, slugs, controller/view data contracts, roles, sessions, CSRF, SEO metadata, and existing CMS sources.
5. **Design consistency:** use repository tokens from `docs/design.md`; use `refactor-v2.0/docs/design.md` only for homepage-specific layout direction. Do not redefine global tokens as part of LP-01.
6. **Truthful content:** no invented numbers, achievements, testimonials, facilities, people, photos, schedules, or school claims. Use existing published/approved data only.
7. **Production safety:** work locally on a branch. No deploy, push, merge, live DB, production migration, or production data change.
8. **Security:** never expose `.env`, passwords, API keys, session material, personal student data, private uploads, SQL dumps, or logs.
9. **Evidence-based priorities:** do not label a visual preference as a critical bug. Attach file/selector/route/reproduction evidence to each finding.
10. **No hidden completion claims:** test statuses must be PASS, FAIL, or NOT RUN, with command or reason.

## Priority scale

- **P0 — Critical:** confirmed production security issue, data loss/corruption, or outage. Stop visual refactor and report immediately; do not make risky emergency edits without an explicit task.
- **P1 — High:** core user journey broken, severe functional/accessibility barrier, or broad regression with reproducible evidence.
- **P2 — Normal:** current task's UX, visual hierarchy, responsiveness, clarity, or maintainability improvement. LP-01 is P2 by default.
- **P3 — Low:** small polish or low-impact inconsistency that does not block the task.
- **P4 — Backlog:** speculative ideas, new features, or improvements outside the approved task.

Do not inflate priority to make a design preference sound urgent. A P0/P1 issue discovered during LP-01 must be recorded and escalated separately if it requires changing protected areas.

## Agent coordination

- Exactly one agent is IMPLEMENTER for a working tree/branch.
- Other agents can perform read-only review, test-plan review, or screenshot comparison.
- Do not ask two agents to edit the same files concurrently.
- The implementer must inspect the current diff before editing and before reporting completion.

## Definition of done

A task is complete only when its acceptance criteria, relevant tests, responsive review, diff review, remaining risks, and rollback notes are reported. A polished screenshot alone is not completion.
