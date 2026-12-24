# Step 648 — the X.509 identity's own time stamp (SPEC-096 build 5)

**What.** An identity assertion signed with an X.509 certificate may carry its
own RFC 3161 time stamp, a `sigTst2` header in its COSE signature (CAWG
Identity Assertion 1.4 §8.2.1, §8.2.2.2). The validator must consider it
first. It counts only when it has one token, its imprint matches the
identity's signature, its signature verifies and its TSA reaches a trust
anchor: then `cawg.x509.time_stamp.trusted` and `.validated`, and its time is
the one the named actor's certificates are judged at (§8.2.2.2.2). Otherwise
an informational code (`.malformed`, `.mismatch`, `.untrusted`,
`.outside_validity`) and the stamp is ignored: the manifest's trusted time
stamp counts instead, else the validation time. A v1 `sigTst` is never valid
(§8.2.2.2): `.malformed`.

**How.**
- `X509IdentityCheck::timeStamp()` finds `sigTst2` in either bucket (§8.2.2.1:
  "a header MAY appear in either bucket"; in both is `.malformed`), refuses
  more than one token itself, and hands the one token to the claim's own
  `TimestampCheck::checkHeader()` (SPEC-017): the same seven steps, the
  imprint over the countersignature of the identity's signature (C2PA
  §10.3.2.5, as for a claim), the TSA anchors as for a claim (the legacy list
  and the `"tsa"` entries). Its `timeStamp.*` codes are renamed
  `cawg.x509.time_stamp.*`. `.trusted` and `.validated` are given only
  together, for a stamp that counts; a stamp that is not trusted because
  trust is not verified at all is `.untrusted`, never silent.
- `check()`: the time is the identity's trusted stamp, else the manifest's,
  else the validation time; it feeds the chain walk, the validity of every
  certificate (`outside_validity` names the source) and the interim S/MIME
  model of step 647.
- The refusal is lifted for an identity with its own `sigTst2` or `sigTst`;
  it stays for `rVals` (build 6).
- `deptrac.yaml`: the Cawg layer may use Timestamp.

**The files.** `c2patool` 0.29.1 writes no time stamp into the identity: its
CAWG signer drops `tsa_url` (`let _ = tsa_url;` in `c2pa-rs` 0.92.1,
`settings/signer.rs`). `bin/make-x509-identity-variants.php` therefore adds
one afterwards: a token from a throw-away TSA (`openssl ts -reply`, P-256,
EKU timeStamping) over the identity's signature, in its unprotected header.
`c2pa-rs` reserves 1,024 bytes beyond the signature and the certificates;
a token with its TSA certificate took 1,185 bytes with the hierarchy's long
names and 948 with short ones, more than `pad1`'s 799. The room therefore
comes from `pad1` and then from the `pad` of the claim signature's
unprotected header (996 bytes): the manifest store keeps its length, so the
hard binding, the identity's references and its own signature stay as they
were. The boxes' lengths and the identity's hash in the claim are made right
and the claim is signed again. Five files: a sound stamp, a sound stamp on a
certificate that ended two minutes after signing, two tokens, another
imprint, a v1 `sigTst`. One new setting, `x509-cawg-tsa`, with the TSA root as
a `"tsa"` entry.

**Measured.**
- `c2patool` 0.29.1 on the five files under five settings: the sound stamp
  `.time_stamp.trusted` and `.validated` with the TSA anchor, `.untrusted`
  without; the short-lived certificate `Trusted` with the TSA anchor, `Valid`
  with `.signature.outside_validity` without; `.malformed` for two tokens and
  for `sigTst`, `.mismatch` for the other imprint. That it accepts the sound
  token confirms the countersigned bytes independently of this verifier,
  whose `countersignedBytes()` the generator used. This verifier gives the
  same codes, and `Invalid` where `c2patool` keeps `Valid` for
  `outside_validity` (decision 5).
- The generator's first try was wrong in its own work: the identity's hash
  was computed before its inner box length was fixed, and `c2patool` said
  `assertion.hashedURI.mismatch`; corrected, measured again.
- Red before green: `tests/Unit/Cawg/X509TimeStampTest.php`, 9 of 9 failed
  before the code. Two assertions were added after the code, when a mutation
  went uncaught: `.validated` absent beside an ignored stamp, and
  `.untrusted` with `verify_trust` off; each was seen red under its mutation.
  Six mutations, all caught after that: an untrusted stamp used, the own
  time ignored, `sigTst` not flagged, `.validated` kept, a mismatch named
  malformed, no `.untrusted` without trust verification.
- `X509TrustTest`'s refusal test moves with the lifted refusal (`sigTst2`
  and `sigTst` no longer refused, `rVals` still).
- Corpus, before and after (step 647's code in a worktree with its own
  `vendor/` copied, this code, one copy of the regenerated fixtures; four
  trust configurations, report and crJSON, validation time
  2026-12-20T12:00:00Z): 9,076 runs a side, no exception or exit 2. Only the
  five new files differ (refused before, judged now); at the run's fixed
  clock, before their certificates start, they are `Invalid` on both sides.
- `composer check`: 2,221 passed, 1 skipped. Its PHPStan run asked for typed
  helpers in the generator (`xiU16`, `bU32` in place of `unpack`); the files
  were made once more with the generator as committed, and `c2patool` gave
  every file and setting the same state again (80 runs), the tests green.

**Reasoned.**
- When the identity has no stamp of its own, `c2pa-rs` 0.92.1 issues
  `cawg.x509.time_stamp.trusted` and `.validated` for the manifest's time
  stamp ("using the associated manifest timestamp", `crypto/cose/cawg.rs`).
  This verifier uses that time too but gives no `time_stamp` code for it:
  §8.2.2.2.2 ties those codes to a token whose imprint matches the
  identity's signature, which a manifest's token never does. Not measured
  (no file here has a manifest time stamp and an identity); left for the
  closing step's comparison.
- `c2patool` gives no `.signature.inside_validity` at all; this verifier
  gives it without a trusted stamp, as §8.2.2.2.2 says (step 646).
