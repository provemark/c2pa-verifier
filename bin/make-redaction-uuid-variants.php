<?php

declare(strict_types=1);

/*
 * Build the fixtures of SPEC-035 amendment 8 (step 588): a redacted
 * assertion kept as a placeholder, one UUID content box holding the C2PA
 * Redaction UUID and only zeros (C2PA 2.5 §14.10.3), and the shapes that
 * stay refused.
 *
 * Every file starts from tests/Fixtures/redactions/redacted-with-action.png,
 * a child that redacts its parent's com.example.secret (the box removed).
 * No key is involved and nothing is re-signed:
 *
 *   - zeroed, non-zero, other-uuid: an assertion box labelled
 *     com.example.secret is planted at the end of the parent's assertion
 *     store; the child's COSE `pad` (an unprotected header, outside the
 *     signature) shrinks by the same number of bytes, so the store, the
 *     caBX chunk and the child's data hash keep their length;
 *   - not-redacted: the content of the parent's c2pa.thumbnail.claim, which
 *     nothing redacts, is replaced by a placeholder of the same length.
 *
 * Run:   php bin/make-redaction-uuid-variants.php <c2patool-0.29.0>
 *
 * Writes:
 *   tests/Fixtures/redaction-uuid/<probe>.png
 *   tests/Fixtures/c2patool/redaction-uuid/<probe>--0.29.0.json (or .error.txt)
 */

require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/variant-helpers.php';

use Provemark\C2paVerifier\Jumbf\ContentBox;
use Provemark\C2paVerifier\Jumbf\JumbfParser;

$root = dirname(__DIR__);
$tool = $argv[1] ?? '';
if (! is_file($tool)) {
    fwrite(STDERR, "usage: php bin/make-redaction-uuid-variants.php <c2patool-0.29.0>\n");
    exit(2);
}
$from = "{$root}/tests/Fixtures/redactions/redacted-with-action.png";
$settings = "{$root}/tests/Fixtures/redactions/probe-root.settings.json";
$out = "{$root}/tests/Fixtures/redaction-uuid";
$oracles = "{$root}/tests/Fixtures/c2patool/redaction-uuid";
foreach ([$out, $oracles] as $dir) {
    if (! is_dir($dir) && ! mkdir($dir, 0o755, true)) {
        throw new RuntimeException("cannot create {$dir}");
    }
}

const REDACTION_UUID = 'caa98eee9d4df80e86ad4dffca263973';

/** @return array{0: int, 1: int}  the caBX chunk's data offset and length */
$cabx = static function (string $png): array {
    $p = 8;
    while ($p < strlen($png)) {
        $length = bU32($png, $p);
        if (substr($png, $p + 4, 4) === 'caBX') {
            return [$p + 8, $length];
        }
        $p += 12 + $length;
    }
    throw new RuntimeException('no caBX chunk');
};
$withStore = static function (string $png, string $store) use ($cabx): string {
    [$at, $length] = $cabx($png);
    if (strlen($store) !== $length) {
        throw new RuntimeException('the store changed length');
    }

    return substr($png, 0, $at).$store.pack('N', crc32('caBX'.$store)).substr($png, $at + $length + 4);
};
$uuidBox = static fn (string $id, string $data): string => pack('N', 8 + 16 + strlen($data)).'uuid'.hex2bin($id).$data;

$png = (string) file_get_contents($from);
[$at, $length] = $cabx($png);
$store = substr($png, $at, $length);
$manifests = (new JumbfParser)->parse($store)->superboxes();
$parent = $manifests[0];
$child = $manifests[count($manifests) - 1];
$assertions = $parent->child('c2pa.assertions') ?? throw new RuntimeException('the parent has no assertion store');
$signature = $child->child('c2pa.signature') ?? throw new RuntimeException('the child has no signature box');
$coseBox = $signature->contentBoxes()[0] ?? throw new RuntimeException('the signature box is empty');

/** An assertion box labelled com.example.secret holding $content, planted in the parent; the child's pad pays for it. */
$plant = static function (string $content) use ($store, $parent, $assertions, $child, $signature, $coseBox): string {
    $label = "com.example.secret\0";
    $description = 'jumd'.hex2bin('75756964001100108000'.'00aa00389b71').chr(0x03).$label;
    $description = pack('N', 4 + strlen($description)).$description;
    $box = 'jumb'.$description.$content;
    $box = pack('N', 4 + strlen($box)).$box;
    $n = strlen($box);

    // the pad: "pad" as a text key, then a byte string with a two-byte length
    $cose = $coseBox->offset + 8;
    $key = bFind($store, "\x63pad\x59", $cose, $coseBox->offset + $coseBox->length);
    $padLength = (int) hexdec(bin2hex(substr($store, $key + 5, 2)));
    if ($padLength < $n) {
        throw new RuntimeException("the pad holds {$padLength} bytes, fewer than {$n}");
    }
    $pad = substr($store, $key + 7, $padLength);
    if (trim($pad, "\0") !== '') {
        throw new RuntimeException('the pad is not zeros');
    }
    $store = bSplice($store, $key + 5, 2 + $padLength, pack('n', $padLength - $n).str_repeat("\0", $padLength - $n), [$coseBox->offset, $signature->offset, $child->offset]);
    $end = $assertions->offset + $assertions->length;   // before the child: unmoved by the shrink

    return bSplice($store, $end, 0, $box, [$assertions->offset, $parent->offset]);
};

$probes = [
    'zeroed' => $plant($uuidBox(REDACTION_UUID, str_repeat("\0", 4))),
    'non-zero' => $plant($uuidBox(REDACTION_UUID, "\0\0\0\x01")),
    'other-uuid' => $plant($uuidBox(str_repeat('00', 15).'01', str_repeat("\0", 4))),
];

// not-redacted: the parent's thumbnail, which nothing redacts, as a placeholder of the same length
$thumbnail = $assertions->child('c2pa.thumbnail.claim') ?? throw new RuntimeException('the parent has no thumbnail');
$contents = array_values(array_filter($thumbnail->children, static fn ($c): bool => $c instanceof ContentBox));
$first = $contents[0]->offset;
$span = $thumbnail->offset + $thumbnail->length - $first;
$probes['not-redacted'] = substr_replace($store, $uuidBox(REDACTION_UUID, str_repeat("\0", $span - 24)), $first, $span);

foreach ($probes as $name => $edited) {
    (new JumbfParser)->parse($edited);   // still a well-formed store
    file_put_contents("{$out}/{$name}.png", $withStore($png, $edited));
}

// ---- what c2patool 0.29.0 says, with the probe root as anchor ----

foreach (glob("{$oracles}/*") ?: [] as $stale) {
    unlink($stale);
}
foreach (array_keys($probes) as $name) {
    $lines = [];
    exec(escapeshellarg($tool).' '.escapeshellarg("{$out}/{$name}.png").' --settings '.escapeshellarg($settings).' 2>&1', $lines, $code);
    file_put_contents("{$oracles}/{$name}--0.29.0".($code === 0 ? '.json' : '.error.txt'), implode("\n", $lines)."\n");
    $report = $code === 0 ? json_decode(implode("\n", $lines), true) : null;
    printf("%-14s %s\n", $name, is_array($report) && is_string($report['validation_state'] ?? null) ? $report['validation_state'] : "exit {$code}");
}
