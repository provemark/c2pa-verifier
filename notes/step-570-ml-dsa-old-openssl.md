# Step 570 — SPEC-092 on an OpenSSL without ML-DSA (test fix)

*2026-12-04. A test fix; no source change.*

CI on step 569 (run 47371551544) failed on PHP 8.3, 8.4 and 8.5 in one
test, SPEC-092 AC1:

```
trust.trust_anchors: block 1: the public key of a certificate of 4148 bytes could not be read
```

CI's OpenSSL is older than 3.5 and has no ML-DSA. The `mldsa44-chain`
probe's trust settings name an ML-DSA root as anchor. Such an OpenSSL
cannot read that root's key, so `TrustSettings::fromJson()` refuses the
settings as a whole, as it refuses any unreadable anchor. That is the
existing, fail-closed behaviour. The test assumed the settings always load.

## The fix

AC1 now expects that refusal where `OPENSSL_VERSION_NUMBER` is below 3.5,
and checks the default verdict as before everywhere else. The condition is
OpenSSL's version, not `MlDsa::available()`: PHP 8.3 on OpenSSL 4.0.3 reads
the ML-DSA anchor, though it cannot verify ML-DSA signatures. A first
version of the fix used `MlDsa::available()` and failed on PHP 8.3 locally.

## Measured

With colima and the official PHP images:

| PHP | OpenSSL | SPEC-092 tests |
|---|---|---|
| 8.4.28 (`php:8.4-cli`) | 3.5.9 | 9 passed |
| 8.4.28 (`php:8.4-cli-bookworm`) | 3.0.22 | 2 passed, 7 skipped; with step 569's test: AC1 fails with CI's message |
| 8.5.12 (local) | 4.0.3 | 9 passed |
| 8.3.36 (local) | 4.0.3 | 2 passed, 7 skipped |

- Red: step 569's test file under OpenSSL 3.0.22 fails AC1 with the same
  message as CI. Green after the fix.
- PHP 8.4 can verify ML-DSA (open question 5 of SPEC-092, measured here).
  README and CHANGELOG now name 8.4 and 8.5. The spec's own status line for
  the question waits for an amendment.

## What CI does not show

CI's OpenSSL has no ML-DSA on any of its three PHP versions. So the seven
criteria that need it (AC2–AC7, AC9) are skipped there, and run only where
OpenSSL is 3.5 or later (locally, and in the `php:8.4-cli` image). A CI job
on such an OpenSSL would be its own step.
