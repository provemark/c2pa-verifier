# Step 572 — A CI job where ML-DSA runs

*2026-12-05. CI only; no source change.*

Step 570 found that CI's PHP builds (setup-php on ubuntu-24.04) carry an
OpenSSL older than 3.5, so seven of SPEC-092's nine tests skip themselves
there on every PHP version. Since step 569 the ML-DSA path has run only on
the maintainer's machine. A regression in it would have kept CI green.

## The job

`ml-dsa` in `.github/workflows/ci.yml`. It installs the dependencies on the
runner with PHP 8.4, then runs the SPEC-092 group inside the official
`php:8.4-cli-trixie` image, which carries OpenSSL 3.5, with
`--fail-on-skipped`. A skip is then a failure, so if the image ever loses
ML-DSA the job goes red instead of passing on two tests. It prints
`OPENSSL_VERSION_TEXT` first, so the log shows what it ran on. `all green`
now needs it too, and the header comment names the image as the one thing
besides Composer that CI fetches from outside.

The image is pinned by tag, not by digest: PHP 8.4 patch releases arrive in
it, as they do through setup-php in the other jobs. The digest measured
was `sha256:150f2510d8d74a01a9dffa2fcaf1ec59050b9b8d6cf5c29ffa32b668f4fa0f01`.

## Measured (locally, colima)

| image | OpenSSL | `pest --group=SPEC-092 --fail-on-skipped` |
|---|---|---|
| `php:8.4-cli-trixie` | 3.5.9 | 9 passed, exit 0 |
| `php:8.4-cli-bookworm` | 3.0.22 | 2 passed, 7 skipped, exit 1 |

The second row is the guard seen red: the same command fails where ML-DSA
is missing. The job itself is measured on its first CI run.
