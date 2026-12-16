# Step 615 — Two bounds an independent review asked for

*2026-12-16.* Before 0.13.1 is tagged, a Claude Code subagent that had not
written the code reviewed `v0.13.0..HEAD`. Each finding was run again here
before anything was changed. This step takes the two that a stranger without
a key can use; steps 616 and 617 take the rest.

| | before | after |
|---|---|---|
| a 13 MB list that the claim names 1,000 times | 30 s | 0.08 s |
| the same, 12,000 times | 376 s (the reviewer's run) | 0.23 s |
| a URI of 12 million slashes, under 256 MB | fatal out of memory | `Invalid`, 0.01 s |

The first was never released: it came with SPEC-094 (amendment 4). Step 614
had fixed the same fault for the parts and missed the claim's own
references. The second is in every release up to `0.13.0` (SPEC-045
amendment 3); the list gave it a second way in.

Two tests, both red first: 21 s where 2 s is allowed, and 41 MB of memory
where 24 MB is.
