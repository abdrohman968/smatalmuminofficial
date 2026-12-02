# Apply this governance patch to smatalmuminofficial

This archive is a **documentation/agent-governance patch only**. It does not contain or replace the application source.

## Destination

Extract/merge the archive into the existing repository root `smatalmuminofficial/` — the folder containing `app/`, `public/`, `routes/`, `database/`, `tests/`, and `composer.json`.

Do not extract it into `refactor-v2.0/` itself. The archive already contains the correct relative paths.

## Files added/updated

- `AGENTS.md` — new repository-level agent entry point.
- `.agents/skills/safe-audit/SKILL.md` — read-only audit skill.
- `.agents/skills/landing-page-refactor/SKILL.md` — LP-01 implementation skill.
- `refactor-v2.0/AGENTS.md` — subproject governance.
- `refactor-v2.0/README.md` — folder structure and usage.
- `refactor-v2.0/docs/design.md` — homepage-specific design direction; does not replace root `docs/design.md`.
- `refactor-v2.0/docs/ai-refactor/**` — start guide, priority matrix, project map, workflow, roadmap, references, and LP-01 task.
- Existing flat files in `refactor-v2.0/` become pointers or receive corrected paths.

## Important

1. Keep the existing application files and all unrelated documentation.
2. Root `docs/design.md` is preserved as the shared design-token baseline.
3. The root `AGENTS.md` and `.agents/skills/` are intentionally at repository root so coding agents discover them when the workspace is opened at `smatalmuminofficial/`. Detailed refactor documentation remains under `refactor-v2.0/`.
4. Review the diff before committing. Do not copy `.env`, `.git`, `vendor`, uploads, logs, or database dumps into this patch.
5. Open the AI agent workspace at the repository root, not only inside the `refactor-v2.0/` folder, so it can see the application source and agent skills together.
