# Probes for the multi-asset hash (SPEC-094, step 612)

Made by `bin/make-multi-asset-variants.php <c2patool-0.29.1>`: the JPEG
fixture's image without its thumbnail (or the PNG's), a second part of 50
bytes of text that has to be there, and a last part of 48 bytes that is
optional. The manifest has a `c2pa.hash.data` over the whole file, a
`c2pa.hash.data.part` for each part and a `c2pa.hash.multi-asset` that lists
them. Each probe changes what its name says and is signed under a throw-away
root (`probe-root.settings.json`; the keys were deleted).

Three probes are built otherwise (step 613): `image-in-two` and
`store-in-two-parts` split the image itself, and `exclusion-at-exif-place`
has an Exif segment in the image and leaves the same places out of the
second part.

Every file is delivered **without its last part**, so that the whole-file
hash fails and the list decides. `complete`, `png-complete` and
`update-complete` are the controls that still have it.

`google-pixel.settings.json` holds the two Google intermediates of
`../trust/`, each in an entry of its own kind. The variants of
`../writers/google-20250919-pixel10-npld-picnic-table.jpg` are made in the
test and not kept.

`c2patool` 0.29.1's answers are under `../c2patool/multi-asset/`.
SPEC-094 amendments 1 and 2 name every probe on which this verifier differs.
