# Contributing to MarbleSend Community

Thank you for helping. This file says how to report a problem, how to send a change, and on what terms a contribution is accepted.

## Reporting a bug

Open an issue with:

- what you did, what you expected and what happened,
- the MarbleSend version (Settings, then License, or `app/version.php`), your PHP version and database version,
- the relevant lines of your web server or PHP error log, with any address, key or password removed.

Do not post secrets. A security problem is not reported in a public issue: follow `SECURITY.md`.

## Sending a change

1. Open an issue first for anything larger than a small fix, so we can agree on the direction before you spend time.
2. Fork the repository and make a branch for one change.
3. Keep the style of the surrounding code. The program is plain PHP 8.2 with no framework, all database access uses prepared statements, every visible text goes through the translation function and exists in every language file, and every list screen has a loading, an error-with-retry and an empty state.
4. Add or update tests for the behavior you change, and make sure the checks in `composer.json` pass.
5. Open a pull request that describes the problem and the change.

## What is not accepted

Pull requests that implement, unlock or reproduce features of MarbleSend Pro are not accepted. Pro is a separate edition; its features are intentionally absent from this repository. A pull request that adds one of them, or removes the checks that tell the two editions apart, will be closed.

## Contributor license

By sending a contribution you agree that:

- you wrote it or have the right to submit it,
- it is licensed to the project under the GNU Affero General Public License, version 3, like the rest of this repository, and
- you also grant the maintainers a non-exclusive, perpetual, worldwide, royalty-free, irrevocable license to use, modify and distribute your contribution as part of MarbleSend Community and of MarbleSend Pro, including under other license terms.

If you cannot agree to this, do not send the contribution. A pull request may be asked to carry an explicit statement of this agreement before it is merged.
