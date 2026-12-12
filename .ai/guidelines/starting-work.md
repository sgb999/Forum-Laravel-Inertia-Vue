# Starting an issue

- Start every new issue from the latest pull of `staging` (`master` if a repo has no `staging`). Never branch from a local or un-fetched branch, and `git pull --ff-only` or rebase onto the latest base before pushing later work.
- OpenMausBot bots (`OMB_DATA_DIR` is set): run `GH_TOKEN=<your app token> wt-new Forum-Laravel-Inertia-Vue <bot> <issue>`. It fetches first (and stops if that fails), fast-forwards the main checkout, then creates `.worktrees/<bot>-<issue>` on `feature/<issue>` from the fresh `origin/staging`. See `/storage/Forum-Laravel-Inertia-Vue/.worktrees/README.md`.
- Everyone else: `git fetch origin && git switch -c feature/<issue> origin/staging`.
- Pushes run Pest with test impact analysis through `.githooks/pre-push` once `git config core.hooksPath .githooks` is set. GitHub Actions runs everything else.
