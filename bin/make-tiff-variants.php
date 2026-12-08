<?php

declare(strict_types=1);

/*
 * Step 598 (SPEC-093): the TIFF fixtures.
 *
 *   php bin/make-tiff-variants.php sources
 *       writes the unsigned TIFFs: tests/Fixtures/fixture-unsigned.tif and,
 *       under tests/Fixtures/tiff/, unsigned-be.tif, unsigned-big.tif,
 *       multi-unsigned.tif and unsigned-big-multi.tif. Each is written here,
 *       byte by byte: small RGB images, uncompressed, one strip per page, the
 *       baseline tags of TIFF 6.0 §8 and nothing else.
 *
 *   (then sign them with c2patool, as tests/Fixtures/tiff/README.md says)
 *
 *   php bin/make-tiff-variants.php variants
 *       derives the variants under tests/Fixtures/tiff/ from the signed
 *       files. Each changes one field or moves one entry, nothing else.
 *
 * C2PA 2.4 §A.3.6 puts the store in the value of tag 52545 (0xCD41), type 7;
 * §18.5.5 excludes the entry's count from the data hash. Run from the
 * repository root; prints the SHA-256 of every file it writes. Tooling, not
 * product code.
 */

const TIFF_DIR = __DIR__.'/../tests/Fixtures/tiff';
const FIXTURES = __DIR__.'/../tests/Fixtures';
const C2PA_TAG = 0xCD41;

/** @var list<string> $argv */
$mode = $argv[1] ?? '';

/**
 * One unsigned TIFF: $pages RGB images of $w × $h, written in $order ('II' or
 * 'MM'), classic or BigTIFF. Layout per page: pixel data, the values that do
 * not fit in an entry, the IFD. Tags in ascending order (TIFF 6.0 §2).
 */
function tiffWrite(int $pages, int $w, int $h, string $order, bool $big): string
{
    $le = $order === 'II';
    $u16 = static fn (int $v): string => pack($le ? 'v' : 'n', $v);
    $u32 = static fn (int $v): string => pack($le ? 'V' : 'N', $v);
    $u64 = static fn (int $v): string => pack($le ? 'P' : 'J', $v);
    $off = static fn (int $v): string => $big ? $u64($v) : $u32($v);

    $out = $order.($big ? $u16(43).$u16(8).$u16(0).$u64(0) : $u16(42).$u32(0));
    $firstIfdField = $big ? 8 : 4;
    $previousNextField = $firstIfdField;
    for ($p = 0; $p < $pages; $p++) {
        $pixels = '';
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $pixels .= chr(($x * 16 + $p * 60) & 0xFF).chr(($y * 16) & 0xFF).chr((($x + $y) * 8 + $p * 90) & 0xFF);
            }
        }
        $stripAt = strlen($out);
        $out .= $pixels;
        if (strlen($out) % 2 === 1) {
            $out .= "\0";
        }
        // tag => [type, count, value bytes]
        $entries = [
            256 => [3, 1, $u16($w)],
            257 => [3, 1, $u16($h)],
            258 => [3, 3, $u16(8).$u16(8).$u16(8)],
            259 => [3, 1, $u16(1)],
            262 => [3, 1, $u16(2)],
            273 => [4, 1, $u32($stripAt)],
            277 => [3, 1, $u16(3)],
            278 => [3, 1, $u16($h)],
            279 => [4, 1, $u32(strlen($pixels))],
            282 => [5, 1, $u32(72).$u32(1)],
            283 => [5, 1, $u32(72).$u32(1)],
            296 => [3, 1, $u16(2)],
        ];
        $inline = $big ? 8 : 4;
        $external = [];
        foreach ($entries as $tag => [$type, $count, $value]) {
            if (strlen($value) > $inline) {
                $external[$tag] = strlen($out);
                $out .= $value;
                if (strlen($out) % 2 === 1) {
                    $out .= "\0";
                }
            }
        }
        $ifdAt = strlen($out);
        $out = substr($out, 0, $previousNextField).$off($ifdAt).substr($out, $previousNextField + ($big ? 8 : 4));
        $ifd = $big ? $u64(count($entries)) : $u16(count($entries));
        foreach ($entries as $tag => [$type, $count, $value]) {
            $field = isset($external[$tag]) ? $off($external[$tag]) : str_pad($value, $inline, "\0");
            $ifd .= $u16($tag).$u16($type).($big ? $u64($count) : $u32($count)).$field;
        }
        $previousNextField = $ifdAt + strlen($ifd);
        $ifd .= $off(0);
        $out .= $ifd;
    }

    return $out;
}

/**
 * The main IFD chain of a TIFF: per IFD its offset, its entries (tag, type,
 * count, value field, and where the entry starts) and where its next-IFD
 * field is.
 *
 * @return array{le: bool, big: bool, ifds: list<array{at: int, next_field: int, next: int, entries: list<array{at: int, tag: int, type: int, count: int, value: int}>}>}
 */
function tiffMap(string $d): array
{
    $le = substr($d, 0, 2) === 'II';
    $rd = static function (int $o, int $n) use ($d, $le): int {
        $b = substr($d, $o, $n);
        if (strlen($b) !== $n) {
            throw new RuntimeException("read past the end at {$o}");
        }
        if (! $le) {
            $b = strrev($b);
        }
        $v = 0;
        for ($i = $n - 1; $i >= 0; $i--) {
            $v = $v * 256 + ord($b[$i]);
        }

        return $v;
    };
    $big = $rd(2, 2) === 43;
    $w = $big ? 8 : 4;
    $at = $rd($big ? 8 : 4, $w);
    $ifds = [];
    $seen = [];
    while ($at !== 0 && ! isset($seen[$at])) {
        $seen[$at] = true;
        $n = $rd($at, $big ? 8 : 2);
        $entries = [];
        for ($i = 0; $i < $n; $i++) {
            $e = $at + ($big ? 8 : 2) + $i * ($big ? 20 : 12);
            $entries[] = ['at' => $e, 'tag' => $rd($e, 2), 'type' => $rd($e + 2, 2), 'count' => $rd($e + 4, $w), 'value' => $rd($e + 4 + $w, $w)];
        }
        $nextField = $at + ($big ? 8 : 2) + $n * ($big ? 20 : 12);
        $next = $rd($nextField, $w);
        $ifds[] = ['at' => $at, 'next_field' => $nextField, 'next' => $next, 'entries' => $entries];
        $at = $next;
    }

    return ['le' => $le, 'big' => $big, 'ifds' => $ifds];
}

/** Overwrites $width bytes at $at with $value in the file's byte order. */
function tiffPut(string $d, int $at, int $width, int $value, bool $le): string
{
    $b = '';
    for ($i = 0; $i < $width; $i++) {
        $b .= chr(($value >> (8 * $i)) & 0xFF);
    }
    if (! $le) {
        $b = strrev($b);
    }

    return substr($d, 0, $at).$b.substr($d, $at + $width);
}

/**
 * The C2PA entry: [ifd index, entry].
 *
 * @param  array{le: bool, big: bool, ifds: list<array{at: int, next_field: int, next: int, entries: list<array{at: int, tag: int, type: int, count: int, value: int}>}>}  $map
 * @return array{int, array{at: int, tag: int, type: int, count: int, value: int}}
 */
function tiffC2pa(array $map): array
{
    foreach ($map['ifds'] as $i => $ifd) {
        foreach ($ifd['entries'] as $e) {
            if ($e['tag'] === C2PA_TAG) {
                return [$i, $e];
            }
        }
    }
    throw new RuntimeException('no C2PA entry');
}

/**
 * Appends a copy of IFD $index with $entries (classic TIFF), its next-IFD
 * field as given, and points $pointerField at it. Returns the new file.
 *
 * @param  array{le: bool, big: bool, ifds: list<array{at: int, next_field: int, next: int, entries: list<array{at: int, tag: int, type: int, count: int, value: int}>}>}  $map
 * @param  list<array{tag: int, type: int, count: int, value: int}>  $entries
 */
function tiffAppendIfd(string $d, array $map, array $entries, int $next, int $pointerField): string
{
    if ($map['big']) {
        throw new RuntimeException('classic TIFF only');
    }
    usort($entries, static fn (array $a, array $b): int => $a['tag'] <=> $b['tag']);
    if (strlen($d) % 2 === 1) {
        $d .= "\0";
    }
    $at = strlen($d);
    $le = $map['le'];
    $ifd = pack($le ? 'v' : 'n', count($entries));
    foreach ($entries as $e) {
        $ifd .= pack($le ? 'vvVV' : 'nnNN', $e['tag'], $e['type'], $e['count'], $e['value']);
    }
    $ifd .= pack($le ? 'V' : 'N', $next);
    $d .= $ifd;

    return tiffPut($d, $pointerField, 4, $at, $le);
}

function write(string $path, string $bytes): void
{
    if (file_put_contents($path, $bytes) !== strlen($bytes)) {
        throw new RuntimeException("cannot write {$path}");
    }
    printf("%s  %s  %d\n", hash('sha256', $bytes), substr($path, strlen(FIXTURES) + 1), strlen($bytes));
}

function read(string $path): string
{
    $d = file_get_contents($path);
    if ($d === false) {
        throw new RuntimeException("cannot read {$path}");
    }

    return $d;
}

if ($mode === 'sources') {
    if (! is_dir(TIFF_DIR) && ! mkdir(TIFF_DIR)) {
        throw new RuntimeException('cannot create '.TIFF_DIR);
    }
    write(FIXTURES.'/fixture-unsigned.tif', tiffWrite(1, 16, 16, 'II', false));
    write(TIFF_DIR.'/unsigned-be.tif', tiffWrite(1, 16, 16, 'MM', false));
    write(TIFF_DIR.'/unsigned-big.tif', tiffWrite(1, 16, 16, 'II', true));
    write(TIFF_DIR.'/multi-unsigned.tif', tiffWrite(3, 16, 16, 'II', false));
    write(TIFF_DIR.'/unsigned-big-multi.tif', tiffWrite(3, 16, 16, 'II', true));
    exit(0);
}

if ($mode !== 'variants') {
    fwrite(STDERR, "usage: php bin/make-tiff-variants.php sources|variants\n");
    exit(2);
}

$signed = read(FIXTURES.'/fixture-signed.tif');
$map = tiffMap($signed);
[$ci, $c] = tiffC2pa($map);
$w = $map['big'] ? 8 : 4;
$le = $map['le'];
$storeAt = $c['value'];
$storeLen = $c['count'];
$countField = $c['at'] + 4;
$offsetField = $c['at'] + 4 + $w;

// ---- AC6: a malformed entry ----
write(TIFF_DIR.'/type-1.tif', tiffPut($signed, $c['at'] + 2, 2, 1, $le));
write(TIFF_DIR.'/count-plus-1.tif', tiffPut($signed, $countField, $w, $storeLen + 1, $le).'X');
write(TIFF_DIR.'/count-minus-1.tif', tiffPut($signed, $countField, $w, $storeLen - 1, $le));
write(TIFF_DIR.'/offset-past-end.tif', tiffPut($signed, $offsetField, $w, strlen($signed) + 16, $le));
$jumb = strpos($signed, 'jumb', $storeAt);
if ($jumb !== $storeAt + 4) {
    throw new RuntimeException('the store does not start with a jumb box');
}
write(TIFF_DIR.'/not-jumbf.tif', substr($signed, 0, $jumb).'junk'.substr($signed, $jumb + 4));

// ---- AC7: left to the hash ----
$image = $map['ifds'][0]['entries'];
$strip = null;
foreach ($image as $e) {
    if ($e['tag'] === 273) {
        $strip = $e['value'];
    }
}
if ($strip === null) {
    throw new RuntimeException('no StripOffsets');
}
write(TIFF_DIR.'/flip-image.tif', substr($signed, 0, $strip + 100).chr(ord($signed[$strip + 100]) ^ 1).substr($signed, $strip + 101));
write(TIFF_DIR.'/trailing-bytes.tif', $signed.str_repeat("\0", 16));
// The IFD copied behind the store and the header pointed at it: the store is no longer last.
$ifd0 = $map['ifds'][0];
write(TIFF_DIR.'/store-not-last.tif', tiffAppendIfd($signed, $map, $ifd0['entries'], $ifd0['next'], 4));

// ---- AC9: one flipped byte in the entry or the store ----
// The count's second-lowest byte: its lowest, flipped, is count-minus-1.tif again.
$lowCount = $le ? $countField + 1 : $countField + $w - 2;
$lowOffset = $le ? $offsetField : $offsetField + $w - 1;
write(TIFF_DIR.'/flip-count.tif', substr($signed, 0, $lowCount).chr(ord($signed[$lowCount]) ^ 1).substr($signed, $lowCount + 1));
write(TIFF_DIR.'/flip-offset.tif', substr($signed, 0, $lowOffset).chr(ord($signed[$lowOffset]) ^ 1).substr($signed, $lowOffset + 1));
// Inside the actions assertion's content (its digitalSourceType URI), so the assertion's hashed URI breaks, not the claim.
$mid = strpos($signed, 'algorithmicMedia', $storeAt);
if ($mid === false || $mid >= $storeAt + $storeLen) {
    throw new RuntimeException('no digitalSourceType in the store');
}
write(TIFF_DIR.'/flip-store.tif', substr($signed, 0, $mid).chr(ord($signed[$mid]) ^ 1).substr($signed, $mid + 1));

// ---- AC5: the tag twice in one IFD ----
write(TIFF_DIR.'/two-in-one-ifd.tif', tiffAppendIfd($signed, $map, [...$ifd0['entries'], $c], $ifd0['next'], 4));

// ---- the multi-page file: AC4, AC5, AC6 (chain) ----
$multi = read(TIFF_DIR.'/multi.tif');
$mm = tiffMap($multi);
[$mi, $mc] = tiffC2pa($mm);
$last = count($mm['ifds']) - 1;
if ($mi !== $last || count($mm['ifds'][$last]['entries']) !== 1) {
    throw new RuntimeException('multi.tif: expected the tag alone in the last IFD');
}
$beforeLast = $mm['ifds'][$last - 1];
$unlinked = tiffPut($multi, $beforeLast['next_field'], 4, 0, $mm['le']);
$m0 = $mm['ifds'][0];
// AC4: the tag in IFD0 (a rewritten IFD0 appended), the store-only IFD unlinked.
write(TIFF_DIR.'/store-in-first.tif', tiffAppendIfd($unlinked, $mm, [...$m0['entries'], $mc], $m0['next'], 4));
// AC4: the tag only in IFD 1, the store-only IFD unlinked.
$m1 = $mm['ifds'][1];
write(TIFF_DIR.'/store-in-middle.tif', tiffAppendIfd($unlinked, $mm, [...$m1['entries'], $mc], $m1['next'], $m0['next_field']));
// AC5: the tag in IFD0 and in the last IFD.
write(TIFF_DIR.'/two-tags.tif', tiffAppendIfd($multi, $mm, [...$m0['entries'], $mc], $m0['next'], 4));
// AC6: IFD 1 points back at IFD 0; IFD 1 points past the end.
write(TIFF_DIR.'/ifd-cycle.tif', tiffPut($multi, $m1['next_field'], 4, $m0['at'], $mm['le']));
write(TIFF_DIR.'/ifd-past-end.tif', tiffPut($multi, $m1['next_field'], 4, strlen($multi) + 64, $mm['le']));

// ---- BigTIFF: AC6 header ----
$big = read(TIFF_DIR.'/big.tif');
write(TIFF_DIR.'/bad-bigtiff-header.tif', substr($big, 0, 4).($big[0] === 'I' ? "\x04\x00" : "\x00\x04").substr($big, 6));
