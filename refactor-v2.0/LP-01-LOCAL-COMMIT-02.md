# TASK: LP-01-LOCAL-COMMIT-02
## RE-PLAN AND CONTROLLED LOCAL COMMITS

The previous commit task stopped before staging because the Git history changed.

The current repository state must be re-evaluated.

Previously reported state:
- HEAD: 71dcda5
- CSRF import already included in HEAD.
- LP-01 redesign remains uncommitted.
- Shared header responsive fix remains uncommitted.
- LP-01 and header changes are mixed in public/assets/css/site.css.
- stash@{0} is preserved and must remain untouched.

IMPORTANT: Verify the actual current Git state before proceeding. Do not assume the previous report is still current.

## 1. PRE-COMMIT VERIFICATION

Inspect:

- git status --short
- git branch --show-current
- git log -5 --oneline
- git diff --name-status
- git diff --stat
- git diff
- git stash list
- Relevant untracked files.

Verify the CSRF import is already part of HEAD.

Do not create another CSRF commit.

Identify all unrelated modifications and exclude them.

## 2. REVISED COMMIT PLAN

Commit 1:
feat(home): implement modern Islamic editorial homepage

Expected content:
- app/Views/site/home.php
- Only LP-01-related CSS hunks from public/assets/css/site.css (.page-home section).

Commit 2:
fix(public): prevent mobile header overflow

Expected content:
- Only shared header responsive CSS hunks from public/assets/css/site.css.
- Specifically the `.site-brand` responsive declarations.

Commit 3:
docs(refactor): record LP-01 release evidence

Expected content:
- Relevant LP-01 implementation report.
- LP-01 QA report.
- Shared header responsive report.
- Relevant integration/release review reports.
- Relevant screenshots and task documentation, after checking their contents.

Do not automatically include every untracked file.

Explicitly exclude:
- docs/ACCOUNTS.md
- Unrelated admin/question/repository/test changes.
- StudentExamController.php.
- layouts/student.php.
- Unrelated PWA commits or files.
- Any unrelated stash contents.
- Any unclassified changes.

## 3. PARTIAL STAGING REQUIREMENT

The CSS file contains changes from multiple workstreams.

You MUST separate the hunks.

Use:
- `git add -p`, or
- carefully constructed cached patches using `git apply --cached`.

Before each commit:
1. Inspect `git diff --cached`.
2. Verify only intended files and hunks are staged.
3. Verify no unrelated changes are staged.
4. Stop if hunk separation cannot be performed safely.

Never use `git add .` or `git add -A`.

## 4. COMMIT EXECUTION

Existing authorization covers local commits only.

Execute the three commits separately after verifying each staging area.

After each commit:
- Record commit hash.
- Run git show --stat --oneline HEAD.
- Inspect commit content.
- Verify remaining changes are preserved.
- Confirm the stash is untouched.

If the actual repository state differs materially from the expected state, STOP and report before staging.

## 5. GIT SAFETY

Prohibited:
- git reset --hard
- git clean
- git checkout
- git restore
- git stash pop
- git stash drop
- history rewriting
- rebase
- force push
- push
- merge
- deploy

Do not overwrite any pre-existing local work.

## 6. OUTPUT

Create:

`refactor-v2.0/reports/LP-01-LOCAL-COMMIT-REPORT.md`

Include:
- Actual starting HEAD.
- Three commit hashes, if all succeed.
- Exact files and hunks in each commit.
- Excluded changes.
- Stash status.
- Final working tree status.
- Any incomplete operation or blocker.

## 7. STOP CONDITION

Local commits only.

No push, merge, deployment, or additional source changes.

Stop after commit verification.