
| 671 | 2026-12-28 | **Review finding 4: an X.509 identity's `signer_payload` found in linear time** (SPEC-096 amendment 9). A copy of the rest per pair made it quadratic: 8,000 pairs and 8 MB took 7.2 s, now 0.014 s; `CborDecoder::decodePrefix` takes a start offset | [`notes/step-671-signer-payload-walk.md`](notes/step-671-signer-payload-walk.md) |
