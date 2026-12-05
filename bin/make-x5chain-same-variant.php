<?php

declare(strict_types=1);

/*
 * Build the fixture of SPEC-047 amendment 3 (step 590): the signer's chain
 * under label 33 in the protected header, and the same chain, byte for byte,
 * under "x5chain" in the unprotected header. C2PA 2.5 §13.2 and §13.5 make
 * them one credential.
 *
 * From tests/Fixtures/chain-constraints/plain.png. The protected header's
 * value under label 33 is copied into the unprotected map, beside "pad";
 * the pad shrinks by the bytes added, so the store, the caBX chunk and the
 * data hash keep their length. Nothing is re-signed; no key is involved.
 *
 * Run:   php bin/make-x5chain-same-variant.php <c2patool-0.29.0>
 *
 * Writes:
 *   tests/Fixtures/chain-constraints/x5chain-same-unprotected.png
 *   tests/Fixtures/c2patool/chain-constraints/x5chain-same-unprotected--0.29.0.json (or .error.txt)
 *
 * The other shapes of the amendment have their 0.29.0 answers already (step 549):
 * x5chain-both.png (a different chain under "x5chain") and
 * manifest-probes/x5chain-unprotected-too.png (label 33 in both buckets).
 */

require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/variant-helpers.php';

use Provemark\C2paVerifier\Jumbf\JumbfParser;

$root = dirname(__DIR__);
$tool = $argv[1] ?? '';
if (! is_file($tool)) {
    fwrite(STDERR, "usage: php bin/make-x5chain-same-variant.php <c2patool-0.29.0>\n");
    exit(2);
}
$dir = "{$root}/tests/Fixtures/chain-constraints";
$settings = "{$dir}/root.settings.json";
$oracles = "{$root}/tests/Fixtures/c2patool/chain-constraints";

$png = (string) file_get_contents("{$dir}/plain.png");
$p = 8;
$found = null;
while ($p < strlen($png)) {
    $n = bU32($png, $p);
    if (substr($png, $p + 4, 4) === 'caBX') {
        $found = [$p + 8, $n];
        break;
    }
    $p += 12 + $n;
}
if ($found === null) {
    throw new RuntimeException('no caBX chunk');
}
[$at, $length] = $found;
$store = substr($png, $at, $length);
$manifests = (new JumbfParser)->parse($store)->superboxes();
$manifest = $manifests[count($manifests) - 1];
$signature = $manifest->child('c2pa.signature') ?? throw new RuntimeException('no signature box');
$box = $signature->contentBoxes()[0] ?? throw new RuntimeException('an empty signature box');
$cose = $box->offset + 8;
$end = $box->offset + $box->length;

// COSE_Sign1_Tagged: d2 84, then the protected header as a byte string
if (substr($store, $cose, 2) !== "\xd2\x84") {
    throw new RuntimeException('not a tagged four-item COSE_Sign1');
}
$protectedStart = $cose + 2;
$protectedEnd = bCborEnd($store, $protectedStart);
$header = ord($store[$protectedStart]) & 0x1F;
$skip = $header < 24 ? 1 : 1 + [24 => 1, 25 => 2, 26 => 4, 27 => 8][$header];
$map = substr($store, $protectedStart + $skip, $protectedEnd - $protectedStart - $skip);
// the protected map: find key 33 (18 21) and its value
$q = 1;
$chain = null;
for ($i = 0, $count = ord($map[0]) & 0x1F; $i < $count; $i++) {
    $keyEnd = bCborEnd($map, $q);
    $valueEnd = bCborEnd($map, $keyEnd);
    if (substr($map, $q, $keyEnd - $q) === "\x18\x21") {
        $chain = substr($map, $keyEnd, $valueEnd - $keyEnd);
    }
    $q = $valueEnd;
}
if ($chain === null) {
    throw new RuntimeException('no label 33 in the protected header');
}

// the unprotected map follows: {"pad": bstr} only
$unprotected = $protectedEnd;
if (substr($store, $unprotected, 5) !== "\xa1\x63pad") {
    throw new RuntimeException('the unprotected header is not {"pad": …}');
}
$padHeader = $unprotected + 5;
if ($store[$padHeader] !== "\x59") {
    throw new RuntimeException('the pad has no two-byte length');
}
$padLength = (int) hexdec(bin2hex(substr($store, $padHeader + 1, 2)));
$entry = "\x67x5chain".$chain;
$n = strlen($entry);
if ($padLength < $n || trim(substr($store, $padHeader + 3, $padLength), "\0") !== '') {
    throw new RuntimeException('the pad is too short or not zeros');
}
$newUnprotected = "\xa2".$entry."\x63pad\x59".pack('n', $padLength - $n).str_repeat("\0", $padLength - $n);
$oldUnprotected = substr($store, $unprotected, 5 + 3 + $padLength);
if (strlen($newUnprotected) !== strlen($oldUnprotected) || $unprotected + strlen($oldUnprotected) > $end) {
    throw new RuntimeException('the unprotected header changed length');
}
$store = substr_replace($store, $newUnprotected, $unprotected, strlen($oldUnprotected));
(new JumbfParser)->parse($store);
file_put_contents("{$dir}/x5chain-same-unprotected.png", substr($png, 0, $at).$store.pack('N', crc32('caBX'.$store)).substr($png, $at + $length + 4));

// ---- what c2patool 0.29.0 says ----

$files = ['x5chain-same-unprotected' => "{$dir}/x5chain-same-unprotected.png"];
foreach ($files as $name => $file) {
    foreach (glob("{$oracles}/{$name}--0.29.0.*") ?: [] as $stale) {
        unlink($stale);
    }
    $lines = [];
    exec(escapeshellarg($tool).' '.escapeshellarg($file).' --settings '.escapeshellarg($settings).' 2>&1', $lines, $code);
    file_put_contents("{$oracles}/{$name}--0.29.0".($code === 0 ? '.json' : '.error.txt'), implode("\n", $lines)."\n");
    $report = $code === 0 ? json_decode(implode("\n", $lines), true) : null;
    printf("%-26s %s\n", $name, is_array($report) && is_string($report['validation_state'] ?? null) ? $report['validation_state'] : "exit {$code}: ".($lines[count($lines) - 1] ?? ''));
}
