<?php

declare(strict_types=1);

/*
 * Build the fixtures of SPEC-094 (the multi-asset hash, step 612).
 *
 * A small file of parts in a row: the JPEG fixture's image (or the PNG's), then one or more short text
 * parts. Its manifest has a c2pa.hash.data over the whole file, a c2pa.hash.data.part for each part and a
 * c2pa.hash.multi-asset that lists them, the last part optional. The thumbnail is dropped so that a file
 * is a few kilobytes. Each variant changes one thing in the list and is signed again under a throw-away
 * P-256 root; then the last part is taken off the file, so that the whole-file hash fails and the
 * multi-asset hash decides. The keys live outside the repository and are deleted at the end of the run.
 *
 * Also records c2patool's answers on seven variants of the Pixel 10 file, made in memory from its bytes
 * and not kept: the tests make the same ones.
 *
 * Usage: php bin/make-multi-asset-variants.php <c2patool-0.29.1>
 * Writes:
 *   tests/Fixtures/multi-asset/<variant>.{jpg,png}, probe-root.pem, probe-root.settings.json,
 *     google-pixel.settings.json
 *   tests/Fixtures/c2patool/multi-asset/<variant>--0.29.1.json (or .error.txt)
 * Tooling.
 */

require __DIR__.'/../vendor/autoload.php';

use Provemark\C2paVerifier\Cbor\CborBytes;
use Provemark\C2paVerifier\Cbor\CborDecoder;
use Provemark\C2paVerifier\Container\JpegManifestStoreExtractor;
use Provemark\C2paVerifier\Container\PngManifestStoreExtractor;
use Provemark\C2paVerifier\Cose\CoseSign1;
use Provemark\C2paVerifier\Cose\SignatureVerifier;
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
    fwrite(STDERR, "usage: php bin/make-multi-asset-variants.php <c2patool-0.29.1>\n");
    exit(1);
}
$keys = sys_get_temp_dir().'/c2pa-multi-asset-'.bin2hex(random_bytes(6));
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

function maRun(string $command): void
{
    $lines = [];
    $code = 0;
    exec($command.' 2>&1', $lines, $code);
    if ($code !== 0) {
        throw new RuntimeException("command failed ({$code}): {$command}\n".implode("\n", $lines));
    }
}

function maSh(string ...$parts): string
{
    return implode(' ', array_map('escapeshellarg', $parts));
}

/** The CBOR head for major type $mt and argument $n. */
function maHead(int $mt, int $n): string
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
function maCbor(mixed $v): string
{
    return match (true) {
        $v instanceof CborBytes => maHead(2, strlen($v->bytes)).$v->bytes,
        is_string($v) => maHead(3, strlen($v)).$v,
        is_int($v) => $v >= 0 ? maHead(0, $v) : maHead(1, -1 - $v),
        $v === null => "\xf6",
        is_bool($v) => $v ? "\xf5" : "\xf4",
        is_array($v) && array_is_list($v) && $v !== [] => maHead(4, count($v)).implode('', array_map('maCbor', $v)),
        $v === [] => "\x80",
        is_array($v) => maHead(5, count($v)).implode('', array_map(static fn (string $k, mixed $x): string => maCbor($k).maCbor($x), array_keys($v), array_values($v))),
        default => throw new RuntimeException('cannot encode '.get_debug_type($v)),
    };
}

/** A JUMBF box: LBox, TBox, payload. */
function maBox(string $type, string $payload): string
{
    return pack('N', 8 + strlen($payload)).$type.$payload;
}

/** A superbox's description box, copied as it is written. */
function maJumd(string $store, Superbox $box): string
{
    $at = $box->offset + 8;

    return substr($store, $at, maUint($store, $at, 4));
}

/** A big-endian unsigned integer of $width (2 or 4) bytes at $at. */
function maUint(string $bytes, int $at, int $width): int
{
    $value = unpack($width === 2 ? 'n' : 'N', $bytes, $at);
    if ($value === false || ! is_int($value[1])) {
        throw new RuntimeException("no {$width}-byte integer at {$at}");
    }

    return $value[1];
}

/** The bytes of a superbox, copied as they are written. */
function maRaw(string $store, Superbox $box): string
{
    return substr($store, $box->offset, $box->length);
}

/** An assertion superbox: jumd (cbor UUID, toggles 3: requestable + label) and a cbor content box. */
function maAssertionBox(string $label, string $payload): string
{
    $uuid = (string) hex2bin('63626f72001100108000'.'00aa00389b71');

    return maBox('jumb', maBox('jumd', $uuid."\x03".$label."\0").maBox('cbor', $payload));
}

/** A DER ECDSA signature as R‖S of 2 × $curveBytes (what COSE carries). */
function maDerToRs(string $der, int $curveBytes): string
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
function maMarkerSegment(int $marker, string $payload): string
{
    return "\xFF".chr($marker).pack('n', 2 + strlen($payload)).$payload;
}

/** The store as APP11 segments, as c2pa-rs's compose_manifest writes them (CI JP, En 0x0211, Z from 1). */
function maApp11(string $store): string
{
    $out = '';
    foreach (str_split($store, 64000) as $i => $chunk) {
        $out .= maMarkerSegment(0xEB, 'JP'."\x02\x11".pack('N', $i + 1).($i > 0 ? substr($store, 0, 8) : '').$chunk);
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
maRun(maSh('openssl', 'ecparam', '-genkey', '-name', 'prime256v1', '-noout', '-out', "{$keys}/root.key"));
maRun(maSh('openssl', 'req', '-x509', '-new', '-key', "{$keys}/root.key", '-subj', '/O=C2PA Verifier throw-away hierarchy/OU=FOR TESTING ONLY/CN=Throw-away Root (SPEC-094)', '-days', '3650', '-config', "{$keys}/ext.cnf", '-extensions', 'v3_root', '-out', "{$keys}/root.pem"));
maRun(maSh('openssl', 'ecparam', '-genkey', '-name', 'prime256v1', '-noout', '-out', "{$keys}/leaf.key"));
maRun(maSh('openssl', 'req', '-new', '-key', "{$keys}/leaf.key", '-subj', '/O=C2PA Verifier throw-away hierarchy/OU=FOR TESTING ONLY/CN=SPEC-094 probes', '-config', "{$keys}/ext.cnf", '-out', "{$keys}/leaf.csr"));
maRun(maSh('openssl', 'x509', '-req', '-in', "{$keys}/leaf.csr", '-CA', "{$keys}/root.pem", '-CAkey', "{$keys}/root.key", '-set_serial', (string) random_int(1000, 999999), '-days', '3650', '-extfile', "{$keys}/ext.cnf", '-extensions', 'good', '-out', "{$keys}/leaf.pem"));
$pemToDer = static fn (string $pem): string => (string) base64_decode((string) preg_replace('/-----[^-]+-----|\s/', '', $pem), true);
$rootPem = (string) file_get_contents("{$keys}/root.pem");
$rootDer = $pemToDer($rootPem);
$leafDer = $pemToDer((string) file_get_contents("{$keys}/leaf.pem"));

$out = $root.'/tests/Fixtures/multi-asset';
$oracles = $root.'/tests/Fixtures/c2patool/multi-asset';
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
function maCarrier(string $path): array
{
    $bytes = (string) file_get_contents($path);
    $stream = fopen($path, 'rb');
    if ($stream === false) {
        throw new RuntimeException("cannot open {$path}");
    }
    $extractor = str_ends_with($path, '.png') ? new PngManifestStoreExtractor : new JpegManifestStoreExtractor;
    $extracted = $extractor->extract($stream) ?? throw new RuntimeException("no store in {$path}");
    [$at, $length] = [$extracted->ranges[0]['start'], $extracted->ranges[0]['length']];

    return [substr($bytes, 0, $at).substr($bytes, $at + $length), $at, $extracted->bytes];
}

function maPngChunk(string $store): string
{
    return pack('N', strlen($store)).'caBX'.$store.pack('N', crc32('caBX'.$store));
}

/**
 * What one variant changes. Every field is empty in the control.
 */
final readonly class MaChange
{
    /**
     * @param  array<int, Closure(int, int): array<string, mixed>>  $place  part => its location, given the true offset and length
     * @param  array<int, array<string, mixed>>  $reference  part => fields of its hashAssertion
     * @param  array<int, array<string, mixed>>  $set  part => fields of its map
     * @param  array<int, string>  $drop  part => a field taken away
     * @param  (Closure(list<array<string, mixed>>): array<string, mixed>)|null  $whole  the whole multi-asset map, given the parts
     * @param  array<int, Closure(string, int, int): array<string, mixed>>  $hash  part => fields of its hash assertion, given the image, the store's offset and length
     * @param  array<string, mixed>|null  $binding  fields of the c2pa.hash.data, null for none
     * @param  array<string, array<string, mixed>|string>  $more  further assertions: a map, or the label of the one to copy
     * @param  list<string>  $omit  labels the claim leaves out
     * @param  list<string>  $gathered  labels the claim only gathers
     */
    public function __construct(
        public array $place = [],
        public array $reference = [],
        public array $set = [],
        public array $drop = [],
        public ?Closure $whole = null,
        public array $hash = [],
        public ?array $binding = [],
        public array $more = [],
        public array $omit = [],
        public array $gathered = [],
    ) {}
}

/**
 * One file. The sizes in the manifest depend on the manifest's own size, so it is built until they agree.
 *
 * @param  list<string>  $extra  the parts after the image
 * @param  bool  $update  append an update manifest whose parent is the first one
 */
function maWrite(string $carrier, array $extra, MaChange $change, string $keys, string $chain, bool $update = false): string
{
    [$image, $at, $store] = maCarrier($carrier);
    $embed = static fn (string $s): string => str_ends_with($carrier, '.png') ? maPngChunk($s) : maApp11($s);
    $tree = (new JumbfParser)->parse($store);
    $manifest = $tree->superboxes()[0];
    $label = $manifest->description->label;
    $assertionStore = $manifest->child('c2pa.assertions') ?? throw new RuntimeException('no assertion store');
    $claimBox = $manifest->child('c2pa.claim.v2') ?? throw new RuntimeException('no claim');
    $signatureBox = $manifest->child('c2pa.signature') ?? throw new RuntimeException('no signature');
    $actions = maRaw($store, $assertionStore->child('c2pa.actions.v2') ?? throw new RuntimeException('no actions'));
    $claim = (new CborDecoder)->decode($claimBox->contentBoxes()[0]->data);
    if (! is_array($claim)) {
        throw new RuntimeException('the claim is no map');
    }

    $size = 4000 + 400 * count($extra);   // the embedded store's length, a first guess
    for ($round = 0; $round < 12; $round++) {
        /** @var array<string, string> $boxes label => assertion box */
        $boxes = [];
        $parts = [];
        $offset = 0;
        $optional = count($extra);
        foreach ([$image, ...$extra] as $i => $bytes) {
            $name = 'c2pa.hash.data.part'.($i > 0 ? "__{$i}" : '');
            $map = ['alg' => 'sha256', 'hash' => new CborBytes(hash('sha256', $bytes, true)), 'pad' => new CborBytes('')];
            if ($i === 0) {
                $map['exclusions'] = [['start' => $at, 'length' => $size]];
            }
            $boxes[$name] = maAssertionBox($name, maCbor(isset($change->hash[$i]) ? ($change->hash[$i])($image, $at, $size) + $map : $map));
            $length = strlen($bytes) + ($i === 0 ? $size : 0);
            $part = ($change->set[$i] ?? []) + [
                'location' => isset($change->place[$i]) ? ($change->place[$i])($offset, $length) : ['byteOffset' => $offset, 'length' => $length],
                // an empty alg, as the Pixel writes it
                'hashAssertion' => ($change->reference[$i] ?? []) + ['url' => "self#jumbf=/c2pa/{$label}/c2pa.assertions/{$name}", 'alg' => '', 'hash' => new CborBytes(hash('sha256', substr($boxes[$name], 8), true))],
                'optional' => $i === $optional,
            ];
            if (isset($change->drop[$i])) {
                unset($part[$change->drop[$i]]);
            }
            $parts[] = $part;
            $offset += $length;
        }
        if ($change->binding !== null) {
            $boxes['c2pa.hash.data'] = maAssertionBox('c2pa.hash.data', maCbor($change->binding + ['exclusions' => [['start' => $at, 'length' => $size]], 'alg' => 'sha256', 'hash' => new CborBytes(hash('sha256', $image.implode('', $extra), true)), 'pad' => new CborBytes('')]));
        }
        $boxes['c2pa.hash.multi-asset'] = maAssertionBox('c2pa.hash.multi-asset', maCbor($change->whole === null ? ['parts' => $parts] : ($change->whole)($parts)));
        foreach ($change->more as $name => $map) {
            if (is_string($map)) {
                // a copy under another label: the cbor content box's payload, after the description box
                $boxes[$name] = maAssertionBox($name, substr($boxes[$map], 8 + maUint($boxes[$map], 8, 4) + 8));
            } else {
                $boxes[$name] = maAssertionBox($name, maCbor($map));
            }
        }
        $boxes['c2pa.actions.v2'] = $actions;

        $created = $gathered = [];
        foreach ($boxes as $name => $box) {
            $entry = ['url' => "self#jumbf=c2pa.assertions/{$name}", 'hash' => new CborBytes(hash('sha256', substr($box, 8), true))];
            if (in_array($name, $change->gathered, true)) {
                $gathered[] = $entry;
            } elseif (! in_array($name, $change->omit, true)) {
                $created[] = $entry;
            }
        }
        $newClaim = $claim;
        $newClaim['created_assertions'] = $created;
        unset($newClaim['gathered_assertions']);
        if ($gathered !== []) {
            $newClaim['gathered_assertions'] = $gathered;
        }
        $claimBytes = maCbor($newClaim);
        $sealed = maBoxOf($store, $manifest, $assertionStore, $claimBox, $signatureBox, implode('', $boxes), $claimBytes, maSign($claimBytes, $keys, $chain));
        $manifests = $sealed;
        if ($update) {
            $manifests .= maUpdate($store, $manifest, $assertionStore, $claimBox, $signatureBox, $label, $sealed, $claim, $keys, $chain);
        }
        $embedded = $embed(maBox('jumb', maJumd($store, $tree).$manifests));
        $own = $update ? strlen($embed(maBox('jumb', maJumd($store, $tree).$sealed))) : strlen($embedded);
        if ($own === $size) {
            return substr($image, 0, $at).$embedded.substr($image, $at).implode('', $extra);
        }
        $size = $own;
    }
    throw new RuntimeException('the sizes do not settle');
}

/** A manifest box around its assertions, claim and signature, the description boxes as the carrier has them. */
function maBoxOf(string $store, Superbox $manifest, Superbox $assertionStore, Superbox $claimBox, Superbox $signatureBox, string $assertions, string $claim, string $cose, ?string $jumd = null): string
{
    return maBox('jumb', ($jumd ?? maJumd($store, $manifest))
        .maBox('jumb', maJumd($store, $assertionStore).$assertions)
        .maBox('jumb', maJumd($store, $claimBox).maBox('cbor', $claim))
        .maBox('jumb', maJumd($store, $signatureBox).maBox('cbor', $cose)));
}

/** A COSE_Sign1 over the claim, under the throw-away leaf; $chain is the x5chain's CBOR. */
function maSign(string $claim, string $keys, string $chain): string
{
    $unsigned = "\xd2\x84".maCbor(new CborBytes("\xa2\x01\x26\x18\x21".$chain))."\xa1\x63pad".maCbor(new CborBytes(''))."\xf6";
    file_put_contents("{$keys}/tbs", CoseSign1::fromBytes($unsigned.maCbor(new CborBytes(str_repeat("\0", 64))))->sigStructure($claim));
    maRun(maSh('openssl', 'dgst', '-sha256', '-sign', "{$keys}/leaf.key", '-out', "{$keys}/sig", "{$keys}/tbs"));
    $cose = $unsigned.maCbor(new CborBytes(maDerToRs((string) file_get_contents("{$keys}/sig"), 32)));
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
function maUpdate(string $store, Superbox $manifest, Superbox $assertionStore, Superbox $claimBox, Superbox $signatureBox, string $parent, string $sealed, array $claim, string $keys, string $chain): string
{
    $label = 'urn:c2pa:5ec09400-0000-4000-8000-000000000094';
    $jumd = maBox('jumd', 'c2um'.substr(maJumd($store, $manifest), 12, 12)."\x03".$label."\0");
    $signature = (new JumbfParser)->parse(maBox('jumb', maJumd($store, (new JumbfParser)->parse($store)).$sealed))->superboxes()[0]->child('c2pa.signature') ?? throw new RuntimeException('no signature');
    $ingredient = maAssertionBox('c2pa.ingredient.v3', maCbor([
        'relationship' => 'parentOf',
        'activeManifest' => ['url' => "self#jumbf=/c2pa/{$parent}", 'alg' => 'sha256', 'hash' => new CborBytes(hash('sha256', substr($sealed, 8), true))],
        'claimSignature' => ['url' => "self#jumbf=/c2pa/{$parent}/c2pa.signature", 'alg' => 'sha256', 'hash' => new CborBytes(hash('sha256', $signature->payload(), true))],
        'validationResults' => ['activeManifest' => ['success' => [['code' => 'claimSignature.validated', 'url' => "self#jumbf=/c2pa/{$parent}/c2pa.signature"]], 'informational' => [], 'failure' => []]],
    ]));
    $url = 'self#jumbf=c2pa.assertions/c2pa.ingredient.v3';
    $actions = maAssertionBox('c2pa.actions.v2', maCbor(['actions' => [['action' => 'c2pa.opened', 'parameters' => ['ingredients' => [['url' => $url, 'hash' => new CborBytes(hash('sha256', substr($ingredient, 8), true))]]]]]]));
    $claim['instanceID'] = 'xmp:iid:5ec09400-0000-4000-8000-000000000094';
    $claim['signature'] = "self#jumbf=/c2pa/{$label}/c2pa.signature";
    $claim['created_assertions'] = [
        ['url' => $url, 'hash' => new CborBytes(hash('sha256', substr($ingredient, 8), true))],
        ['url' => 'self#jumbf=c2pa.assertions/c2pa.actions.v2', 'hash' => new CborBytes(hash('sha256', substr($actions, 8), true))],
    ];
    unset($claim['gathered_assertions']);
    $bytes = maCbor($claim);

    return maBoxOf($store, $manifest, $assertionStore, $claimBox, $signatureBox, $ingredient.$actions, $bytes, maSign($bytes, $keys, $chain), $jumd);
}

// ---- the variants ----
$jpeg = $root.'/tests/Fixtures/fixture-signed.jpg';
$png = $root.'/tests/Fixtures/fixture-signed.png';
$chain = "\x82".maCbor(new CborBytes($leafDer)).maCbor(new CborBytes($rootDer));
$middle = 'SPEC-094: the second part, which has to be there. ';
$last = 'SPEC-094: the last part, which may be left out. ';
$same = new MaChange;
$wrong = new CborBytes(str_repeat("\x94", 32));
$sha = static fn (string $bytes): CborBytes => new CborBytes(hash('sha256', $bytes, true));
$boxesPart = ['alg' => 'sha256', 'boxes' => [['names' => ['c2pa.after'], 'hash' => new CborBytes(str_repeat("\0", 32)), 'pad' => new CborBytes('')]]];
/** @var array<string, MaChange> $changes every one delivered without its last part */
$changes = [
    'optional-missing' => $same,
    'required-missing' => new MaChange(set: [2 => ['optional' => false]]),
    'optional-absent-field' => new MaChange(drop: [2 => 'optional']),
    // AC6, the list
    'no-parts' => new MaChange(whole: static fn (array $parts): array => ['none' => 1]),
    'parts-empty' => new MaChange(whole: static fn (array $parts): array => ['parts' => []]),
    'parts-not-a-list' => new MaChange(whole: static fn (array $parts): array => ['parts' => ['first' => $parts[0]]]),
    'part-not-a-map' => new MaChange(whole: static fn (array $parts): array => ['parts' => [$parts[0], 'two', $parts[2]]]),
    'no-location' => new MaChange(drop: [1 => 'location']),
    'no-hash-assertion' => new MaChange(drop: [1 => 'hashAssertion']),
    'no-offset' => new MaChange(place: [1 => static fn (int $o, int $l): array => ['length' => $l]]),
    'no-length' => new MaChange(place: [1 => static fn (int $o, int $l): array => ['byteOffset' => $o]]),
    'location-extra-field' => new MaChange(place: [1 => static fn (int $o, int $l): array => ['byteOffset' => $o, 'length' => $l, 'spec094' => 1]]),
    'negative-offset' => new MaChange(place: [1 => static fn (int $o, int $l): array => ['byteOffset' => -1, 'length' => $l]]),
    'negative-length' => new MaChange(place: [1 => static fn (int $o, int $l): array => ['byteOffset' => $o, 'length' => -1]]),
    'text-length' => new MaChange(place: [1 => static fn (int $o, int $l): array => ['byteOffset' => $o, 'length' => (string) $l]]),
    'sum-too-large' => new MaChange(place: [2 => static fn (int $o, int $l): array => ['byteOffset' => $o, 'length' => PHP_INT_MAX]]),
    // two faults: a wrong hash in the second part, then a gap before the third
    'wrong-hash-then-gap' => new MaChange(
        place: [2 => static fn (int $o, int $l): array => ['byteOffset' => $o + 1, 'length' => $l - 1]],
        hash: [1 => static fn (string $image, int $at, int $size): array => ['hash' => $wrong]],
    ),
    'optional-not-a-bool' => new MaChange(set: [1 => ['optional' => 1]]),
    'first-not-at-zero' => new MaChange(place: [0 => static fn (int $o, int $l): array => ['byteOffset' => 1, 'length' => $l - 1]]),
    'gap' => new MaChange(place: [1 => static fn (int $o, int $l): array => ['byteOffset' => $o + 1, 'length' => $l - 1]]),
    'overlap' => new MaChange(place: [1 => static fn (int $o, int $l): array => ['byteOffset' => $o - 1, 'length' => $l + 1]]),
    'out-of-order' => new MaChange(whole: static fn (array $parts): array => ['parts' => [$parts[1], $parts[0], $parts[2]]]),
    'unlisted-tail' => new MaChange(whole: static fn (array $parts): array => ['parts' => [$parts[0]]]),
    'two-lists' => new MaChange(more: ['c2pa.hash.multi-asset__1' => 'c2pa.hash.multi-asset']),
    // AC6, the reference
    'reference-other-manifest' => new MaChange(reference: [1 => ['url' => 'self#jumbf=/c2pa/urn:c2pa:00000000-0000-4000-8000-000000000000/c2pa.assertions/c2pa.hash.data.part__1']]),
    'reference-absent' => new MaChange(reference: [1 => ['url' => 'self#jumbf=c2pa.assertions/c2pa.hash.data.part__9']]),
    'reference-not-in-claim' => new MaChange(omit: ['c2pa.hash.data.part__1']),
    'reference-whole-file-hash' => new MaChange(reference: [1 => ['url' => 'self#jumbf=c2pa.assertions/c2pa.hash.data']]),
    'reference-relative' => new MaChange(reference: [1 => ['url' => 'self#jumbf=c2pa.assertions/c2pa.hash.data.part__1']]),
    // AC7
    'reference-hash-wrong' => new MaChange(reference: [1 => ['hash' => $wrong]]),
    'reference-hash-wrong-missing' => new MaChange(reference: [2 => ['hash' => $wrong]]),
    'exclusion-wider-than-store' => new MaChange(hash: [0 => static fn (string $image, int $at, int $size): array => [
        'exclusions' => [['start' => $at, 'length' => $size + 4]],
        'hash' => $sha(substr($image, 0, $at).substr($image, $at + 4)),
    ]]),
    // four bytes near the end of the image, where a JPEG may leave nothing out
    'exclusion-in-image' => new MaChange(hash: [0 => static fn (string $image, int $at, int $size): array => [
        'exclusions' => [['start' => $at, 'length' => $size], ['start' => strlen($image) - 20 + $size, 'length' => 4]],
        'hash' => $sha(substr($image, 0, -20).substr($image, -16)),
    ]]),
    'exclusion-in-second-part' => new MaChange(hash: [1 => static fn (string $image, int $at, int $size): array => [
        'exclusions' => [['start' => 10, 'length' => 4]],
        'hash' => $sha(substr($middle, 0, 10).substr($middle, 14)),
    ]]),
    'exclusion-of-whole-part' => new MaChange(hash: [1 => static fn (string $image, int $at, int $size): array => [
        'exclusions' => [['start' => 0, 'length' => strlen($middle)]],
        'hash' => $sha(''),
    ]]),
    'part-hash-wrong' => new MaChange(hash: [1 => static fn (string $image, int $at, int $size): array => ['hash' => $wrong]]),
    // AC8
    'binding-malformed' => new MaChange(binding: ['exclusions' => 'none']),
    'binding-missing' => new MaChange(binding: null),
    'binding-doubled' => new MaChange(more: ['c2pa.hash.data__1' => 'c2pa.hash.data']),
    'list-gathered' => new MaChange(gathered: ['c2pa.hash.multi-asset']),
    'no-list-in-claim' => new MaChange(omit: ['c2pa.hash.multi-asset']),
    // AC9
    'bmff-box-locator' => new MaChange(set: [1 => ['location' => ['bmffBox' => '/mpvd']]]),
    'both-locators' => new MaChange(place: [1 => static fn (int $o, int $l): array => ['byteOffset' => $o, 'length' => $l, 'bmffBox' => '/mpvd']]),
    'boxes-part' => new MaChange(
        more: ['c2pa.hash.boxes.part' => $boxesPart],
        reference: [1 => ['url' => 'self#jumbf=c2pa.assertions/c2pa.hash.boxes.part', 'hash' => $sha(substr(maAssertionBox('c2pa.hash.boxes.part', maCbor($boxesPart)), 8))]],
    ),
];
// ---- the image itself in two parts: after its first two bytes, and in the middle of the store (step 613) ----
$storeAt = maCarrier($jpeg)[1];
$headed = static function (int $to, array $map, Closure $hash) use ($sha): MaChange {
    /** @var array<string, mixed> $map */
    $label = 'c2pa.hash.data.part__7';
    $reference = ['url' => "self#jumbf=c2pa.assertions/{$label}", 'hash' => $sha(substr(maAssertionBox($label, maCbor($map)), 8))];

    return new MaChange(
        place: [0 => static fn (int $o, int $l): array => ['byteOffset' => $to, 'length' => $l - $to]],
        whole: static fn (array $parts): array => ['parts' => [['location' => ['byteOffset' => 0, 'length' => $to], 'hashAssertion' => $reference, 'optional' => false], ...$parts]],
        hash: [0 => $hash],
        more: [$label => $map],
    );
};
$image = maCarrier($jpeg)[0];
$changes['image-in-two'] = $headed(2, ['alg' => 'sha256', 'hash' => $sha(substr($image, 0, 2)), 'pad' => new CborBytes('')], static fn (string $image, int $at, int $size): array => [
    'exclusions' => [['start' => $at - 2, 'length' => $size]],
    'hash' => $sha(substr($image, 2)),
]);
$changes['store-in-two-parts'] = $headed($storeAt + 100, ['exclusions' => [['start' => $storeAt, 'length' => 100]], 'alg' => 'sha256', 'hash' => $sha(substr($image, 0, $storeAt)), 'pad' => new CborBytes('')], static fn (string $image, int $at, int $size): array => [
    'exclusions' => [['start' => 0, 'length' => $size - 100]],
    'hash' => $sha(substr($image, $at)),
]);
foreach ($changes as $name => $change) {
    $bytes = maWrite($jpeg, [$middle, $last], $change, $keys, $chain);
    file_put_contents("{$out}/{$name}.jpg", substr($bytes, 0, -strlen($last)));
}
$complete = maWrite($jpeg, [$middle, $last], $same, $keys, $chain);
file_put_contents("{$out}/complete.jpg", $complete);
// an Exif segment in the image, where its own part may leave bytes out, and those same places left out of the second part
$signed = (string) file_get_contents($jpeg);
$exif = "Exif\0\0II*\0\x08\0\0\0".str_repeat("\0", 100);
file_put_contents("{$keys}/exif.jpg", substr($signed, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($signed, 2));
$borrowed = maWrite("{$keys}/exif.jpg", [$middle, $last], new MaChange(hash: [1 => static fn (string $image, int $at, int $size): array => [
    'exclusions' => [['start' => 20, 'length' => 4]],
    'hash' => $sha(substr($middle, 0, 20).substr($middle, 24)),
]]), $keys, $chain);
file_put_contents("{$out}/exclusion-at-exif-place.jpg", substr($borrowed, 0, -strlen($last)));
$empty = maWrite($jpeg, ['', $middle, $last], $same, $keys, $chain);
file_put_contents("{$out}/part-of-length-zero.jpg", substr($empty, 0, -strlen($last)));
foreach ([64, 65] as $count) {   // the limit, and one more: the image, one-byte parts, the last part
    $many = maWrite($jpeg, [...array_fill(0, $count - 2, 'x'), $last], $same, $keys, $chain);
    file_put_contents("{$out}/parts-{$count}.jpg", substr($many, 0, -strlen($last)));
}
$updated = maWrite($jpeg, [$middle, $last], $same, $keys, $chain, true);
file_put_contents("{$out}/update-complete.jpg", $updated);
file_put_contents("{$out}/update.jpg", substr($updated, 0, -strlen($last)));
$inPng = maWrite($png, [$middle, $last], $same, $keys, $chain);
file_put_contents("{$out}/png-complete.png", $inPng);
file_put_contents("{$out}/png-optional-missing.png", substr($inPng, 0, -strlen($last)));

// ---- what c2patool says ----
$judge = static function (string $name, string $file, string $with) use ($tool, $oracles): void {
    $lines = [];
    exec(maSh($tool, $file, '--settings', $with).' 2>&1', $lines, $code);
    $answer = str_replace(dirname($file).'/', '', implode("\n", $lines))."\n";
    file_put_contents("{$oracles}/{$name}--0.29.1".($code === 0 ? '.json' : '.error.txt'), $answer);
    $report = $code === 0 ? json_decode($answer, true) : null;
    $results = is_array($report) && is_array($report['validation_results'] ?? null) ? $report['validation_results'] : [];
    $active = is_array($results['activeManifest'] ?? null) ? $results['activeManifest'] : [];
    $codes = [];
    foreach (['success', 'failure'] as $kind) {
        foreach (is_array($active[$kind] ?? null) ? $active[$kind] : [] as $entry) {
            if (is_array($entry) && is_string($entry['code'] ?? null) && ($kind === 'failure' || str_contains($entry['code'], 'AssetHash') || str_contains($entry['code'], 'dataHash'))) {
                $codes[] = $entry['code'];
            }
        }
    }
    printf("%-30s %-8s %s\n", $name, is_array($report) && is_string($report['validation_state'] ?? null) ? $report['validation_state'] : "exit {$code}", $code === 0 ? implode(' ', array_unique($codes)) : trim($answer));
};
foreach (glob("{$out}/*.{jpg,png}", GLOB_BRACE) ?: [] as $file) {
    $judge(pathinfo($file, PATHINFO_FILENAME), $file, $settings);
}
// the Pixel's two intermediates, each in an entry of its own kind: 0.29.1 reads a time-stamp anchor only there
$trust = $root.'/tests/Fixtures/trust/';
file_put_contents("{$out}/google-pixel.settings.json", json_encode([
    'trust' => ['anchors' => [
        ['trust_anchors' => (string) file_get_contents($trust.'google-c2pa-mobile-ica.pem'), 'trust_kind' => 'manifest'],
        ['trust_anchors' => (string) file_get_contents($trust.'google-c2pa-pixel-tsa-ica.pem'), 'trust_kind' => 'tsa'],
    ]],
    'verify' => ['verify_trust' => true],
], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
$pixel = (string) file_get_contents($root.'/tests/Fixtures/writers/google-20250919-pixel10-npld-picnic-table.jpg');
$first = 5806823;   // its first part's length; the second, the gain map, is optional
$flip = static fn (string $b, int $i): string => substr_replace($b, chr(ord($b[$i]) ^ 1), $i, 1);
foreach ([
    'pixel-as-signed' => $pixel,
    'pixel-optional-missing' => substr($pixel, 0, $first),
    'pixel-optional-cut' => substr($pixel, 0, $first + 15311),
    'pixel-optional-changed' => $flip($pixel, $first + 15311),
    'pixel-missing-and-image-changed' => $flip(substr($pixel, 0, $first), $first - 5000),
    'pixel-missing-and-replaced' => substr($pixel, 0, $first).str_repeat('x', 10),
    'pixel-appended' => $pixel.'x',
] as $name => $bytes) {
    file_put_contents("{$keys}/{$name}.jpg", $bytes);
    $judge($name, "{$keys}/{$name}.jpg", "{$out}/google-pixel.settings.json");
}
