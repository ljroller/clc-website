# Working on this repo

Read `docs/HANDBOOK.md` before doing anything; it holds the owner's decisions, ground rules, and the deploy
procedure. The live task board is the Novamira skill `clc-task-board` on https://conference.stlukes-clc.com.

- Never put secrets in this repo: it is public.
- Bump the `Version:` header of any theme or plugin you change; merging to `main` publishes a release.
- PHP must run on PHP 8.1+ and pass `php -l`. No `create_function`, no `eval`.
- Keep the owner's decisions (handbook section 2); propose changes instead of making them.
- Save tokens: hand mechanical or well-specified sub-work to Haiku or Sonnet sub-agents (handbook section 9).
