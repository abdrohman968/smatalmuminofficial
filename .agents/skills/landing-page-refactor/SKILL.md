---
name: landing-page-refactor
description: Implement the approved LP-01 homepage-only refactor for smatalmuminofficial while preserving shared layout, routes, data contracts, and all other modules.
---

# Landing Page Refactor Skill

## Required context
Read, in order:
1. Root `AGENTS.md`.
2. `refactor-v2.0/AGENTS.md`.
3. `refactor-v2.0/docs/ai-refactor/00-START-HERE.md`.
4. Root `docs/design.md` and `refactor-v2.0/docs/design.md`.
5. `refactor-v2.0/docs/ai-refactor/tasks/LP-01-LANDING-PAGE.md`.
6. `refactor-v2.0/docs/ai-refactor/06-REFERENCES.md`.

## Procedure
1. Confirm the assigned role is IMPLEMENTER and no other agent is editing the same working tree.
2. From repository root, inspect branch, `git status --short`, active diff, homepage route, `HomeController`, home view, shared layout, shared CSS/JS, and available media assets. Do not read secrets.
3. Record baseline and identify no more than 10 evidenced issues. Distinguish P0/P1 defects from P2 visual improvements.
4. Write a plan of no more than five implementation steps and list the files to be changed. Default maximum: five source files.
5. Implement only `/`. Prefer `app/Views/site/home.php` and `.page-home`-scoped rules in `public/assets/css/site.css`. Touch controller or JavaScript only with demonstrated need.
6. Preserve variables and data sources from `HomeController` and `SiteController::sharedData()`. Keep SPMB CTA dynamic. Use existing, approved school images only.
7. Keep `app/Views/layouts/public.php`, routes, CMS, SPMB, CBT, auth, database, and non-home pages untouched.
8. Verify changed PHP with `php -l`, run `php vendor/bin/phpunit` only after confirming PHPUnit is configured for `smatalmuminofficial_test`, run `git diff --check`, and smoke-check links/assets plus responsive states when tools are available.
9. Review `git diff --name-only` and prove the diff is homepage-scoped. If a protected dependency must change, STOP and report instead.
10. Deliver the required report with PASS/FAIL/NOT RUN evidence, screenshots if available, risks, and rollback. Never deploy, push, or merge.

## Design guardrails
- Follow the Modern Islamic Editorial direction in `refactor-v2.0/docs/design.md`.
- Use no more than two references and only those already documented.
- Avoid generic AI styling: oversized gradients, glow, glassmorphism, blobs, repeated bento cards, ornamental badges, pseudo-code labels, generic stock/AI school photos, and unnecessary animation.
- Keep CSS changes under `.page-home`; no global token or selector changes.
- Respect keyboard access, visible focus, contrast, image alt text, reduced motion, and mobile touch target size.

## Stop conditions
Stop without expanding scope if implementation requires changing shared public layout markup, routes, database/schema, session/auth/roles/CSRF, CMS contracts, SPMB, CBT, portal, or production data. Escalate with evidence and a separate task proposal.
