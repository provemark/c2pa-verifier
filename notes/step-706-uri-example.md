# Step 706: the spec's own `uri` example stays refused

**Date:** 2026-12-29. Test and docs only; no code changes.

SPEC-095 open question 7, recorded in step 702. CAWG 1.4 §8.1.2.5.2 shows a
`cawg.web_site` identity with `"uri": "named-actor-site.example"`. That value
has no scheme, so it is not a URI, and the field's text asks for "a valid
URI". This verifier refuses it with `cawg.ica.verified_identities.invalid`.

**Decided by Maurice van Loon:** keep refusing it. The example is
illustrative, not normative, and the text is unambiguous. A writer who
copies the example gets this code.

**What changed:** one case in `tests/Unit/Cawg/IcaCredentialTest.php`
(AC6, amendment 2) pins the example's exact value. Before this step the
same rule was pinned by `example.org`.

**Measured:** with `isUri()` temporarily made to accept the example, the
test failed (1 failed, 18 passed); with the code as it is, 19 passed.
`vendor/bin/pest --parallel`: 2,560 passed, 1 skipped.
