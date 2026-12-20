# Step 632b — A third place that names now, masked in the CLI test

2026-12-20.

CI run 50590114000 (step 632, documentation only) failed on PHP 8.4 alone:
`CommandTest` "every corpus file, with and without settings" compares the
command's output with the library's for the same file, each judged at *now*.
The Android file's explanation reads "the intermediate AndroidClaimSigningCA
is not valid at <time> (valid from …)", with the time to the second
(`src/Trust/ChainCheck.php`). The two runs fell on either side of a second:
06:17:44 and 06:17:45. PHP 8.3 and 8.5 passed.

The test already masked two such places (an expired signer, a revocation
judged at now; runs 35714422755 and 35838310907). This is the third, masked
the same way. No code changed.

Measured: the two strings from the CI log are different before the mask and
the same after it (`php -r`); `CommandTest` passes.
