# Step 608 — Pint 1.33, past its advisory

*2026-12-16. A development dependency; no change to the verifier.*

`composer audit` named `laravel/pint` 1.32.1: GHSA-x3fj-vxgr-g763,
"Arbitrary file write outside the project", medium, versions 1.31.0 up to
1.32.2. Pint formats this repository's code. It is in `require-dev`, so a
project that installs the verifier does not get it.

`composer.lock` is not tracked, so updating it alone would leave no trace:
the minimum in `composer.json` goes from `^1.32` to `^1.33`, which rules the
affected versions out for everyone who works on this repository.

## Measured

- `composer audit`: one advisory before, none after.
- `composer check` with Pint 1.33.0: 1,870 passed, 1 skipped. The new
  version asks for no reformatting.

## Changed

- `composer.json`: `laravel/pint` `^1.33`.
