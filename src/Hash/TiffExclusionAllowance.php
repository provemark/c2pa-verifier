<?php

declare(strict_types=1);

namespace Provemark\C2paVerifier\Hash;

use Provemark\C2paVerifier\Container\ContainerException;
use Provemark\C2paVerifier\Container\TiffManifestStoreExtractor;

/**
 * TIFF's allowance (SPEC-093 AC8, SPEC-069): an exclusion beyond the manifest
 * store may lie only on the count field of the IFD entry that holds it — four
 * bytes, eight in BigTIFF — as C2PA 2.4 §18.5.5 asks and c2patool writes
 * (measured in steps 595 and 598). Nowhere else: in a BigTIFF that c2patool
 * signed with the exclusion on another entry (contentauth/c2pa-rs issue 3181)
 * the exclusion is refused.
 *
 * The entry is found by the extractor's own walk; a chain that cannot be
 * walked throws, and the caller allows nothing.
 *
 * @internal SPEC-025: not part of the public API. It may change, move or be
 * removed in any release; the contract is the nine classes named in the README.
 */
final readonly class TiffExclusionAllowance implements ExclusionAllowance
{
    public function format(): string
    {
        return 'TIFF';
    }

    public function rule(): string
    {
        return 'in TIFF an exclusion beyond the manifest store may lie only on the count field of the IFD entry that holds the store (C2PA 2.4 §18.5.5)';
    }

    public function unsigned(): string
    {
        return 'they are the count of the IFD entry that holds the manifest store, checked against the store\'s own length';
    }

    public function regions($stream): array
    {
        if (! is_resource($stream)) {
            throw new ContainerException('cannot read the TIFF');
        }
        $entry = TiffManifestStoreExtractor::locate($stream);
        if ($entry === null) {
            throw new ContainerException('the TIFF has no tag 52545 in its last or first IFD, so it has no count field to exclude');
        }
        if (fseek($stream, 0, SEEK_END) !== 0) {
            throw new ContainerException('cannot seek to the end of the TIFF');
        }
        $end = (int) ftell($stream);
        $field = $entry['countField'];
        $after = $field + $entry['width'];

        return [
            new ExclusionRegion(0, $field, 'the TIFF before the count field of tag 52545', false),
            new ExclusionRegion($field, $entry['width'], sprintf('the count field of tag 52545 in IFD %d', $entry['ifd']), true),
            new ExclusionRegion($after, max(0, $end - $after), 'the TIFF after the count field of tag 52545', false),
        ];
    }
}
