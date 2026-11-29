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

Automated Dependabot PRs authored by `dependabot[bot]` from this repository on a generated `dependabot/<ecosystem>/...` branch targeting `staging` are exempt from the branch-name and exact-title rules (rules 2 and 5). They must still link an issue (rule 1) and target `staging`: open an issue for the update and add `Closes #N` to the Dependabot PR's description, which re-runs the check. Ordinary contributors or bots using the `dependabot/` prefix must use `dependabot/{issue_id}` and follow rules 1-5.

## Issues and auto-close

When a PR merges into `staging` or `master`, the `Close linked issues` workflow (`.github/workflows/close-linked-issues.yml`) closes every issue named on a line that starts with `Closes #N` (one per line; a leading `- ` is fine) in its description. Mentions mid-sentence, inside `<!-- -->` comments (even multi-line) or inside code blocks are ignored, and PR numbers are skipped. Use `Refs #N` for an issue that should stay open. PRs from forks get a read-only token, so close their issues by hand. (GitHub's own auto-close only works on the default branch, `master`, so the workflow covers `staging`.)

## Not covered by this change

Making `pr-policy` a required status check is a repository setting/ruleset and is configured separately.
