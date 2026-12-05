<?php

declare(strict_types=1);

/*
 * SPEC-092 amendment 1 (step 573): an ingredient manifest signed with ML-DSA-44, under an active manifest signed
 * with ES256, so that the option is seen to reach the ingredient check and not only the active manifest's.
 *
 *   mldsa44-ingredient   c2pa-rs/CACA.jpg (two manifests, the first the active one's ingredient). The ingredient's
 *                        claim is re-signed with an ML-DSA-44 leaf under a throw-away ML-DSA-44 root (COSE alg
 *                        −48; the chain itself carries an ML-DSA signature, so the chain check needs the option
 *                        too), the active claim with a P-256 leaf (ES256) under a throw-away P-256 root. Both roots
 *                        are anchors in the settings file. Every hash between them is recomputed:
 *                        the ingredient assertion's activeManifest (the manifest box) and claimSignature (the
 *                        signature box), then the active claim's hashed URI for that assertion. Each COSE keeps its
 *                        length through its unprotected pad, so the store keeps its length and the data hash holds.
 *
 * Keys live in a scratch directory for the run and are deleted before it ends; the public root goes into the
 * settings file. Needs an OpenSSL CLI with ML-DSA (3.5 or later). Tooling, not the verification path.
 *
 * Usage: php bin/make-ml-dsa-ingredient-variant.php <scratch-dir> <out-dir>
 * Writes mldsa44-ingredient.jpg and mldsa44-ingredient.settings.json into <out-dir>.
 */

require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/variant-helpers.php';

use Provemark\C2paVerifier\Cbor\CborBytes;
use Provemark\C2paVerifier\Container\JpegManifestStoreExtractor;
use Provemark\C2paVerifier\Cose\CoseSign1;
use Provemark\C2paVerifier\Jumbf\JumbfParser;
use Provemark\C2paVerifier\Manifest\ManifestStore;

/** @var list<string> $argv */
$argv = $_SERVER['argv'];
[$scratch, $out] = [$argv[1] ?? null, $argv[2] ?? null];
if (! is_string($scratch) || ! is_dir($scratch) || ! is_string($out) || ! is_dir($out)) {
    fwrite(STDERR, "usage: php bin/make-ml-dsa-ingredient-variant.php <scratch-dir> <out-dir>\n");
    exit(1);
}
$keys = rtrim($scratch, '/').'/ml-dsa-ingredient-keys-'.bin2hex(random_bytes(4));
if (! mkdir($keys, 0700)) {
    throw new RuntimeException("cannot create {$keys}");
}
register_shutdown_function(static function () use ($keys): void {
    foreach (glob("{$keys}/*") ?: [] as $file) {
        unlink($file);
    }
    if (is_dir($keys)) {
        rmdir($keys);
        echo "keys deleted: {$keys}\n";
    }
});

function miRun(string ...$parts): void
{
    $lines = [];
    $code = 0;
    exec(implode(' ', array_map(escapeshellarg(...), $parts)).' 2>&1', $lines, $code);
    if ($code !== 0) {
        throw new RuntimeException("command failed ({$code}): ".implode(' ', $parts)."\n".implode("\n", $lines));
    }
}

function miBstr(string $b): string
{
    $n = strlen($b);

    return ($n < 24 ? chr(0x40 + $n) : ($n < 256 ? "\x58".chr($n) : "\x59".pack('n', $n))).$b;
}

/** An ECDSA DER signature as COSE's fixed-width r || s. */
function miDerToRs(string $der, int $width): string
{
    $p = ord($der[1]) & 0x80 ? 2 + (ord($der[1]) & 0x7F) : 2;
    $rs = '';
    for ($i = 0; $i < 2; $i++) {
        if ($der[$p] !== "\x02") {
            throw new RuntimeException('not a DER ECDSA signature');
        }
        $length = ord($der[$p + 1]);
        $rs .= str_pad(ltrim(substr($der, $p + 2, $length), "\0"), $width, "\0", STR_PAD_LEFT);
        $p += 2 + $length;
    }

    return $rs;
}

/**
 * A COSE_Sign1 of exactly $length bytes over $claim: protected {1: alg, 33: [leaf, root]}, the pad taking the rest.
 *
 * @param  int  $alg  −7 (ES256) or −48 (ML-DSA-44)
 */
function miCose(string $claim, int $length, int $alg, string $key, string $leafDer, string $rootDer, string $keys): string
{
    $algBytes = match ($alg) {
        -7 => "\x26",          // CBOR −7
        -48 => "\x38\x2f",     // CBOR −48: one byte, 47, after 0x38
        default => throw new RuntimeException("alg {$alg} is not one this script signs with"),
    };
    $protected = "\xa2\x01".$algBytes."\x18\x21\x82".miBstr($leafDer).miBstr($rootDer);
    $draft = "\xd2\x84".miBstr($protected)."\xa1\x63pad".miBstr('')."\xf6".miBstr(str_repeat("\0", 64));
    file_put_contents("{$keys}/tbs", CoseSign1::fromBytes($draft)->sigStructure($claim));
    if ($alg === -7) {
        miRun('openssl', 'dgst', '-sha256', '-sign', $key, '-out', "{$keys}/sig", "{$keys}/tbs");
        $signature = miDerToRs((string) file_get_contents("{$keys}/sig"), 32);
    } else {
        miRun('openssl', 'pkeyutl', '-sign', '-rawin', '-inkey', $key, '-in', "{$keys}/tbs", '-out', "{$keys}/sig");
        $signature = (string) file_get_contents("{$keys}/sig");
    }
    $padLength = $length - (2 + strlen(miBstr($protected)) + 5 + 3 + 1 + strlen(miBstr($signature)));
    if ($padLength < 256) {
        throw new RuntimeException("the pad would be {$padLength} bytes");
    }
    $cose = "\xd2\x84".miBstr($protected)."\xa1\x63pad\x59".pack('n', $padLength).str_repeat("\0", $padLength)."\xf6".miBstr($signature);
    if (strlen($cose) !== $length) {
        throw new RuntimeException('COSE is '.strlen($cose)." bytes, not {$length}");
    }

    return $cose;
}

/** The JPEG with its APP11 pieces carrying $store, which has the old store's length (as step 56 writes it). */
function miJpegWithStore(string $jpeg, string $store): string
{
    $out = $jpeg;
    $offset = 0;
    $first = true;
    $p = 2;
    while ($p < strlen($jpeg) - 1 && $jpeg[$p] === "\xff" && ord($jpeg[$p + 1]) !== 0xDA) {
        $length = bU32("\0\0".substr($jpeg, $p + 2, 2), 0);
        if (ord($jpeg[$p + 1]) === 0xEB) {
            if ($first) {
                $out = substr_replace($out, substr($store, 0, 8), $p + 4 + 8, 8);   // LBox and TBox
                $offset = 8;
                $first = false;
            }
            $take = min($length - 2 - 16, strlen($store) - $offset);
            $out = substr_replace($out, substr($store, $offset, $take), $p + 4 + 16, $take);
            $offset += $take;
        }
        $p += 2 + $length;
    }
    if ($offset !== strlen($store)) {
        throw new RuntimeException("the JPEG carried {$offset} store bytes, not ".strlen($store));
    }

    return $out;
}

// ---- the throw-away hierarchy: one P-256 root, an ML-DSA-44 leaf and a P-256 leaf ----
file_put_contents("{$keys}/ext.cnf", <<<'CNF'
[req]
distinguished_name = dn
[dn]
[root]
basicConstraints = critical, CA:TRUE
keyUsage = critical, keyCertSign, cRLSign
subjectKeyIdentifier = hash
[leaf]
basicConstraints = critical, CA:FALSE
keyUsage = critical, digitalSignature
extendedKeyUsage = emailProtection
subjectKeyIdentifier = hash
authorityKeyIdentifier = keyid
CNF);
$subject = static fn (string $cn): string => "/O=C2PA Verifier throw-away hierarchy/OU=FOR TESTING ONLY/CN={$cn}";
$pemToDer = static fn (string $pem): string => (string) base64_decode(preg_replace('/-----[^-]+-----|\s/', '', $pem) ?? '', true);
miRun('openssl', 'ecparam', '-genkey', '-name', 'prime256v1', '-noout', '-out', "{$keys}/root.key");
miRun('openssl', 'req', '-x509', '-new', '-sha256', '-key', "{$keys}/root.key", '-subj', $subject('ML-DSA ingredient probe root (P-256)'), '-days', '3650', '-config', "{$keys}/ext.cnf", '-extensions', 'root', '-out', "{$keys}/root.pem");
miRun('openssl', 'genpkey', '-algorithm', 'ML-DSA-44', '-out', "{$keys}/root-mldsa.key");
miRun('openssl', 'req', '-x509', '-new', '-key', "{$keys}/root-mldsa.key", '-subj', $subject('ML-DSA ingredient probe root (ML-DSA-44)'), '-days', '3650', '-config', "{$keys}/ext.cnf", '-extensions', 'root', '-out', "{$keys}/root-mldsa.pem");
// leaf => [its key, the root that signs it, that root's digest option]
foreach (['ingredient' => [['-algorithm', 'ML-DSA-44'], 'root-mldsa', []], 'active' => [['-algorithm', 'EC', '-pkeyopt', 'ec_paramgen_curve:P-256'], 'root', ['-sha256']]] as $leaf => [$algorithm, $signer, $digest]) {
    miRun('openssl', 'genpkey', ...[...$algorithm, '-out', "{$keys}/{$leaf}.key"]);
    miRun('openssl', 'req', '-new', '-key', "{$keys}/{$leaf}.key", '-subj', $subject("ML-DSA ingredient probe, {$leaf}"), '-config', "{$keys}/ext.cnf", '-out', "{$keys}/{$leaf}.csr");
    miRun('openssl', 'x509', '-req', ...[...$digest, '-in', "{$keys}/{$leaf}.csr", '-CA', "{$keys}/{$signer}.pem", '-CAkey', "{$keys}/{$signer}.key", '-set_serial', (string) random_int(1000, 999999), '-days', '3650', '-extfile', "{$keys}/ext.cnf", '-extensions', 'leaf', '-out', "{$keys}/{$leaf}.pem"]);
}
$rootPem = (string) file_get_contents("{$keys}/root.pem");
$rootDer = $pemToDer($rootPem);
$mlDsaRootPem = (string) file_get_contents("{$keys}/root-mldsa.pem");

// ---- the store ----
$source = dirname(__DIR__).'/tests/Fixtures/c2pa-rs/CACA.jpg';
$jpeg = (string) file_get_contents($source);
$stream = fopen($source, 'rb');
$extracted = $stream === false ? null : (new JpegManifestStoreExtractor)->extract($stream);
if ($extracted === null) {
    throw new RuntimeException('no store in CACA.jpg');
}
$s = $extracted->bytes;
if (miJpegWithStore($jpeg, $s) !== $jpeg) {
    throw new RuntimeException('the APP11 rebuild is not byte-exact on the unchanged store');
}
$parse = static fn (string $bytes): ManifestStore => ManifestStore::fromTree((new JumbfParser)->parse($bytes));
$store = $parse($s);
$labels = array_keys($store->manifests);
$ingredient = $store->manifests[$labels[0]];
if ($ingredient === $store->active || count($labels) !== 2) {
    throw new RuntimeException('CACA.jpg is not the two-manifest store measured in step 56');
}

// 1. the ingredient's claim, signed with ML-DSA-44
$at = strpos($s, $ingredient->signatureBytes());
if ($at === false) {
    throw new RuntimeException('no COSE for the ingredient manifest');
}
$length = strlen($ingredient->signatureBytes());
$edited = substr_replace($s, miCose($ingredient->claimBytes(), $length, -48, "{$keys}/ingredient.key", $pemToDer((string) file_get_contents("{$keys}/ingredient.pem")), $pemToDer($mlDsaRootPem), $keys), $at, $length);

// 2. the active manifest's ingredient assertion: activeManifest (the manifest box) and claimSignature (the signature box)
$reparsed = $parse($edited);
$ingredientNow = $reparsed->manifests[$labels[0]];
$active = $reparsed->active;
$assertionBox = $active->assertionStore->child('c2pa.ingredient.v3') ?? throw new RuntimeException('no c2pa.ingredient.v3');
$data = $active->assertions['c2pa.ingredient.v3']->data;
if (! is_array($data) || ! is_array($data['activeManifest'] ?? null) || ! is_array($data['claimSignature'] ?? null)
    || ! $data['activeManifest']['hash'] instanceof CborBytes || ! $data['claimSignature']['hash'] instanceof CborBytes) {
    throw new RuntimeException('the ingredient assertion is not as measured');
}
$newHashes = [
    [$data['activeManifest']['hash']->bytes, hash('sha256', substr($edited, $ingredientNow->box->offset + 8, $ingredientNow->box->length - 8), true)],
    [$data['claimSignature']['hash']->bytes, hash('sha256', $ingredientNow->resolve($ingredientNow->claim->signatureUri)->payload(), true)],
];
foreach ($newHashes as [$old, $new]) {
    $hit = strpos($edited, $old, $assertionBox->offset);
    if ($hit === false || $hit > $assertionBox->offset + $assertionBox->length) {
        throw new RuntimeException('a recorded hash is not in the ingredient assertion box');
    }
    $edited = bReplace($edited, $hit, $old, $new);
}

// 3. the active claim's hashed URI for that assertion, then the active claim signed with ES256
$assertionHash = hash('sha256', substr($edited, $assertionBox->offset + 8, $assertionBox->length - 8), true);
$claimAt = strpos($edited, $active->claimBytes());
$oldEntry = null;
foreach ([...$active->claim->createdAssertions, ...$active->claim->gatheredAssertions] as $uri) {
    if (str_ends_with($uri->url, 'c2pa.ingredient.v3')) {
        $oldEntry = $uri->hash->bytes;
    }
}
$entryAt = $claimAt === false || $oldEntry === null ? false : strpos($edited, $oldEntry, $claimAt);
if ($claimAt === false || $oldEntry === null || $entryAt === false || $entryAt > $claimAt + strlen($active->claimBytes())) {
    throw new RuntimeException('the hashed URI for the ingredient assertion is not in the active claim');
}
$edited = bReplace($edited, $entryAt, $oldEntry, $assertionHash);
$claim = substr($edited, $claimAt, strlen($active->claimBytes()));
$activeAt = strpos($edited, $active->signatureBytes());
if ($activeAt === false) {
    throw new RuntimeException('no COSE for the active manifest');
}
$activeLength = strlen($active->signatureBytes());
$edited = substr_replace($edited, miCose($claim, $activeLength, -7, "{$keys}/active.key", $pemToDer((string) file_get_contents("{$keys}/active.pem")), $rootDer, $keys), $activeAt, $activeLength);
if (strlen($edited) !== strlen($s)) {
    throw new RuntimeException('the store changed length: the data hash would no longer hold');
}

$file = rtrim($out, '/').'/mldsa44-ingredient.jpg';
file_put_contents($file, miJpegWithStore($jpeg, $edited));
$settings = ['trust' => ['trust_anchors' => $rootPem.$mlDsaRootPem, 'trust_config' => (string) file_get_contents(dirname(__DIR__).'/tests/Fixtures/trust/store.cfg')], 'verify' => ['verify_trust' => true]];
file_put_contents(rtrim($out, '/').'/mldsa44-ingredient.settings.json', json_encode($settings, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
printf("mldsa44-ingredient.jpg %s\n", hash_file('sha256', $file));
