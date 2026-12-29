# c2pa-verifier

A verifier for [C2PA](https://c2pa.org) Content Credentials in pure PHP.

**Try it in your browser: <https://provemark.github.io/demo/>.** The same
PHP, compiled to WebAssembly; your file never leaves your device.

> **First version. Read this before you rely on it.**
>
> This code is thoroughly tested and has never been used. Those are two
> different things and both are true. Every fixture in this repository is
> measured against `c2patool`, its answers have been compared with a second
> implementation in Go and a third in Python, and 111 named obligations of
> the C2PA specification have been walked one by one — but it has never run
> outside this repository:
> nobody has yet pointed it at their own files, their own trust list or
> their own hosting.
>
> So treat a verdict as something to check, not as an answer. If you are
> going to use it, verify the same file with `c2patool` as well and open an
> issue where the two differ. **That comparison is the single most useful
> thing anyone can send back**, and it is the one thing this project cannot
> do for itself.
>
> What is already known to be missing is written down rather than left to
> be discovered: [`docs/conformance.md`](docs/conformance.md) lists 11
> named gaps, and [`docs/comparison.md`](docs/comparison.md) every place
> this verifier and `c2patool` answer differently, and why.
>
> It is written with Claude Code, under a method that is itself part of the
> evidence: a specification before every feature, tests seen failing before
> they pass, a traceability table the build enforces, and every change of
> plan amended and confirmed rather than made quietly. See
> [How this is built](#how-this-is-built) — and judge the method, not the
> tool.

It reads the manifest store out of a JPEG, PNG, GIF, TIFF, WebP, WAV, AVI, MP3, FLAC or ISOBMFF file
(MP4, MOV, AVIF and HEIC, each held by a fixture here), and out of plain
text when you turn that on ([Plain text](#plain-text-opt-in)), checks the claim
signature, the hash binding to the asset, the certificate chain against a
trust list you supply, and the RFC 3161 timestamp, and returns a verdict that
means the same as [`c2patool`](https://github.com/contentauth/c2pa-rs)'s —
the same `validation_state`, the same C2PA 2.4 §15 status codes. It does
not sign, it holds no keys, and it opens no network connection while
verifying; revocation data from outside the file comes in only through a
source you hand it, and by default there is none (ADR-0007).

It is for hosts that can run **no** second process, **no** native PHP
extension and **no** binary — shared hosting, which is where most
WordPress and Drupal sites live. The other PHP routes to C2PA verification
(a signing service over HTTP, `ericmann/ext-c2pa`, shelling out to
`c2patool`) do not reach those hosts. This one is meant to.

## Status

Milestones M0–M8 are done: the verifier reads JPEG, PNG and WebP and, since
M8, ISOBMFF — MP4, MOV, AVIF, HEIC and fragmented DASH streams — and, since
SPEC-055 to SPEC-059, WAV, MP3, FLAC, AVI and GIF, and since SPEC-093 TIFF
(classic and BigTIFF); then JUMBF
and CBOR, claim v1 and v2, and verifies COSE signatures (ES256/384/512,
PS256/384/512, Ed25519), the hashed URIs, the data hash (and after a mismatch the multi-asset
hash, SPEC-094), the BMFF hash
(`v2` and `v3`) and, in a JPEG, the box hash, the certificate profile and chain, and the timestamp —
closing with `Trusted`, `Valid` or `Invalid`. It also follows a file's
provenance backwards: the manifests an ingredient assertion names are
validated in their own right, update manifests included, and a fault in one
of them is reported against the ingredient that brought it in rather than
hidden.

Since SPEC-030 it also reads the **OCSP responses a signer staples into its
own signature**, so a certificate its own manifest reports as revoked is no
longer called trusted — and every file says whether revocation was checked
at all.

Since SPEC-095 to SPEC-097 it reads **who signed**: CAWG identity
assertions (CAWG Identity Assertion 1.4), as an identity claims aggregation
credential or an X.509 certificate, each checked in full and shown with its
own state ([Who signed](#who-signed-cawg-identities)).

Since SPEC-086 and SPEC-087 you may hand it a **revocation source** of your
own: the verifier asks it about each CA between the trust anchor and the
signer (a revoked CA makes the signer untrusted), and about a trusted signer
whose file proves nothing about revocation, and judges every answer exactly
as a stapled response.
This package opens no connection itself; the source decides what it fetches,
and what that tells a CA about which file is being checked.

Not yet: a CRL, and the assertion-content
rules beyond the actions and ingredient assertions.
[`docs/conformance.md`](docs/conformance.md) is the honest version of that
sentence: all 111 applicable obligations of C2PA 2.4, one by one, with what
this verifier does about each and what the 11 gaps would cost.
[`docs/milestones.md`](docs/milestones.md) has the plan and every step;
[`NOTES.md`](NOTES.md) the record; [`docs/comparison.md`](docs/comparison.md)
what it does, does not do, and where it differs from `c2patool`, measured.

```bash
composer require provemark/c2pa-verifier
```

The current tag is **`v0.14.0`**, still a `0.x` on purpose. `0.14.0` validates
CAWG's identity assertion (CAWG Identity Assertion 1.4), which every earlier
release refused: the identity claims aggregation credential and the X.509
credential, each with its time stamp and revocation (SPEC-095, SPEC-096), and
`identities()` says who signed (SPEC-097). It also closes three ways to a
wrong `Valid` or `Trusted`: a revoked certificate behind other
certificate-status responses, a signer's CA revoked in one (SPEC-066
amendments 4 and 5), and a date in a year below 100 (SPEC-016 amendment 9).
`0.13.2` refuses a
signing certificate that is not a CA but carries a path length, which was a
wrong `Trusted` (SPEC-015 amendment 13). `0.13.1` reads the
signer's list of parts when the hash over the whole file fails, so a photo
that lost only an optional part is no longer `Invalid` (SPEC-094), and
closes two ways to a wrong `Trusted` for a signer with a trusted key
(SPEC-022 amendment 9, SPEC-013 amendment 28). `0.13.0` reads
TIFF and BigTIFF, a DNG as the TIFF it is (SPEC-093); a BigTIFF that
`c2patool` signs with its count exclusion on the wrong entry is `Invalid`
here (`docs/comparison.md`). `0.12.1` follows
three rules C2PA 2.5 changed: a zeroed redaction placeholder is a redaction
(SPEC-035 amendment 8), the same chain under label 33 and `"x5chain"` is one
credential (SPEC-047 amendment 3), and a cut or doubled text wrapper is no
manifest (SPEC-060 amendment 4). `0.12.0` verifies
ML-DSA claim signatures (C2PA 2.5) when you turn them on, off by default
(SPEC-092), and closes a way around the one-box rule for data boxes
(SPEC-067 amendment 2). `0.11.5` follows
`c2patool` 0.29.0's status codes beside a refused or expired signing
credential, with no verdict changing (SPEC-039 amendment 3, SPEC-010
amendment 7, SPEC-014 amendments 11 and 12). `0.11.4` treats
a timestamp authority off the certificate profile as an untrusted
time-stamp rather than an `Invalid` file (SPEC-017 amendment 12). `0.11.3` writes
a failed ingredient assertion in crJSON on the manifest that holds it as
well as in its delta (SPEC-091). `0.11.2` refuses,
in the API as on the command line, a validation time RFC 3339 cannot write
(SPEC-073 amendment 3). `0.11.1` writes a
refused store in crJSON as a document-level failure rather than as no
credentials (SPEC-075 amendment 4). `0.11.0` verifies
the general box hash in a JPEG (`c2pa.hash.boxes`, as Microsoft Bing Image
Creator writes it) and reads JUMBF URIs written without the leading slash;
a caller on `^0.10` keeps 0.10.x until it asks for `^0.11`. `0.10.1` refuses
an icon that is not a hashed URI, as `c2patool` 0.28.6 does. `0.10.0` writes
the evidence behind a verdict down as a document to keep (`VerificationReport::evidenceToJson()`,
[`docs/evidence-format.md`](docs/evidence-format.md)), asks a revocation
source each question once per verification, and carries the fixes of a
security review made before the release (six kinds of wrongly `Trusted`
file, five crashes, four costly inputs); a caller on `^0.9` keeps 0.9.0
until it asks for `^0.10`. `0.9.0` shows
what each verdict rests on (`VerificationReport::evidence()` and
`trustLists()`), takes a revocation source of your own, and reports three
faults under the status code C2PA 2.4 names; a caller on `^0.8` keeps
0.8.3 until it asks for `^0.9` (see [`CHANGELOG.md`](CHANGELOG.md)). `0.8.3` reads
an MP4 whose `mdat` carries a Merkle tree, as `c2patool` writes it on
request, and follows `c2patool` in two cases where this verifier said
`Trusted` and `c2patool` `Invalid`; `0.8.2` refuses
two signatures that every `c2patool` measured refuses (an ECDSA algorithm
under a key on another curve, an Ed25519 signer certificate with
parameters); `0.8.1` closes two ways to a wrong `Trusted` that a fuzzer
for the manifest graph found (see [`CHANGELOG.md`](CHANGELOG.md)). `0.8.0` takes a
validation time, the C2PA conformance programme's trust lists (PEM or JSON,
with dates) and answers in crJSON, and closes four ways to a wrong `Valid`
or `Trusted` found in a review of the whole code base (see
[`CHANGELOG.md`](CHANGELOG.md)); a caller on `^0.7` keeps 0.7.1 until it
asks for `^0.8`. `0.7.1` counts an
ingredient failure as acknowledged only when the signer recorded it as a
failure (C2PA 2.4 §18.16.12.4.3). `0.7.0` refuses
a data hash or a BMFF hash that leaves the image or the media outside what
is signed, verifies Pixel Camera videos, and reports ingredient failures a
signer acknowledged, with a new `ValidationStatus::$acknowledged` that a
caller walking the statuses must skip (see [`CHANGELOG.md`](CHANGELOG.md)).
A caller on `^0.6` keeps 0.6.1 until it asks for `^0.7`. `0.6.1` reads an icon kept in a data box of an earlier C2PA
version, as C2PA 2.4 §10.2.3.2 asks, and checks its hash, where `0.6.0`
refused it. `0.6.0` follows the whole of C2PA 2.4, read rule by rule
(`docs/reading-c2pa-2.4.md`), and adds nine status codes to `StatusCode`
for rules it now checks: cloud data, the time-stamp assertion, the original
preservation image, and the text wrapper. It also checks the revocation of
a CA and certificate-status assertions. Where the specification is
stricter than `c2patool`, it follows the specification (see
[`CHANGELOG.md`](CHANGELOG.md) and [`docs/comparison.md`](docs/comparison.md)).
`0.5.1` and `0.5.2` are security releases: a trust anchor outside its own
validity period, and a certificate authority without keyUsage, no longer
vouch for a signer. A caller on `^0.5` keeps 0.5.3 until it asks for
`^0.6`.
Coming from `0.5.x`: `StatusCode` has nine more cases, a report can carry
them, and a few files that 0.5.3 accepted are refused, each by a rule of
the specification named in `docs/comparison.md`.
Coming from `0.4.x`: the recorded API is unchanged and, unless you turn
plain text on, so is every report; with it on, `format` can be `text` and
the message for an unknown file type says the file is not UTF-8 text
either. A caller on `^0.4` keeps 0.4.0 until it asks for `^0.5`.
Coming from `0.3.x`: the recorded API is unchanged, but the report's
`format` can now be `gif`, and the message for an unknown file type names
GIF; a caller on `^0.3` keeps 0.3.0 until it asks for `^0.4`.
Coming from `0.2.x`: the recorded API is unchanged, but the report's
`format` can now be `wav`, `avi`, `mp3` or `flac`, and `has_manifest` is
`false` after a container fault that came before the store (see
`CHANGELOG.md`). Coming from `0.2.0`: nothing that worked is refused, but some verdicts and
reports now match `c2patool`'s where they did not, and `StatusCode` has 14
more cases (see `CHANGELOG.md`). Coming from `0.1.0`: one thing broke. A
top-level `trust.allowed_list` in the settings is refused now, and belongs
inside a `trust.anchors` entry.

## Use

```php
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\Verifier;

$settings = TrustSettings::fromJson(file_get_contents('trust.settings.json')); // or null
$report = (new Verifier)->verify(fopen('photo.jpg', 'rb'), $settings);

$report->result->state->value;   // 'Trusted' | 'Valid' | 'Invalid'
$report->hasManifest;            // false: no Content Credentials in the file
$report->remoteManifestUrl;      // a manifest declared by URL, never fetched
$report->toArray();              // c2patool's shape: active_manifest, manifests,
                                 // validation_results, validation_state, validation_status,
                                 // plus format, has_manifest, checks_performed, signature_info.time
```

The verdict, as `c2patool` means it:

- **`Trusted`** — everything verified *and* the signer's certificate chains
  to an anchor in your trust settings (or is on your allowed list).
- **`Valid`** — everything verified, but the signer is not on your lists.
  Without settings this is the best any file can get.
- **`Invalid`** — something failed, and `validation_status` says what, with
  a §15 code, the JUMBF URI of the thing that failed, and a sentence.

Trust settings are the JSON shape `c2patool --settings` reads, every value
the *contents* of a file, never a path:

- `trust.anchors`: the shape of `c2patool` 0.28 and later, a list of
  entries. Each entry has `trust_anchors` (PEM), a `trust_kind` and,
  optionally, its own `allowed_list` and `trust_config`. **Every entry
  counts only for its own kind** (C2PA 2.4 §14.4): `"manifest"` anchors
  signers, `"tsa"` anchors timestamp authorities, and `"cawg"` anchors
  nothing here. An entry's `trust_config` widens the accepted EKUs only for
  a chain that reaches that entry.
- `trust.trust_anchors`: the older single PEM string, still read. It
  anchors signers and timestamp authorities both.
- `trust.trust_config` (EKU OIDs) and `verify.verify_trust`.

A top-level `trust.allowed_list` is **refused**, with a message saying
where it belongs. `c2patool` 0.28 moved it into the entries and ignores a
loose one without a word. No list is bundled: which roots you trust is
your decision. [`docs/trust-settings.md`](docs/trust-settings.md) shows how
to build a settings file from the C2PA's own published lists.

Everything the verifier says about a file comes from the file. Values
in the report (labels, explanations, URLs) are untrusted text until you
escape them.

### Before loading, on a host that also runs older PHP

Everything in `src/` needs PHP 8.3. On anything older, requiring one of its
files is a fatal parse error, not an exception you can catch. A host that
also runs on older PHP (a WordPress plugin, say, where the floor is 7.4)
asks first, with the one file written for PHP 7.4 and later:

```php
$check = (require __DIR__.'/vendor/provemark/c2pa-verifier/requirements.php')();

$check['supported']; // true: PHP 8.3 or later, openssl and mbstring loaded; load src/
$check['missing'];   // what fails: 'php>=8.3', 'ext-openssl', 'ext-mbstring'
$check['ed25519'];   // Ed25519 signatures can be checked (sodium, or PHP 8.4+)
```

It declares nothing and returns a closure, so two bundled copies can each
require their own (SPEC-054).

### From the shell

```sh
bin/c2pa-verify photo.jpg --settings trust.settings.json   # vendor/bin/c2pa-verify once installed
```

The same report as `toJson()`, on standard output; the verdict in the exit
status — **0** `Trusted` or `Valid`, **1** `Invalid` (the report is still
printed), **2** no report (a usage fault, a file that cannot be opened,
settings that cannot be read or are not trust settings — one `Error: …`
line on standard error). Two deliberate differences from `c2patool`: it
exits 0 on an `Invalid` report, and it silently ignores a `--settings`
file that does not exist; both are fail-open (SPEC-019).

`--did-document <path>`, with `--settings` and once per document, gives the
`did:web` DID document of a CAWG identity claims aggregator; the verifier
never fetches one (SPEC-095). In PHP:
`$settings->withDidDocuments([$json])`. Likewise `--status-list <url>=<path>`
gives the bitstring status list that an identity's `credentialStatus` names
at `<url>`, fetched by the caller, so that its revocation can be checked. In
PHP: `$settings->withStatusLists([$url => $bytes])`.

### Who signed: CAWG identities

A manifest can carry CAWG identity assertions (CAWG Identity Assertion 1.4)
that name the person or organisation behind it: an identity claims
aggregation credential (verified web sites, social media accounts and the
like, signed by an aggregator) or an X.509 certificate. Each one is checked,
and `identities()` gives who it names next to its own state (SPEC-097):

```php
// what the file says is untrusted text: no control characters to the terminal
$shown = static fn (?string $text): string => (string) preg_replace('/[\x{00}-\x{1F}\x{7F}-\x{9F}\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', '?', (string) $text);
foreach ($report->identities() as $identity) {
    // the name, and whether it was checked: Trusted, Valid or Invalid
    echo $shown($identity->commonName ?? $identity->issuer), ': ', $identity->state->value, "\n";
    foreach ($identity->verifiedIdentities as $verified) {
        echo '  ', $shown($verified->type), ' ', $shown($verified->uri ?? $verified->username ?? $verified->name), "\n";
    }
}
```

Show a name only with its state: an `Invalid` identity's names are what its
bytes say, not what was checked. `Valid` means the credential holds but its
issuer or certificate is not on your trust list. In `toJson()` each identity
assertion's `data` shows the credential as signed, or the X.509 signer's
`signature_info`, with the codes beside it in the validation results.

### Plain text (opt-in)

Text can carry Content Credentials too: C2PA 2.4 §A.8 appends the store to
the text as invisible Unicode variation selectors. It is experimental in
`c2pa-rs` (behind the `unstable_plain_text` feature, not in a stock
`c2patool`), so here it is off unless you turn it on:

```php
$verifier = new Verifier(text: new PlainTextManifestStoreExtractor);
```

```sh
bin/c2pa-verify --text article.txt
```

With text on, a file no other format claims and that is valid UTF-8 is read
as `text`. The text is hashed byte for byte, without Unicode normalisation,
as `c2pa-rs` verifies it; a text whose punctuation or line ends were changed
is `Invalid` (SPEC-060).

Because there is no file name to go by, a few cases follow from that rule:
an empty file is `text` without a manifest; a text that begins as another
format would (`GIF89a`, `RIFF…WEBP`, `ID3`, `ftyp` at offset 4, and since
TIFF `II*\0`, `MM\0*`, `II+\0`, `MM\0+`) is read as that format and never as text; and a wrapper whose frame does not describe
its store — a second wrapper, a store cut short, a length field under 8
bytes, a store with an extended LBox — is refused with `general.error`
rather than read past (SPEC-060 amendments 1 and 2).

### ML-DSA, post-quantum signatures (opt-in)

C2PA 2.5 §12.3.1 allows ML-DSA-44, -65 and -87 (FIPS 204) as claim
signatures. `c2patool` does not verify them yet, so here they are
`algorithm.unsupported` unless you turn them on:

```php
$verifier = new Verifier(mlDsa: true);
$fragmented = new FragmentedVerifier(mlDsa: true);   // a DASH init segment and its fragments
```

On the command line: `bin/c2pa-verify --ml-dsa <file>`. A verified ML-DSA
signature says so in the explanation of `claimSignature.validated`; the code
itself is the one every algorithm gets.

With it on, the claim signature is verified as RFC 9964 says (pure ML-DSA,
empty context), and ML-DSA keys and ML-DSA-signed certificates pass the
certificate profile and the chain (C2PA 2.5 §13.5.1.1). It needs OpenSSL
3.5 or later and PHP 8.4 or 8.5; on PHP 8.3 the verifier finds that it
cannot and keeps `algorithm.unsupported`. On an OpenSSL before 3.5, trust
settings whose anchor is an ML-DSA certificate cannot be read and are
refused as a whole, as any unreadable anchor is. The arithmetic
is checked against the Wycheproof test vectors; the verdict is not compared
with `c2patool`, because `c2patool` cannot produce one yet (SPEC-092).

## Trying it, and what to send back

If you are reading this because you might use it, the most valuable thing
you can do takes about a minute per file — `composer require
provemark/c2pa-verifier`, and then:

1. **Run both.** Verify your file here and with
   `c2patool <file> --settings <your trust settings>`, on the same file and
   the same settings, and compare `validation_state` and the status codes.
2. **Send the difference, not the file** — the format and where the file
   came from (which tool signed it), the two verdicts side by side, and the
   status codes each gave. A file you can share helps, but is not needed to
   start, and never send anything you would not publish.
3. **Say what your host is.** PHP version, whether `openssl` is available,
   and how large the files are. This library exists for hosts nobody tests
   on, so a report from cheap shared hosting is worth more than one from a
   laptop.

Known divergences are already recorded in
[`docs/comparison.md`](docs/comparison.md) — if yours is on that list, it is
expected and explained; if it is not, it is news, and worth an issue.

Two divergences are deliberate and will not change: this verifier trusts a
timestamp authority only when you configure an anchor for it (`c2patool`
accepts authorities you did not configure; for a claim of version 1 it does
not check their trust at all), and it reports on every
file whether revocation was checked, which `c2patool` does not.

## Public API

Eighteen classes are the contract. Their public members are what this package
promises; a release may add to them, and will not remove or rename them
without saying so.

| class | what it is for |
|---|---|
| `Verifier\Verifier` | the one call: `verify($stream, $settings)` |
| `Verifier\FragmentedVerifier` | a DASH init segment and its fragments as one verdict: `verify($init, $fragments, $settings)`, one open fragment stream at a time; `new FragmentedVerifier(mlDsa: true)` as `Verifier`'s |
| `Verifier\VerificationReport` | what comes back: `$result`, `$format`, `$hasManifest`, `$remoteManifestUrl`, `$signatureInfo`, `toArray()`, `toJson()`, `trustLists()`, `evidence()`, `evidenceToArray()`, `evidenceToJson()` (the evidence as a document to keep, [`docs/evidence-format.md`](docs/evidence-format.md)), `identities()` |
| `Verifier\IdentityReport` | one CAWG identity: which assertion, who it names (an identity claims aggregation credential's issuer, dates and verified identities, or an X.509 leaf's names) and its own state |
| `Verifier\VerifiedIdentity` | one verified identity of a credential: type, name, username, address, uri, when, how, and by which provider |
| `Verifier\ManifestEvidence` | what one manifest's verdict rested on: the time judged at and its source, the anchors reached, the signer's `x5chain` certificates as DER, every time-stamp token offered, and every OCSP response its signer's revocation check walked |
| `Timestamp\TimestampEvidence` | one time-stamp token: where it came from, its bytes, time and certificates, and whether it was used, rejected or not tried, with its codes |
| `Trust\OcspEvidence` | one OCSP response: where it came from (stapled, an assertion, or your source), its bytes, whether it was chosen, not chosen, unusable or not tried, and for a usable one its status and times |
| `Trust\RevocationSource` | the interface you implement to hand the verifier OCSP responses from outside the file, about the signer or a CA of its path: `ocspResponse($subject, $issuer, $urls)`; pass it as the `Verifier`'s `revocationSource` |
| `Trust\NoRevocationSource` | the default: asks nothing, changes nothing |
| `Report\ValidationResult` | the verdict and the statuses behind it |
| `Report\ValidationStatus` | one status: its code, the JUMBF URI it concerns, a sentence |
| `Report\ValidationState` | `Trusted`, `Valid`, `Invalid` |
| `Report\StatusCode` | the C2PA 2.4 §15 vocabulary, verbatim |
| `Trust\TrustSettings` | the trust file, through `fromJson()` |
| `Trust\TrustAnchorSet` | one `trust.anchors` entry, as `TrustSettings::$anchorSets` holds it |
| `Trust\AnchorEvidence` | what made a chain trusted: the anchor reached (or the leaf on the allowed list), its depth, list and dates |
| `Trust\TrustListIdentity` | which list a verdict was judged against: its digest, form, and a LoTE list's number and date |
| `Trust\TrustException` | the one exception that reaches you: settings that are not settings |
| `Cli\Command` | what `bin/c2pa-verify` runs |

And one file: `requirements.php`, with the return shape above
(`supported`, `missing`, `ed25519`). It is readable by PHP 7.4 and later,
and that is part of the promise too.

**Everything else in `src/` is marked `@internal`, and may change in any release**
— the container extractors, the JUMBF and CBOR readers, the COSE
and ASN.1 layers, the certificate and timestamp code, and the exception
types those layers throw. They are public because each layer is tested on
its own, not because they are supported. Your IDE and PHPStan will tell you
which you are looking at: open the class, read the docblock.

One of them is worth naming, because it is useful and easy to reach:
`$report->store` is the parsed manifest store, and it is `@internal`. It
works, it will keep working, and it is not part of the promise — reading it
reaches the whole parse model, which will change as this verifier gains
formats. If you need something from it that the report does not give you,
that is worth an issue rather than a workaround.

The surface is recorded in `tests/Fixtures/api/public-surface.txt` and
checked on every run: `bin/api-check.php` is a step of `composer check`, and
so runs in CI on all three PHP versions. A symbol cannot join or leave the
contract by accident, and the list of contract classes lives in that script
alone.

## Design rules

- **Read and verify only.** No signer, ever. No private key enters this
  repository, test key or otherwise; public test certificates do. The
  tooling that builds test variants signs with throw-away keys that are
  deleted before the script ends.
- **Pure PHP `^8.3`.** `strict_types`, `final`, `readonly` value objects,
  PHPStan level max, Deptrac boundaries. No `ext-*` beyond `openssl` and
  `mbstring` (`sodium` opt-in for Ed25519, `zlib` for a CAWG status list).
  No `exec`, no network in this
  package; revocation data from outside only through a source the caller
  injects, off by default (ADR-0007). No dependencies: CBOR, JUMBF, COSE, DER and the
  timestamp are read by code in this repository (ADR-0001, ADR-0003,
  ADR-0004).
- **`c2patool`'s verdict, verbatim.** `validation_state` and the C2PA 2.4
  §15 status codes are the only vocabulary; where this verifier differs
  from `c2patool` it is stricter by a named rule, never more lenient, and
  five fixture corpora — 93 files: this project's own signed variants,
  `c2pa-org/public-testfiles`, `c2pa-rs`'s own fixtures, seven files from
  other writers, and a matrix of every signature algorithm in every
  container — are run as drift alarms in every test run. A second, independent implementation — the
  Go verifier `richardwooding/c2pa` — has been run over the same files,
  to catch what agreeing with one oracle can hide.
- **No trust by name.** Only a chain that cryptographically reaches an
  anchor counts.
- **Fail closed.** Unknown box, unknown algorithm, unknown claim version,
  missing `x5chain`, no hard binding, no actions assertion: `Invalid` with
  a status code, never a silent `Valid`. A verifier that wrongly says
  `Valid` is worse than one that errors — and this project has found
  twenty such cases in itself, the first two by asking what happens when
  something is *absent*; all are documented in [`SECURITY.md`](SECURITY.md)
  and closed.
- **Bounded input.** Every parser has hard limits and acceptance criteria
  for malformed input. Before every release the corpora are fuzzed
  (`bin/fuzz.php`, replayable); before 0.6.0, 15 015 randomly mutated files
  of every format and 14 004 mutated files under trust settings, and before
  0.5.0 23 100 mutated texts, went through the
  verifier, and their reports through `toJson()`, without
  an exception escaping.

## Working on it

```bash
composer install
composer check      # spec-check, api-check, Pint (test mode), PHPStan level max, Deptrac, Pest
```

Every feature starts as a spec in [`specs/`](specs/) (template:
[`specs/TEMPLATE.md`](specs/TEMPLATE.md)), status `draft`. No implementation
code while it is `draft`; failing tests tagged `->group('SPEC-###')` before
the implementation; `implemented` only when the spec's Traceability table
names the test for every criterion. `bin/spec-check.php` enforces the parts
of that a script can, and is the first step of `composer check`. See
[`CONTRIBUTING.md`](CONTRIBUTING.md).

Architecture decisions are in [`docs/adr/`](docs/adr/).

## Relation to `provemark/content-credentials`

The sister library signs (through an isolated service) and reads (through
that service or `ext-c2pa`). This verifier is a third way to read, for hosts
the other two cannot reach. It ships its own report and depends on nothing;
the library may later add an adapter to it. The dependency, if any, points
from the library to the verifier, never the other way.

## How this is built

This verifier is written with Claude Code (Anthropic), directed and reviewed
by Maurice van Loon. That is said here rather than left to be noticed, and
what matters is not the tool but the method it was held to. Every rule below
is checkable in this repository — that is the point of stating them.

- **A specification before any code.** Each feature starts as a document in
  [`specs/`](specs/) with a status; no implementation may be written while
  it is `draft`, and only the maintainer moves it to `approved`. There are
  31 of them.
- **A traceability table per specification**, naming the test for every
  acceptance criterion. `bin/spec-check.php` fails the build if a spec
  claims to be `implemented` and a row is empty, so the link cannot rot.
- **Tests written first and seen failing**, with the failing output quoted
  in the step's note. A test that was never red does not count as evidence
  that anything works.
- **One concept per step, explained and approved before it is built.**
  [`AI-LOG.md`](AI-LOG.md) records every session: the model, what was
  asked, what was produced, what was measured *with the command*, what was
  merely reasoned from reading, and which decisions the maintainer took.
  The distinction between measured and reasoned is kept in every note.
- **Changes of plan are written down, not made quietly.** When a
  specification turned out to be wrong, it was amended, numbered, weighed
  and confirmed by the maintainer before anything went green — 130 times so
  far, every one confirmed.
  [`NOTES.md`](NOTES.md) is the running record; each step has its own
  note in [`notes/`](notes/), written for someone who was not there.
- **Independent oracles, not self-agreement.** Every verdict is measured
  against `c2patool` 0.27.22 on recorded fixtures, compared file by file
  with its successor 0.28.0, where each difference has been examined and
  named, and with a second implementation in Go and a third in Python.
- **What is missing is published too**, in
  [`docs/conformance.md`](docs/conformance.md): 111 obligations of the
  specification, one by one, including the 11 this verifier does not yet
  meet.

What none of that is: an independent security audit. Nobody outside this
project has reviewed the code, which is the other half of the notice at the
top of this file.

The assistant is not listed as an author in commit metadata; this section
and the log are the disclosure.

## Licence

MIT. See [`LICENSE`](LICENSE). Test files under `tests/Fixtures/` carry
their own licences and attributions, named in the README of each corpus.
