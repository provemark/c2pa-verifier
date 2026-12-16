<?php

declare(strict_types=1);

/*
 * Build the fixtures of step 616: which manifest's hard binding speaks for the asset, by kind of binding
 * (SPEC-022 amendment 9, SPEC-013 amendment 28).
 *
 * The JPEG fixture's image under up to three manifests of our own: P0 with a c2pa.hash.data that matches, P1
 * whose parent is P0 and whose own binding does not match, and U, an update manifest on top. P1 binds by a box
 * hash, a BMFF hash or an instance label; each time P1's binding is the one that counts, never P0's. And one
 * manifest whose box hash matches, alone, updated, and listed only in gathered_assertions. And two whose own
 * binding fails beside a list of parts that holds: a BMFF hash of one file, and one of an init segment whose
 * fragments nobody gave (SPEC-094 amendment 5).
 * Signed under a throw-away P-256 root; the keys live outside the repository and are deleted at the end.
 *
 * Usage: php bin/make-binding-kind-variants.php <c2patool-0.29.1>
 * Writes tests/Fixtures/binding-kind/<variant>.jpg, probe-root.pem, probe-root.settings.json, and
 * tests/Fixtures/c2patool/binding-kind/<variant>--0.29.1.json (or .error.txt). Tooling.
 */

require __DIR__.'/../vendor/autoload.php';

use Provemark\C2paVerifier\Cbor\CborBytes;
use Provemark\C2paVerifier\Cbor\CborDecoder;
use Provemark\C2paVerifier\Container\JpegManifestStoreExtractor;
use Provemark\C2paVerifier\Cose\CoseSign1;
use Provemark\C2paVerifier\Cose\SignatureVerifier;
use Provemark\C2paVerifier\Hash\JpegBoxMap;
use Provemark\C2paVerifier\Jumbf\JumbfParser;
use Provemark\C2paVerifier\Jumbf\Superbox;

/** @var list<string> $argv */
$argv = $_SERVER['argv'];
$tool = $argv[1] ?? '';
$version = [];
if (is_file($tool)) {
    exec(escapeshellarg($tool).' --version 2>&1', $version);
}
if (($version[0] ?? '') !== 'c2patool 0.29.1') {
    fwrite(STDERR, "usage: php bin/make-binding-kind-variants.php <c2patool-0.29.1>\n");
    exit(1);
}
$keys = sys_get_temp_dir().'/c2pa-binding-kind-'.bin2hex(random_bytes(6));
if (! mkdir($keys, 0o700)) {
    throw new RuntimeException("cannot create {$keys}");
}
register_shutdown_function(static function () use ($keys): void {
    foreach (glob("{$keys}/*") ?: [] as $file) {
        if (str_ends_with($file, '.key')) {
            file_put_contents($file, str_repeat("\0", (int) filesize($file)));
        }
        unlink($file);
    }
    if (is_dir($keys)) {
        rmdir($keys);
    }
    if (file_exists($keys)) {
        fwrite(STDERR, "a key directory survived: {$keys}\n");
        exit(1);
    }
    echo "keys deleted\n";
});

function bkRun(string $command): void
{
    $lines = [];
    $code = 0;
    exec($command.' 2>&1', $lines, $code);
    if ($code !== 0) {
        throw new RuntimeException("command failed ({$code}): {$command}\n".implode("\n", $lines));
    }
}

function bkSh(string ...$parts): string
{
    return implode(' ', array_map('escapeshellarg', $parts));
}

/** The CBOR head for major type $mt and argument $n. */
function bkHead(int $mt, int $n): string
{
    $mt <<= 5;

    return match (true) {
        $n < 24 => pack('C', $mt | $n),
        $n < 256 => pack('CC', $mt | 24, $n),
        $n < 65536 => pack('Cn', $mt | 25, $n),
        $n < 2 ** 32 => pack('CN', $mt | 26, $n),
        default => pack('CJ', $mt | 27, $n),
    };
}

/** A small CBOR encoder: ints, text, bytes (CborBytes), null, bool, lists and text-keyed maps in the order given. */
function bkCbor(mixed $v): string
{
    return match (true) {
        $v instanceof CborBytes => bkHead(2, strlen($v->bytes)).$v->bytes,
        is_string($v) => bkHead(3, strlen($v)).$v,
        is_int($v) => $v >= 0 ? bkHead(0, $v) : bkHead(1, -1 - $v),
        $v === null => "\xf6",
        is_bool($v) => $v ? "\xf5" : "\xf4",
        is_array($v) && array_is_list($v) && $v !== [] => bkHead(4, count($v)).implode('', array_map('bkCbor', $v)),
        $v === [] => "\x80",
        is_array($v) => bkHead(5, count($v)).implode('', array_map(static fn (string $k, mixed $x): string => bkCbor($k).bkCbor($x), array_keys($v), array_values($v))),
        default => throw new RuntimeException('cannot encode '.get_debug_type($v)),
    };
}

/** A JUMBF box: LBox, TBox, payload. */
function bkBox(string $type, string $payload): string
{
    return pack('N', 8 + strlen($payload)).$type.$payload;
}

/** A superbox's description box, copied as it is written. */
function bkJumd(string $store, Superbox $box): string
{
    $at = $box->offset + 8;

    return substr($store, $at, bkUint($store, $at, 4));
}

/** A big-endian unsigned integer of $width (2 or 4) bytes at $at. */
function bkUint(string $bytes, int $at, int $width): int
{
    $value = unpack($width === 2 ? 'n' : 'N', $bytes, $at);
    if ($value === false || ! is_int($value[1])) {
        throw new RuntimeException("no {$width}-byte integer at {$at}");
    }

    return $value[1];
}

/** The bytes of a superbox, copied as they are written. */
function bkRaw(string $store, Superbox $box): string
{
    return substr($store, $box->offset, $box->length);
}

/** An assertion superbox: jumd (cbor UUID, toggles 3: requestable + label) and a cbor content box. */
function bkAssertionBox(string $label, string $payload): string
{
    $uuid = (string) hex2bin('63626f72001100108000'.'00aa00389b71');

    return bkBox('jumb', bkBox('jumd', $uuid."\x03".$label."\0").bkBox('cbor', $payload));
}

/** A DER ECDSA signature as R‖S of 2 × $curveBytes (what COSE carries). */
function bkDerToRs(string $der, int $curveBytes): string
{
    if ($der[0] !== "\x30") {
        throw new RuntimeException('not a DER ECDSA signature');
    }
    $p = ord($der[1]) & 0x80 ? 2 + (ord($der[1]) & 0x7F) : 2;
    $rs = '';
    for ($i = 0; $i < 2; $i++) {
        $len = ord($der[$p + 1]);
        $rs .= str_pad(ltrim(substr($der, $p + 2, $len), "\0"), $curveBytes, "\0", STR_PAD_LEFT);
        $p += 2 + $len;
    }

    return $rs;
}

/**
 * A marker segment: FF, marker, length, payload.
 *
 * @param  int<0, 255>  $marker
 */
function bkMarkerSegment(int $marker, string $payload): string
{
    return "\xFF".chr($marker).pack('n', 2 + strlen($payload)).$payload;
}

/** The store as APP11 segments, as c2pa-rs's compose_manifest writes them (CI JP, En 0x0211, Z from 1). */
function bkApp11(string $store): string
{
    $out = '';
    foreach (str_split($store, 64000) as $i => $chunk) {
        $out .= bkMarkerSegment(0xEB, 'JP'."\x02\x11".pack('N', $i + 1).($i > 0 ? substr($store, 0, 8) : '').$chunk);
    }

    return $out;
}

// ---- the throw-away hierarchy: a P-256 root and a leaf on the C2PA profile ----
$root = dirname(__DIR__);
// both identifiers spelled out: OpenSSL 4 no longer adds them to a leaf by default (step 531)
$cnf = <<<'CNF'
[req]
distinguished_name = dn
[dn]
[v3_root]
basicConstraints = critical, CA:TRUE
keyUsage = critical, keyCertSign, cRLSign, digitalSignature
subjectKeyIdentifier = hash
[good]
basicConstraints = critical, CA:FALSE
keyUsage = critical, digitalSignature, nonRepudiation
extendedKeyUsage = emailProtection
subjectKeyIdentifier = hash
authorityKeyIdentifier = keyid
CNF;
file_put_contents("{$keys}/ext.cnf", $cnf);
bkRun(bkSh('openssl', 'ecparam', '-genkey', '-name', 'prime256v1', '-noout', '-out', "{$keys}/root.key"));
bkRun(bkSh('openssl', 'req', '-x509', '-new', '-key', "{$keys}/root.key", '-subj', '/O=C2PA Verifier throw-away hierarchy/OU=FOR TESTING ONLY/CN=Throw-away Root (step 616)', '-days', '3650', '-config', "{$keys}/ext.cnf", '-extensions', 'v3_root', '-out', "{$keys}/root.pem"));
bkRun(bkSh('openssl', 'ecparam', '-genkey', '-name', 'prime256v1', '-noout', '-out', "{$keys}/leaf.key"));
bkRun(bkSh('openssl', 'req', '-new', '-key', "{$keys}/leaf.key", '-subj', '/O=C2PA Verifier throw-away hierarchy/OU=FOR TESTING ONLY/CN=step 616 probes', '-config', "{$keys}/ext.cnf", '-out', "{$keys}/leaf.csr"));
bkRun(bkSh('openssl', 'x509', '-req', '-in', "{$keys}/leaf.csr", '-CA', "{$keys}/root.pem", '-CAkey', "{$keys}/root.key", '-set_serial', (string) random_int(1000, 999999), '-days', '3650', '-extfile', "{$keys}/ext.cnf", '-extensions', 'good', '-out', "{$keys}/leaf.pem"));
$pemToDer = static fn (string $pem): string => (string) base64_decode((string) preg_replace('/-----[^-]+-----|\s/', '', $pem), true);
$rootPem = (string) file_get_contents("{$keys}/root.pem");
$rootDer = $pemToDer($rootPem);
$leafDer = $pemToDer((string) file_get_contents("{$keys}/leaf.pem"));

$out = $root.'/tests/Fixtures/binding-kind';
$oracles = $root.'/tests/Fixtures/c2patool/binding-kind';
foreach ([$out, $oracles] as $dir) {
    if (! is_dir($dir) && ! mkdir($dir, 0o755, true)) {
        throw new RuntimeException("cannot create {$dir}");
    }
}
foreach ([...glob("{$out}/*.{jpg,png}", GLOB_BRACE) ?: [], ...glob("{$oracles}/*--*") ?: []] as $stale) {
    unlink($stale);
}
file_put_contents("{$out}/probe-root.pem", $rootPem);
$settings = "{$out}/probe-root.settings.json";
file_put_contents($settings, json_encode([
    'trust' => ['trust_anchors' => $rootPem, 'trust_config' => rtrim((string) file_get_contents($root.'/tests/Fixtures/trust/store.cfg'))."\n"],
    'verify' => ['verify_trust' => true],
], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");

// ---- the two carriers: the fixture without its store, and where the store goes ----
/** @return array{0: string, 1: int, 2: string} the image, the store's offset, the store */
function bkCarrier(string $path): array
{
    $bytes = (string) file_get_contents($path);
    $stream = fopen($path, 'rb');
    if ($stream === false) {
        throw new RuntimeException("cannot open {$path}");
    }
    $extracted = (new JpegManifestStoreExtractor)->extract($stream) ?? throw new RuntimeException("no store in {$path}");
    [$at, $length] = [$extracted->ranges[0]['start'], $extracted->ranges[0]['length']];

    return [substr($bytes, 0, $at).substr($bytes, $at + $length), $at, $extracted->bytes];
}

/** A manifest box around its assertions, claim and signature, the description boxes as the carrier has them. */
function bkBoxOf(string $store, Superbox $manifest, Superbox $assertionStore, Superbox $claimBox, Superbox $signatureBox, string $assertions, string $claim, string $cose, ?string $jumd = null): string
{
    return bkBox('jumb', ($jumd ?? bkJumd($store, $manifest))
        .bkBox('jumb', bkJumd($store, $assertionStore).$assertions)
        .bkBox('jumb', bkJumd($store, $claimBox).bkBox('cbor', $claim))
        .bkBox('jumb', bkJumd($store, $signatureBox).bkBox('cbor', $cose)));
}

/** A COSE_Sign1 over the claim, under the throw-away leaf; $chain is the x5chain's CBOR. */
function bkSign(string $claim, string $keys, string $chain): string
{
    $unsigned = "\xd2\x84".bkCbor(new CborBytes("\xa2\x01\x26\x18\x21".$chain))."\xa1\x63pad".bkCbor(new CborBytes(''))."\xf6";
    file_put_contents("{$keys}/tbs", CoseSign1::fromBytes($unsigned.bkCbor(new CborBytes(str_repeat("\0", 64))))->sigStructure($claim));
    bkRun(bkSh('openssl', 'dgst', '-sha256', '-sign', "{$keys}/leaf.key", '-out', "{$keys}/sig", "{$keys}/tbs"));
    $cose = $unsigned.bkCbor(new CborBytes(bkDerToRs((string) file_get_contents("{$keys}/sig"), 32)));
    if (! (new SignatureVerifier)->verify(CoseSign1::fromBytes($cose), $claim)) {
        throw new RuntimeException('the new signature does not verify under its own leaf');
    }

    return $cose;
}

/**
 * An update manifest (C2PA 2.4 §11.2.3): UUID c2um, one parentOf ingredient and a c2pa.opened action, no hard binding.
 *
 * @param  array<array-key, mixed>  $claim
 */
function bkUpdate(string $store, Superbox $manifest, Superbox $assertionStore, Superbox $claimBox, Superbox $signatureBox, string $parent, string $sealed, array $claim, string $keys, string $chain): string
{
    $label = 'urn:c2pa:5ec09400-0000-4000-8000-000000000094';
    $jumd = bkBox('jumd', 'c2um'.substr(bkJumd($store, $manifest), 12, 12)."\x03".$label."\0");
    $signature = (new JumbfParser)->parse(bkBox('jumb', bkJumd($store, (new JumbfParser)->parse($store)).$sealed))->superboxes()[0]->child('c2pa.signature') ?? throw new RuntimeException('no signature');
    $ingredient = bkAssertionBox('c2pa.ingredient.v3', bkCbor([
        'relationship' => 'parentOf',
        'activeManifest' => ['url' => "self#jumbf=/c2pa/{$parent}", 'alg' => 'sha256', 'hash' => new CborBytes(hash('sha256', substr($sealed, 8), true))],
        'claimSignature' => ['url' => "self#jumbf=/c2pa/{$parent}/c2pa.signature", 'alg' => 'sha256', 'hash' => new CborBytes(hash('sha256', $signature->payload(), true))],
        'validationResults' => ['activeManifest' => ['success' => [['code' => 'claimSignature.validated', 'url' => "self#jumbf=/c2pa/{$parent}/c2pa.signature"]], 'informational' => [], 'failure' => []]],
    ]));
    $url = 'self#jumbf=c2pa.assertions/c2pa.ingredient.v3';
    $actions = bkAssertionBox('c2pa.actions.v2', bkCbor(['actions' => [['action' => 'c2pa.opened', 'parameters' => ['ingredients' => [['url' => $url, 'hash' => new CborBytes(hash('sha256', substr($ingredient, 8), true))]]]]]]));
    $claim['instanceID'] = 'xmp:iid:5ec09400-0000-4000-8000-000000000094';
    $claim['signature'] = "self#jumbf=/c2pa/{$label}/c2pa.signature";
    $claim['created_assertions'] = [
        ['url' => $url, 'hash' => new CborBytes(hash('sha256', substr($ingredient, 8), true))],
        ['url' => 'self#jumbf=c2pa.assertions/c2pa.actions.v2', 'hash' => new CborBytes(hash('sha256', substr($actions, 8), true))],
    ];
    unset($claim['gathered_assertions']);
    $bytes = bkCbor($claim);

    return bkBoxOf($store, $manifest, $assertionStore, $claimBox, $signatureBox, $ingredient.$actions, $bytes, bkSign($bytes, $keys, $chain), $jumd);
}

// ---- the manifests ----
$chain = "\x82".bkCbor(new CborBytes($leafDer)).bkCbor(new CborBytes($rootDer));
$sha = static fn (string $bytes): CborBytes => new CborBytes(hash('sha256', $bytes, true));
$jpeg = $root.'/tests/Fixtures/fixture-signed.jpg';
[$image, $at, $store] = bkCarrier($jpeg);
$tree = (new JumbfParser)->parse($store);
$manifest = $tree->superboxes()[0];
$assertionStore = $manifest->child('c2pa.assertions') ?? throw new RuntimeException('no assertion store');
$claimBox = $manifest->child('c2pa.claim.v2') ?? throw new RuntimeException('no claim');
$signatureBox = $manifest->child('c2pa.signature') ?? throw new RuntimeException('no signature');
$created = bkRaw($store, $assertionStore->child('c2pa.actions.v2') ?? throw new RuntimeException('no actions'));
$base = (new CborDecoder)->decode($claimBox->contentBoxes()[0]->data);
if (! is_array($base)) {
    throw new RuntimeException('the claim is no map');
}
$first = $manifest->description->label;
$second = 'urn:c2pa:5ec06160-0000-4000-8000-000000000616';

/**
 * A standard manifest with these assertions, its other boxes as the carrier has them.
 *
 * @param  array<string, string>  $boxes  label => assertion box
 * @param  array<array-key, mixed>  $base  the carrier's claim
 * @param  list<string>  $gathered  labels the claim only gathers
 */
function bkSeal(Superbox $tree, string $store, array $base, array $boxes, string $label, string $keys, string $chain, array $gathered = []): string
{
    $manifest = $tree->superboxes()[0];
    $claim = $base;
    $claim['instanceID'] = 'xmp:iid:'.substr($label, strlen('urn:c2pa:'));
    $claim['signature'] = "self#jumbf=/c2pa/{$label}/c2pa.signature";
    $listed = ['created_assertions' => [], 'gathered_assertions' => []];
    foreach ($boxes as $name => $box) {
        $listed[in_array($name, $gathered, true) ? 'gathered_assertions' : 'created_assertions'][] = ['url' => "self#jumbf=c2pa.assertions/{$name}", 'hash' => new CborBytes(hash('sha256', substr($box, 8), true))];
    }
    unset($claim['gathered_assertions']);
    $claim = [...$claim, ...array_filter($listed)];
    $bytes = bkCbor($claim);

    return bkBoxOf(
        $store,
        $manifest,
        $manifest->child('c2pa.assertions') ?? throw new RuntimeException('no assertion store'),
        $manifest->child('c2pa.claim.v2') ?? throw new RuntimeException('no claim'),
        $manifest->child('c2pa.signature') ?? throw new RuntimeException('no signature'),
        implode('', $boxes),
        $bytes,
        bkSign($bytes, $keys, $chain),
        bkBox('jumd', substr(bkJumd($store, $manifest), 8, 16)."\x03".$label."\0"),
    );
}

$whole = static fn (string ...$manifests): string => bkApp11(bkBox('jumb', bkJumd($store, $tree).implode('', $manifests)));
$update = static fn (string $parent, string $sealed): string => bkUpdate($store, $manifest, $assertionStore, $claimBox, $signatureBox, $parent, $sealed, $base, $keys, $chain);

// P0: the data hash, its exclusion as long as the store with P0 alone
$size = 4000;
do {
    $length = $size;
    $p0 = bkSeal($tree, $store, $base, ['c2pa.hash.data' => bkAssertionBox('c2pa.hash.data', bkCbor(['exclusions' => [['start' => $at, 'length' => $length]], 'alg' => 'sha256', 'hash' => $sha($image), 'pad' => new CborBytes('')])), 'c2pa.actions.v2' => $created], $first, $keys, $chain);
    $size = strlen($whole($p0));
} while ($size !== $length);

// P1: opened from P0, a binding of its own that does not match
$signature = (new JumbfParser)->parse(bkBox('jumb', bkJumd($store, $tree).$p0))->superboxes()[0]->child('c2pa.signature') ?? throw new RuntimeException('no signature');
$ingredient = bkAssertionBox('c2pa.ingredient.v3', bkCbor([
    'relationship' => 'parentOf',
    'activeManifest' => ['url' => "self#jumbf=/c2pa/{$first}", 'alg' => 'sha256', 'hash' => $sha(substr($p0, 8))],
    'claimSignature' => ['url' => "self#jumbf=/c2pa/{$first}/c2pa.signature", 'alg' => 'sha256', 'hash' => $sha($signature->payload())],
    'validationResults' => ['activeManifest' => ['success' => [['code' => 'claimSignature.validated', 'url' => "self#jumbf=/c2pa/{$first}/c2pa.signature"]], 'informational' => [], 'failure' => []]],
]));
$opened = bkAssertionBox('c2pa.actions.v2', bkCbor(['actions' => [['action' => 'c2pa.opened', 'parameters' => ['ingredients' => [['url' => 'self#jumbf=c2pa.assertions/c2pa.ingredient.v3', 'hash' => $sha(substr($ingredient, 8))]]]], ['action' => 'c2pa.edited']]]));
$wrong = new CborBytes(str_repeat("\x16", 32));
$none = new CborBytes('');
$files = [];
foreach ([
    'box' => ['c2pa.hash.boxes', ['alg' => 'sha256', 'boxes' => [['names' => ['SOI'], 'hash' => $wrong, 'pad' => $none]]]],
    'bmff' => ['c2pa.hash.bmff.v3', ['exclusions' => [['xpath' => '/uuid'], ['xpath' => '/ftyp'], ['xpath' => '/mfra']], 'alg' => 'sha256', 'hash' => $wrong, 'name' => 'step 616']],
    'instance' => ['c2pa.hash.data__1', ['exclusions' => [['start' => $at, 'length' => $size]], 'alg' => 'sha256', 'hash' => $wrong, 'pad' => $none]],
] as $kind => [$name, $map]) {
    $p1 = bkSeal($tree, $store, $base, [$name => bkAssertionBox($name, bkCbor($map)), 'c2pa.ingredient.v3' => $ingredient, 'c2pa.actions.v2' => $opened], $second, $keys, $chain);
    $files["{$kind}-mismatch"] = [$p0, $p1];
    $files["{$kind}-mismatch-updated"] = [$p0, $p1, $update($second, $p1)];
}

// one manifest whose box hash matches: alone, updated, only gathered
$stream = fopen($jpeg, 'rb');
if ($stream === false) {
    throw new RuntimeException('cannot open the carrier');
}
$bytes = (string) file_get_contents($jpeg);
$maps = [];
foreach ((new JpegBoxMap)->boxes($stream, (new JpegManifestStoreExtractor)->extract($stream) ?? throw new RuntimeException('no store')) as $box) {
    $maps[] = ['names' => [$box->name], 'hash' => $box->name === 'C2PA' ? new CborBytes("\0") : $sha(substr($bytes, $box->start, $box->length)), 'pad' => $none];
}
$boxHash = ['c2pa.hash.boxes' => bkAssertionBox('c2pa.hash.boxes', bkCbor(['alg' => 'sha256', 'boxes' => $maps])), 'c2pa.actions.v2' => $created];
$alone = bkSeal($tree, $store, $base, $boxHash, $second, $keys, $chain);
$files['box-match'] = [$alone];
$files['box-match-updated'] = [$alone, $update($second, $alone)];
$files['box-gathered'] = [bkSeal($tree, $store, $base, $boxHash, $second, $keys, $chain, ['c2pa.hash.boxes'])];

// a list of one part, the whole file, beside a BMFF hash that fails: of one file, and of an init segment with fragments
$exclusions = [['xpath' => '/uuid'], ['xpath' => '/ftyp'], ['xpath' => '/mfra']];
foreach ([
    'list-one-file' => ['exclusions' => $exclusions, 'alg' => 'sha256', 'hash' => $wrong],
    'list-fragments' => ['exclusions' => $exclusions, 'alg' => 'sha256', 'merkle' => [['uniqueId' => 1, 'localId' => 1, 'count' => 1, 'alg' => 'sha256', 'initHash' => $wrong, 'hashes' => [$wrong]]]],
] as $name => $map) {
    $size = 4000;
    do {
        $length = $size;
        $part = bkAssertionBox('c2pa.hash.data.part', bkCbor(['exclusions' => [['start' => $at, 'length' => $length]], 'alg' => 'sha256', 'hash' => $sha($image), 'pad' => $none]));
        $list = bkAssertionBox('c2pa.hash.multi-asset', bkCbor(['parts' => [['location' => ['byteOffset' => 0, 'length' => strlen($image) + $length], 'hashAssertion' => ['url' => 'self#jumbf=c2pa.assertions/c2pa.hash.data.part', 'hash' => $sha(substr($part, 8))], 'optional' => false]]]));
        $files[$name] = [bkSeal($tree, $store, $base, ['c2pa.hash.data.part' => $part, 'c2pa.hash.bmff.v3' => bkAssertionBox('c2pa.hash.bmff.v3', bkCbor($map)), 'c2pa.hash.multi-asset' => $list, 'c2pa.actions.v2' => $created], $second, $keys, $chain)];
        $size = strlen($whole(...$files[$name]));
    } while ($size !== $length);
}

// ---- written, and what c2patool says ----
foreach ($files as $name => $manifests) {
    $file = "{$out}/{$name}.jpg";
    file_put_contents($file, substr($image, 0, $at).$whole(...$manifests).substr($image, $at));
    $lines = [];
    exec(bkSh($tool, $file, '--settings', $settings).' 2>&1', $lines, $code);
    $answer = str_replace(dirname($file).'/', '', implode("\n", $lines))."\n";
    file_put_contents("{$oracles}/{$name}--0.29.1".($code === 0 ? '.json' : '.error.txt'), $answer);
    preg_match_all('/"(?:assertion\.\w+Hash\.\w+|claim\.hardBindings\.\w+)"|"validation_state": "\w+"/', $answer, $codes);
    printf("%-26s %s\n", $name, $code === 0 ? implode(' ', array_unique($codes[0])) : trim($answer));
}
