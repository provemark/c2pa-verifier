# Step 567 — PHPStan 2.4.0: five redundant null checks removed

*2026-12-04. No behaviour change.*

CI failed on step 566 (run 47365376752), a docs-only commit: `composer check`
failed on PHP 8.3, 8.4 and 8.5, and `requirements.php` passed. CI resolves
dependencies fresh (`composer.lock` is not tracked), and it now installed
PHPStan 2.4.0. Locally 2.3.5 was still installed.

PHPStan 2.4.0 tracks variables that are always assigned together. In five
places a null check tested a second variable that cannot be null once the
first is not. It reported them as `identical.alwaysFalse` or
`notIdentical.alwaysTrue`, 7 messages in all:

| file | before | after |
|---|---|---|
| `src/Container/GifManifestStoreExtractor.php` | `$store`, `$storeOffset`, `$storeEnd` null | `$store` null |
| `src/Container/Id3ManifestStoreExtractor.php` | `$store`, `$storeAt` null | `$store` null |
| `src/Container/JpegManifestStoreExtractor.php` | `$instanceNumber`, `$lBox`, `$tBox` null | `$instanceNumber` null |
| `src/Container/PngManifestStoreExtractor.php` | `$store`, `$storeOffset` null | `$store` null |
| `src/Hash/BmffHashCheck.php` | `$first`, `$last` not null | `$first` not null |

In each case the variables are set in the same branch and nowhere else
(read in the code; PHPStan reaches the same conclusion). The removed checks
could never decide anything, so no verdict can move. No corpus run was made.

## Measured

- Red: PHPStan 2.4.0 (`composer update phpstan/phpstan` locally, and
  separately in a scratch install) gives the same 7 messages as CI.
- Green: `vendor/bin/phpstan analyse` with 2.4.0 gives no errors;
  `composer check` exit 0, 1,790 passed, 1 skipped;
  `vendor/bin/pest --parallel` exit 0, 1,790 passed.

## Not done

PHPStan is not pinned. The `^2.2` constraint stays, so CI keeps meeting
new PHPStan releases as they appear. That is how this was caught.
