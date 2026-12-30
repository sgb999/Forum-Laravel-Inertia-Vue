# Pull request policy

Enforced by the `pr-policy` check (`.github/workflows/pr-policy.yml`).

## Rules

1. **Every PR links an issue.** Put `Closes #N` or `Refs #N` in the PR description.
2. **Branch names** are `feature/{issue_id}` (new features), `dependabot/{issue_id}` (Dependabot/dependency updates), or `hotfix/{issue_id}` (hotfixes). `{issue_id}` must equal the linked issue number, e.g. `feature/123` with `Closes #123`.
3. **`feature/*` and `dependabot/*` PRs target `staging`.**
4. **`hotfix/*` PRs target `staging`**, unless it is a genuine production incident: then they may target `master` and must carry the `production-incident` label.
5. **PR titles** are exactly the branch name, e.g. `feature/123`, `dependabot/181`, or `hotfix/45`.
6. **Back-merge:** a hotfix merged into `master` must be merged back into `staging` straight away so the branches do not diverge. This is a manual step (open a `staging` <- `master` PR); automation is optional.

Release and sync PRs from this repo's own `staging` or `master` are exempt from rules 1-5: the `staging` -> `master` release, the `master` -> `staging` back-merge, and `staging` -> `feature/N` updates.

Automated Dependabot PRs authored by `dependabot[bot]` from this repository on a generated `dependabot/<ecosystem>/...` branch are exempt from the linked-issue, branch-name and exact-title rules (rules 1, 2 and 5), because Dependabot cannot link an issue. They must still target `staging`. Ordinary contributors or bots using the `dependabot/` prefix must use `dependabot/{issue_id}` and follow rules 1-5.

## Draft first

Every new pull request starts as a draft, including those opened by bots and scripts.

1. **Open it as a draft.** On GitHub choose **Create draft pull request** from the button's drop-down. Use `gh pr create --draft`, or `"draft": true` in the API.
2. **The owner validates the draft.** PR jobs are skipped, so no runner is used. GitHub still lists the jobs as skipped; a required one shows its name formula (containing `(draft)`) instead of a plain name.
3. **Mark it Ready for review.** This runs every PR check on the latest commit.
4. **QA starts once the required checks pass.**

To pause CI again, choose **Convert to draft**; jobs already running are not cancelled by the conversion itself.

Dependabot cannot open drafts: convert its PR to draft by hand if you want to validate it first.

A new workflow job must carry `if: ${{ !github.event.pull_request.draft }}`. If it is a required check, it must also use a different name while draft (see `unit-feature`), because GitHub counts a skipped job as passed.

## Issues and auto-close

When a PR merges into `staging` or `master`, the `Close linked issues` workflow (`.github/workflows/close-linked-issues.yml`) closes every issue named on a line that starts with `Closes #N` (one per line; a leading `- ` is fine) in its description. Mentions mid-sentence, inside `<!-- -->` comments (even multi-line) or inside code blocks are ignored, and PR numbers are skipped. Use `Refs #N` for an issue that should stay open. PRs from forks get a read-only token, so close their issues by hand. (GitHub's own auto-close only works on the default branch, `master`, so the workflow covers `staging`.)

## Not covered by this change

Making `pr-policy` a required status check is a repository setting/ruleset and is configured separately.
