# Step 703: `provider.name` as a natural language string

**Date:** 2026-12-29. **Spec:** SPEC-095 amendment 44 (open question 5).
**Decided by:** Maurice van Loon, 2026-12-29.

## The rule

CAWG 1.4 §8.1.2.5: a verified identity's `provider.name` "MUST be a
natural language string". The glossary (§3) defines that as one string, or
"a JSON or CBOR map" read as VC data model §10.1 (in 2.0, §11.1, "Language
and Base Direction"), which "MUST resolve to a non-empty sequence of UTF-8
characters for all supported languages".

Only a non-empty string was taken, so a credential that names its provider
in several languages was `cawg.ica.verified_identities.invalid`.

## What is taken now

| form | example | rule |
|---|---|---|
| one string | `"Example"` | non-empty |
| a language value object | `{"@value": "Voorbeeld", "@language": "nl"}` | only `@value`, `@language`, `@direction`; `@value` non-empty; `@language` a BCP 47 tag; `@direction` `ltr` or `rtl` |
| a language map | `{"en": "Example", "nl": "Voorbeeld"}` | one entry at least; each key a BCP 47 tag, each value non-empty |

VC §11.1 also allows an array of language value objects. That is no map,
and the CAWG glossary names only a string or a map, so it stays refused.

BCP 47 is checked by the `langtag` and `privateuse` productions of RFC 5646
§2.1. The irregular grandfathered tags (`i-klingon` and the like) are not
taken.

In `identities()` the provider's name is the `@value`, or the value of a
language map's first entry. The JSON report shows the credential as signed.

## Measured

- Red first: the five map forms and the report case. Green after.
- One test case of mine was wrong: `english` is a well-formed BCP 47 tag
  (a language subtag may have 4 to 8 letters). It is `en_GB` now.
- The corpus before and after: 3,927 and 2,618 runs a side; nothing moves.
- `pest --parallel`: 2,529 passed, 1 skipped; PHPStan clean.
