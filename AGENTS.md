# AGENTS.md

Instructions for every AI agent working in this repository. `CLAUDE.md` only imports this file, so edit the rules here.

## Project

Moldova Kit is a PHP package with the checks and data most applications in Moldova need: IDNP and IDNO, IBAN, phone numbers and exchange rates of the National Bank of Moldova (BNM). Package name: `bazmaster/moldova-kit`.

**Stack:** PHP 8.3+, no required Laravel dependency, optional layer for Laravel 12 and 13, PSR interfaces for HTTP and cache.

**Out of scope for v0.1.0:** e-Factura, payments, MPass, public holidays, CUATM.

## Start of every session

1. If `.local/PROMPT.md` exists, read it. It holds the owner's goal, permissions and limits, and it wins over this file if they conflict.
2. Read `docs/PROGRESS.md` and `docs/PLAN.md` if they exist, then check `git status` and the last commits.
3. Continue from the next unfinished step. Do not restart finished work.

## Commands

PHP and Composer run in Docker, not on the host. Keep this table correct.

| Task | Command |
|---|---|
| Start the project (install) | `docker compose run --rm php composer update` |
| Run all checks | `docker compose run --rm php composer check` |
| Run all tests | `docker compose run --rm php composer test` |
| Run one test | `docker compose run --rm php vendor/bin/phpunit --filter PhoneTest` |
| Static analysis and types | `docker compose run --rm php composer stan` |
| Code style: check, fix | `docker compose run --rm php composer style`, `... composer fix` |
| Demo with a live BNM request | `docker compose run --rm php php examples/demo.php` |

Another PHP version: set `PHP_VERSION=8.5` and run `docker compose build` first.

Host ports: use only 8120-8129.

## Rules specific to this project

- Every validation rule needs an official source in `docs/sources.md`, with a link and the date it was checked. A blog post or another package is not enough.
- If a check digit algorithm has no official source, validate only the confirmed format and say so in the README.
- The core must work without Laravel. Laravel code lives only in `src/Laravel/`.
- Never use real IDNP, bank account or phone numbers. Warn that a generated number may belong to someone by chance.
- Say clearly that a valid format does not prove that a person or company exists.
- Do not store exchange rates as floats, and respect the nominal of each currency.
- Tell the caller when a rate is out of date.
- Tests use saved BNM responses, never the live service.
- Do not copy code from other packages.
- Keep the English, Romanian and Russian README files in step.

## Code

- Write simple, readable code. A person must be able to explain every part of it.
- Use strict types in PHP and strict mode in TypeScript.
- Check library APIs in the official documentation for the installed version, not from memory.
- Add a dependency only when the project is clearly worse without it.
- Record important choices in `docs/decisions/`: problem, options, choice, cost. Keep each under 30 lines.

## Tests

- Test behaviour, not implementation details. Make sure an important test fails when the code is broken.
- Tests must not call live external services.
- Never weaken a test, a type or a static analysis rule only to get a green result.
- Before calling a task done, run the tests, static analysis and code style, and try the change in the running project.

## Working with several agents

- One lead agent owns the plan, the architecture, merging and the final check.
- Run at most three agents at once, only on independent tasks. Two agents never edit the same files. For parallel code use separate worktrees in `.local/worktrees/`.
- Give each agent a goal, its files, its limits, acceptance criteria and a check command.
- An agent's report is not proof. Review the diff and run the checks before merging.
- Code is reviewed by an agent that did not write it.

## Git

- Work in branches. Merge to `main` only when every CI check is green.
- Keep commits small, with messages that explain why.
- Never rewrite history that has been pushed.
- Commit with the author already configured in this repository. Do not change it.
- Commit and merge locally, then push. Commits made by GitHub itself (API, merge button) can publish a personal email.

## This repository is public

- Never commit `.env` files, keys, tokens, personal data, real customer data or anything from `.local/`.
- Check the staged diff for secrets before every commit.
- Use invented names and data only.
- Put a number in the README only if it can be reproduced: give the command, the conditions and the date.
- State limitations honestly. Never invent users, reviews or statistics.

## Keep these files current

| File | Purpose |
|---|---|
| `docs/PLAN.md` | Scope, architecture, stages, tasks and acceptance criteria |
| `docs/PROGRESS.md` | Done and verified, in progress, next step. Update after every task |
| `docs/ROADMAP.md` | What comes after the prototype |
| `CHANGELOG.md` | Changes that users will notice |

Documentation, code and commits are in simple English.
