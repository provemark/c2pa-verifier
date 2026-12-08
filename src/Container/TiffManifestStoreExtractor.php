<?php

declare(strict_types=1);

namespace Provemark\C2paVerifier\Container;

use Provemark\C2paVerifier\Support\MemoryBudget;

/**
 * TIFF tag 52545 → manifest store bytes (SPEC-093; C2PA 2.4 §A.3.6, 2.5
 * §14.5.2.7).
 *
 * The main IFD chain is walked from the header, classic TIFF (`II*\0`,
 * `MM\0*`) and BigTIFF (`II+\0`, `MM\0+`): per IFD its entry count, its
 * entries and its next-IFD offset, bounded (AC10) and with cycle detection
 * (AC6). Image data, strips, tiles and SubIFDs are never read. The store is
 * the value of tag 52545 (`0xCD41`), type 7 (`UNDEFINED`), taken from the
 * last main IFD, else from the first, as c2pa-rs does (AC4); a tag only in a
 * middle IFD is not looked for. More than one tag 52545 in the last and the
 * first IFD together is a fault (AC5, open question 1). The count must
 * equal the store's JUMBF LBox, and the store must be a `jumb` superbox
 * (AC6). Its range is the store; the count field beside it is the one
 * exclusion beyond the store TIFF allows (SPEC-069, TiffExclusionAllowance).
 *
 * @internal SPEC-025: not part of the public API. It may change, move or be
 * removed in any release; the contract is the nine classes named in the README.
 */
final readonly class TiffManifestStoreExtractor
{
    /** SPEC-024's bound on a manifest store, as every container's. */
    public const DEFAULT_MAX_STORE_LENGTH = 16 * 1024 * 1024;

    /** Main IFDs in the chain: more is a fault, as GIF's blocks and RIFF's chunks (AC10). */
    public const MAX_IFDS = 4096;

    /** Entries in one IFD: more is a fault, before they are read (AC10). */
    public const MAX_ENTRIES = 4096;

    public const TAG = 0xCD41;

    /** UNDEFINED (TIFF 6.0 §2): the only type the store may have. */
    private const TYPE_UNDEFINED = 7;

    /** LBox (4) + TBox (4): the least a JUMBF box can be. */
    private const BOX_HEADER_LENGTH = 8;

    public function __construct(
        public int $maxStoreLength = self::DEFAULT_MAX_STORE_LENGTH,
        private MemoryBudget $budget = new MemoryBudget,
    ) {}

    /**
     * @param  resource  $stream  a readable, seekable stream
     * @return ManifestStoreBytes|null null when neither the last nor the first main IFD holds tag 52545
     *
     * @throws ContainerException on every malformed case
     */
    public function extract($stream): ?ManifestStoreBytes
    {
        // whether tag 52545 had been found where it is read when a fault was thrown (SPEC-013 amendments 16 to 18)
        $reached = false;
        try {
            $entry = self::find($stream, $reached);
            if ($entry === null) {
                return null;
            }

            return $this->read($stream, $entry);
        } catch (ContainerException $e) {
            throw $e->withStoreReached($reached);
        }
    }

    /**
     * Where the store's entry is: its IFD, the entry's offset, its count field
     * (offset and width) and its value. Null when there is none to read.
     *
     * @param  resource  $stream
     * @return array{ifd: int, entry: int, countField: int, width: int, count: int, offset: int}|null
     *
     * @throws ContainerException when the chain cannot be walked, or holds more than one tag 52545
     */
    public static function locate($stream): ?array
    {
        $reached = false;

        return self::find($stream, $reached);
    }

    /**
     * @param  resource  $stream
     * @return array{ifd: int, entry: int, countField: int, width: int, count: int, offset: int}|null
     */
    private static function find($stream, bool &$reached): ?array
    {
        if (fseek($stream, 0) !== 0) {
            throw new ContainerException('cannot seek to the start of the TIFF');
        }
        $reader = new StreamReader($stream, 'IFD');
        $head = $reader->readExactly(8, 0, 'the header');
        $order = substr($head, 0, 2);
        if ($order !== 'II' && $order !== 'MM') {
            throw new ContainerException(sprintf('not a TIFF: the byte order is 0x%s, not II or MM', bin2hex($order)));
        }
        $le = $order === 'II';
        $magic = self::uint(substr($head, 2, 2), $le);
        if ($magic === 42) {
            $big = false;
            $first = self::uint(substr($head, 4, 4), $le);
        } elseif ($magic === 43) {
            $big = true;
            $offsetSize = self::uint(substr($head, 4, 2), $le);
            $reserved = self::uint(substr($head, 6, 2), $le);
            if ($offsetSize !== 8 || $reserved !== 0) {
                throw new ContainerException(sprintf('a BigTIFF header with offset size %d and reserved %d, not 8 and 0', $offsetSize, $reserved));
            }
            $first = self::uint($reader->readExactly(8, 8, 'the first IFD offset'), $le);   // straight after the header
        } else {
            throw new ContainerException(sprintf('not a TIFF: the version is %d, not 42 or 43', $magic));
        }
        $width = $big ? 8 : 4;              // a count, a value or an offset
        $countSize = $big ? 8 : 2;          // an IFD's entry count
        $entrySize = $big ? 20 : 12;        // tag (2), type (2), count, value
        $end = $reader->end();

        // tag 52545's entries in the first IFD and in the IFD being read, at most two of each:
        // only those two IFDs are read for a store (AC4), and two already make AC5's fault, so
        // nothing more is kept, whatever the file holds (amendment 3)
        /** @var list<array{entry: int, type: int, count: int, offset: int}> $firstTags */
        $firstTags = [];
        /** @var list<array{entry: int, type: int, count: int, offset: int}> $lastTags */
        $lastTags = [];
        $ifds = 0;
        $seen = [];
        $spans = [];   // the IFDs read, as [start, end) sorted by start: none may overlap another (amendment 2 B)
        for ($at = $first; $at !== 0;) {
            if ($ifds >= self::MAX_IFDS) {
                throw new ContainerException(sprintf('more than %d IFDs in the chain (offset %d)', self::MAX_IFDS, $at));
            }
            if (isset($seen[$at])) {
                throw new ContainerException(sprintf('the IFD chain returns to offset %d: a cycle', $at));
            }
            $seen[$at] = true;
            if ($at < 0 || $at >= $end) {
                throw new ContainerException(sprintf('IFD %d is at offset %d, past the end of the %d-byte file', $ifds, $at, $end));
            }
            $reader->seek($at);
            $n = self::uint($reader->readExactly($countSize, $at, 'an IFD entry count'), $le);
            if ($n < 0 || $n > self::MAX_ENTRIES) {   // a count above PHP_INT_MAX reads as -1 (amendment 2 A)
                throw new ContainerException(sprintf('IFD %d at offset %d declares %s entries, more than %d', $ifds, $at, $n < 0 ? 'more than 2^63' : (string) $n, self::MAX_ENTRIES));
            }
            self::claim($spans, $at, $at + $countSize + $n * $entrySize + $width, $ifds);
            $body = $reader->readExactly($n * $entrySize + $width, $at + $countSize, 'an IFD');
            $found = [];
            for ($i = 0; $i < $n && count($found) < 2; $i++) {
                $e = $i * $entrySize;
                if (self::uint(substr($body, $e, 2), $le) === self::TAG) {
                    $found[] = [
                        'entry' => $at + $countSize + $e,
                        'type' => self::uint(substr($body, $e + 2, 2), $le),
                        'count' => self::uint(substr($body, $e + 4, $width), $le),
                        'offset' => self::uint(substr($body, $e + 4 + $width, $width), $le),
                    ];
                }
            }
            if ($ifds === 0) {
                $firstTags = $found;
            }
            $lastTags = $found;
            $ifds++;
            $at = self::uint(substr($body, $n * $entrySize, $width), $le);
        }
        if ($ifds === 0) {
            throw new ContainerException('the TIFF has no IFD');
        }

        $last = $ifds - 1;
        $index = $lastTags !== [] ? $last : ($firstTags !== [] ? 0 : null);
        if ($index === null) {
            return null;   // no tag in the last or the first IFD; one in a middle IFD is not looked for (AC4)
        }
        $reached = true;
        // the IFDs a store is read from: the last and the first; a middle IFD is not looked at (AC4)
        $all = [];
        foreach ($last === 0 ? [0 => $firstTags] : [0 => $firstTags, $last => $lastTags] as $i => $found) {
            foreach ($found as $tag) {
                $all[] = sprintf('IFD %d (entry at offset %d)', $i, $tag['entry']);
            }
        }
        if (count($all) > 1) {
            throw new ContainerException(sprintf('tag 52545 appears more than once, in %s; a TIFF carries at most one manifest store', implode(', ', $all)));
        }
        $tag = ($index === 0 ? $firstTags : $lastTags)[0];
        if ($tag['type'] !== self::TYPE_UNDEFINED) {
            throw new ContainerException(sprintf('tag 52545 in IFD %d has type %d, not 7 (UNDEFINED) (entry at offset %d)', $index, $tag['type'], $tag['entry']));
        }

        return ['ifd' => $index, 'entry' => $tag['entry'], 'countField' => $tag['entry'] + 4, 'width' => $width, 'count' => $tag['count'], 'offset' => $tag['offset']];
    }

    /**
     * Records the bytes of IFD $index, [$start, $end), among those already read,
     * or throws when they overlap one of them (amendment 2 B): each byte of the
     * chain is then read once, and the walk costs no more than the file is long.
     *
     * A span is never empty (the smallest IFD is 6 bytes, 16 in BigTIFF), which
     * the test against the two neighbours relies on.
     *
     * @param  list<array{int, int}>  $spans  sorted by start, none overlapping, none empty
     */
    private static function claim(array &$spans, int $start, int $end, int $index): void
    {
        $low = 0;
        $high = count($spans);
        while ($low < $high) {   // the first span that starts at or after $start
            $mid = intdiv($low + $high, 2);
            if ($spans[$mid][0] < $start) {
                $low = $mid + 1;
            } else {
                $high = $mid;
            }
        }
        foreach ([$low - 1, $low] as $i) {
            if (isset($spans[$i]) && $spans[$i][0] < $end && $start < $spans[$i][1]) {
                throw new ContainerException(sprintf('IFD %d at [%d, %d) overlaps an IFD already read at [%d, %d); each IFD has bytes of its own', $index, $start, $end, $spans[$i][0], $spans[$i][1]));
            }
        }
        array_splice($spans, $low, 0, [[$start, $end]]);
    }

    /**
     * The store the entry points at, checked against its count.
     *
     * @param  resource  $stream
     * @param  array{ifd: int, entry: int, countField: int, width: int, count: int, offset: int}  $entry
     */
    private function read($stream, array $entry): ManifestStoreBytes
    {
        ['count' => $count, 'offset' => $offset, 'entry' => $at] = $entry;
        if ($count > $this->maxStoreLength) {
            throw new ContainerException(sprintf('the store of tag 52545, %d bytes, exceeds the limit of %d bytes (entry at offset %d)', $count, $this->maxStoreLength, $at));
        }
        if ($count >= 0 && $count <= $entry['width']) {   // the value field holds the bytes themselves (amendment 2 C)
            throw new ContainerException(sprintf('the value of tag 52545 is %d bytes, inline in the entry\'s %d-byte value field: no manifest store is that small (entry at offset %d)', $count, $entry['width'], $at));
        }
        if ($count < self::BOX_HEADER_LENGTH) {
            throw new ContainerException(sprintf('the store of tag 52545 is %d bytes, shorter than the %d-byte box header (entry at offset %d)', $count, self::BOX_HEADER_LENGTH, $at));
        }
        $reader = new StreamReader($stream, 'IFD');
        if ($offset < 0 || $offset + $count > $reader->end()) {
            throw new ContainerException(sprintf('the store of tag 52545, %d bytes at offset %d, runs past the end of the %d-byte file (entry at offset %d)', $count, $offset, $reader->end(), $at));
        }
        if (! $this->budget->allows($count)) {
            throw new ContainerException(sprintf(
                'the store of tag 52545, %d bytes, does not fit this host: %d bytes of memory remain. '
                .'The file was not examined, so this is not a judgement about it (entry at offset %d)',
                $count,
                $this->budget->remainingBytes() ?? 0,
                $at,
            ));
        }
        $reader->seek($offset);
        $store = $reader->readExactly($count, $offset, 'the manifest store');
        /** @var array{1: int} $lBox */
        $lBox = unpack('N', $store);
        if ($lBox[1] !== $count) {
            throw new ContainerException(sprintf('LBox %d differs from the count %d of tag 52545 (store at offset %d)', $lBox[1], $count, $offset));
        }
        if (substr($store, 4, 4) !== 'jumb') {
            throw new ContainerException(sprintf('the store of tag 52545 is not a JUMBF superbox: its box type is 0x%s, not jumb (store at offset %d)', bin2hex(substr($store, 4, 4)), $offset));
        }

        return new ManifestStoreBytes($store, [['start' => $offset, 'length' => $count]]);
    }

    /** An unsigned integer of 2, 4 or 8 bytes in the file's byte order; one above PHP_INT_MAX reads as -1. */
    private static function uint(string $bytes, bool $le): int
    {
        if (! $le) {
            $bytes = strrev($bytes);
        }
        /** @var array{1: int} $v */
        $v = unpack(match (strlen($bytes)) {
            2 => 'v',
            4 => 'V',
            default => 'P',
        }, $bytes);

        return $v[1] < 0 ? -1 : $v[1];
    }
}
