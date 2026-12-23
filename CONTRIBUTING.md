# Contributing

You need Docker. PHP and Composer run inside the container.

```bash
git clone https://github.com/BazMaster/moldova-kit.git
cd moldova-kit
docker compose run --rm php composer update
docker compose run --rm php composer check
```

`composer check` runs the code style, the static analysis and the tests. To use another PHP version, set
`PHP_VERSION=8.5` in the environment and build again with `docker compose build`.

## Rules

- A validation rule needs an official source. Add it to `docs/sources.md` with a link and the date.
- Do not use real IDNP, bank account or phone numbers, not in tests and not in issues.
- Tests do not call the live service of BNM.
- The core must work without Laravel. Laravel code lives in `src/Laravel`.
- Change the English, Romanian and Russian README together. If you do not know a language, say so in the pull request.
- Add a line to `CHANGELOG.md` when users will notice the change.
