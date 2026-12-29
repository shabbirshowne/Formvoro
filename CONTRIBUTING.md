# Contributing

Use a short-lived branch and a pull request. Explain the user problem, scope, compatibility impact, tests and rollback. Use synthetic fixtures. Keep changes to storage identifiers, privacy behavior and public routes explicit. Report sensitive issues through [SECURITY.md](SECURITY.md).

## Before merging

1. Run the [test checklist](tests/README.md). Review any Plugin Check exclusions.
2. Update user-facing documentation and the changelog. Regenerate translations when strings change.
3. Inspect the staged diff, new binary metadata and commit author for private information.
4. Obtain maintainer review before changing the default branch.

## Release procedure

Use semantic versions. Align the plugin header, diagnostics, readme stable tag and changelog. Refresh asset versions for changed files. Build a clean ZIP, inspect its contents, test it on a fresh site and rehearse an upgrade and rollback. Record exact versions, package checksum and outstanding issues. Tag only an approved build. Publishing to GitHub or WordPress.org requires a separate release decision.
