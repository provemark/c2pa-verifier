# Step 636 — skip PHPStan 2.4.1

Date: 2026-12-23.

## What happened

CI run 51296213112 on step 635 failed in all three `composer check` jobs
(PHP 8.3, 8.4, 8.5). Step 635 changed no code. CI resolves the development
tools fresh, and between the last green run (2026-12-20) and this one
PHPStan 2.4.1 was released. It stops on one test file with an internal
error of its own, not a finding about the code:

    Internal error: PhpParser\Node\Expr\FuncCall on line 251 is not tracked
    on the scope it was pinned as tracked on. while analysing file
    tests/Unit/Verifier/CrJsonSignatureTest.php

## Measured

- PHPStan 2.4.0 (local): `composer check` green.
- PHPStan 2.4.1, on a copy of the tracked files: the same internal error.
- Rewriting that line (the call moved into a variable) moves the error with
  it to the new line, so a change in the test is no fix.
- With the constraint below, Composer resolves 2.4.0 on the same copy and
  `phpstan analyse` reports no errors.

## The change

`composer.json`, `require-dev`: `"phpstan/phpstan": "^2.2, !=2.4.1"`. Only
this repository's own development installs read it; an application that
requires the package is not affected. A `conflict` entry was not used,
since that would also hold for those applications. When a later PHPStan is
out, CI takes it, and the exclusion can go once it is no longer needed.
