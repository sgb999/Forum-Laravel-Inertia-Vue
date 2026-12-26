## Starting a new issue (OpenMausBot bots only)

This applies only when the `OMB_DATA_DIR` environment variable is set (an OpenMausBot bot). Otherwise, for example Claude Code on a developer's own machine, ignore this section.

- Start every new issue from the latest pull, never from a local or un-fetched branch:
  - Feature (the default): `GH_TOKEN=<your own GitHub App token> wt-new Forum-Laravel-Inertia-Vue <bot> <issue>` creates `feature/<issue>` from the just-fetched `origin/staging`; the PR goes into `staging`.
  - Hotfix, only for a big production issue such as the site not loading: `GH_TOKEN=<token> wt-new Forum-Laravel-Inertia-Vue <bot> <issue> hotfix` creates `hotfix/<issue>` from the just-fetched `origin/master`; the PR goes into `master`.
- `wt-new` fetches from GitHub first and stops if that fails, fast-forwards the main checkout, and puts the branch in `/storage/Forum-Laravel-Inertia-Vue/.worktrees/<bot>-<issue>`. If the branch is already on GitHub, it checks it out and updates it instead.
- Work, commit and push only in that worktree. Before pushing later work, pull or rebase on the latest base branch.
