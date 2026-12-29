# Step 692: RFC 3339 ranges

**Date:** 2026-12-29. **Spec:** SPEC-095 amendment 40. **Found by:** the
second review after step 681 (S4).

An identity claims aggregation credential carries three kinds of date-time,
all RFC 3339: `validFrom`, `validUntil` (or their data model 1.1 names) and
each verified identity's `verifiedAt`. The reader checked the shape and the
date, but took any two digits in an offset (`+99:99`) and a second 60 at any
minute.

## Now

- An offset's hour is 00–23 and its minute 00–59 (RFC 3339 §5.6,
  `time-numoffset`).
- Second 60 is read only at a leap second (§5.6, §5.7): 23:59:60 UTC at the
  end of a day on which IERS inserted one. There have been 27, from 1972 to
  2016; the list in the code is equal to the system's own
  `zoneinfo/leapseconds`. A leap second is read as its 59th second, as
  before; Unix time has no 60th.

Should IERS insert another, a date at it is refused until the list is
updated. That gives a wrong `Invalid`, never a wrong `Valid`.

## Measured

- Red first: 8 of the 14 new cases failed on the old code.
- The corpus before and after: 3,924 runs a side; nothing moves.
- `pest --parallel`: 2,480 passed, 1 skipped.
