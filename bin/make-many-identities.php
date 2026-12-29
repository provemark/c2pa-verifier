<?php

declare(strict_types=1);

/*
 * Step 686 (SPEC-095 amendment 34): two hostile files with many identity assertions, for the time the identity
 * checks take. Made from tests/Fixtures/x509/x509-es256.png without a key: its identity assertion replaced by a
 * minimal envelope (an empty referenced_assertions, the sig_type "x", empty signature and pad1) and cloned as
 * cawg.identity__1 … __1300 in the active manifest; for the second file the claim gains 8,000 created_assertions
 * entries, each naming one of the clones with a hash of zero bytes. Nothing is signed again: the claim signature
 * fails, and every step is a failure, never a refusal, so every identity is checked.
 *   tests/Fixtures/cawg/many-identities.png        1,300 identities
 *   tests/Fixtures/cawg/many-identities-claim.png  the same, the claim with 8,000 more entries
 *
 * Usage: php bin/make-many-identities.php
 * Tooling, not the verification path.
 */

use Provemark\C2paVerifier\Cbor\CborBytes;
use Provemark\C2paVerifier\Cbor\CborDecoder;
use Provemark\C2paVerifier\Cbor\CborMap;
use Provemark\C2paVerifier\Cbor\CborTag;

require __DIR__.'/../vendor/autoload.php';

const MI_IDENTITIES = 1300;
const MI_ENTRIES = 8000;

/** A JUMBF box: a superbox with its description box's payload and its children, or a box with its payload. */
final class MiBox
{
    /** @param  list<MiBox>  $children */
    public function __construct(
        public string $type,
        public string $raw = '',
        public string $description = '',
        public ?string $label = null,
        public array $children = [],
    ) {}
}

/** @return list<MiBox> the boxes of $bytes */
function miBoxes(string $bytes): array
{
    $boxes = [];
    for ($at = 0; $at < strlen($bytes);) {
        $length = miU32($bytes, $at);
        $type = substr($bytes, $at + 4, 4);
        $payload = substr($bytes, $at + 8, $length - 8);
        if ($type === 'jumb') {
            $children = miBoxes($payload);
            $description = array_shift($children);
            assert($description instanceof MiBox);
            $raw = $description->raw;
            $label = (ord($raw[16]) & 2) !== 0 ? substr($raw, 17, (int) strpos($raw, "\0", 17) - 17) : null;
            $boxes[] = new MiBox('jumb', '', $raw, $label, $children);
        } else {
            $boxes[] = new MiBox($type, $payload);
        }
        $at += $length;
    }

    return $boxes;
}

function miU32(string $bytes, int $at): int
{
    $value = unpack('N', substr($bytes, $at, 4));
    assert(is_array($value) && is_int($value[1]));

    return $value[1];
}

function miWrite(MiBox $box): string
{
    if ($box->type !== 'jumb') {
        return pack('N', 8 + strlen($box->raw)).$box->type.$box->raw;
    }
    $payload = pack('N', 8 + strlen($box->description)).'jumd'.$box->description;
    foreach ($box->children as $child) {
        $payload .= miWrite($child);
    }

    return pack('N', 8 + strlen($payload)).'jumb'.$payload;
}

function miRelabel(MiBox $box, string $label): MiBox
{
    $raw = $box->description;

    return new MiBox('jumb', '', substr($raw, 0, 17).$label.substr($raw, (int) strpos($raw, "\0", 17)), $label, $box->children);
}

function miHead(int $major, int $n): string
{
    return match (true) {
        $n < 24 => pack('C', $major << 5 | $n),
        $n < 0x100 => pack('CC', $major << 5 | 24, $n),
        $n < 0x10000 => pack('Cn', $major << 5 | 25, $n),
        default => pack('CN', $major << 5 | 26, $n),
    };
}

function miCbor(mixed $value): string
{
    return match (true) {
        $value instanceof CborMap => miHead(5, count($value->entries)).implode('', array_map(static fn (int|string $k, mixed $v): string => miCbor($k).miCbor($v), array_keys($value->entries), $value->entries)),
        $value instanceof CborBytes => miHead(2, strlen($value->bytes)).$value->bytes,
        $value instanceof CborTag => miHead(6, $value->number).miCbor($value->value),
        is_array($value) => miHead(4, count($value)).implode('', array_map(miCbor(...), $value)),
        is_string($value) => miHead(3, strlen($value)).$value,
        is_int($value) => $value >= 0 ? miHead(0, $value) : miHead(1, -1 - $value),
        is_bool($value) => $value ? "\xf5" : "\xf4",
        $value === null => "\xf6",
        default => throw new RuntimeException('cannot encode '.get_debug_type($value)),
    };
}

/** @return array{0: int, 1: int} the offset and length of a PNG's caBX chunk */
function miStore(string $png): array
{
    for ($at = 8; $at < strlen($png); $at += 12 + miU32($png, $at)) {
        if (substr($png, $at + 4, 4) === 'caBX') {
            return [$at, miU32($png, $at)];
        }
    }
    throw new RuntimeException('no caBX chunk');
}

$root = dirname(__DIR__);
$png = (string) file_get_contents($root.'/tests/Fixtures/x509/x509-es256.png');
[$at, $length] = miStore($png);
$tree = miBoxes(substr($png, $at + 8, $length))[0];
$active = count($tree->children) - 1;
$manifest = $tree->children[$active];
$assertions = null;
$claim = null;
foreach ($manifest->children as $child) {
    if ($child->label === 'c2pa.assertions') {
        $assertions = $child;
    }
    if (str_starts_with((string) $child->label, 'c2pa.claim')) {
        $claim = $child;
    }
}
assert($assertions instanceof MiBox && $claim instanceof MiBox);
$identity = null;
foreach ($assertions->children as $box) {
    if ($box->label === 'cawg.identity') {
        $identity = $box;
    }
}
assert($identity instanceof MiBox && $identity->children !== []);
// the clones' content: the minimal envelope, in a box of their own (the original assertion stays as it is)
$content = $identity->children[0];
$minimal = new MiBox('jumb', '', $identity->description, $identity->label, [new MiBox($content->type, miCbor(new CborMap(['signer_payload' => new CborMap(['referenced_assertions' => [], 'sig_type' => 'x']), 'signature' => new CborBytes(''), 'pad1' => new CborBytes('')])))]);
for ($k = 1; $k <= MI_IDENTITIES; $k++) {
    $assertions->children[] = miRelabel($minimal, "cawg.identity__{$k}");
}
$write = static function () use ($tree, $png, $at, $length): string {
    $store = miWrite($tree);
    $chunk = 'caBX'.$store;

    return substr($png, 0, $at).pack('N', strlen($store)).$chunk.pack('N', crc32($chunk)).substr($png, $at + 12 + $length);
};
file_put_contents($root.'/tests/Fixtures/cawg/many-identities.png', $write());

assert($claim->children !== []);
$decoded = (new CborDecoder(keepMaps: true))->decode($claim->children[0]->raw);
assert($decoded instanceof CborMap);
$entries = $decoded->entries;
$key = isset($entries['created_assertions']) ? 'created_assertions' : 'assertions';
$list = $entries[$key];
assert(is_array($list) && array_is_list($list));
for ($k = 0; $k < MI_ENTRIES; $k++) {
    $list[] = new CborMap(['url' => 'self#jumbf=c2pa.assertions/cawg.identity__'.($k % MI_IDENTITIES + 1), 'hash' => new CborBytes(str_repeat("\0", 32))]);
}
$entries[$key] = $list;
$claim->children[0]->raw = miCbor(new CborMap($entries));
file_put_contents($root.'/tests/Fixtures/cawg/many-identities-claim.png', $write());
printf("written: %d identities; the second with %d more claim entries\n", MI_IDENTITIES, MI_ENTRIES);
