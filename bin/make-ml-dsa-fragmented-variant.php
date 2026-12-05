<?php

declare(strict_types=1);

/*
 * SPEC-092 amendment 2 (step 574): a fragmented ISOBMFF stream whose init segment's claim is signed with ML-DSA-44,
 * so that FragmentedVerifier is seen to take the option.
 *
 *   mldsa44-fragmented-init.mp4   bmff-fragmented/init.mp4 with its claim re-signed by an ML-DSA-44 leaf (COSE alg
 *                                 −48) under a throw-away P-256 root. The claim is unchanged, so the merkle root over
 *                                 bmff-fragmented/seg_1…5.m4s still holds; the COSE keeps its length through its
 *                                 unprotected pad, and the C2PA box is excluded from the init segment's hash.
 *
 * Keys live in a scratch directory for the run and are deleted before it ends; the public root goes into the
 * settings file. Needs an OpenSSL CLI with ML-DSA (3.5 or later). Tooling, not the verification path.
 *
 * Usage: php bin/make-ml-dsa-fragmented-variant.php <scratch-dir> <out-dir>
 */

require __DIR__.'/../vendor/autoload.php';

use Provemark\C2paVerifier\Container\IsobmffManifestStoreExtractor;
use Provemark\C2paVerifier\Cose\CoseSign1;
use Provemark\C2paVerifier\Jumbf\JumbfParser;
use Provemark\C2paVerifier\Manifest\ManifestStore;

/** @var list<string> $argv */
$argv = $_SERVER['argv'];
[$scratch, $out] = [$argv[1] ?? null, $argv[2] ?? null];
if (! is_string($scratch) || ! is_dir($scratch) || ! is_string($out) || ! is_dir($out)) {
    fwrite(STDERR, "usage: php bin/make-ml-dsa-fragmented-variant.php <scratch-dir> <out-dir>\n");
    exit(1);
}
$keys = rtrim($scratch, '/').'/ml-dsa-fragmented-keys-'.bin2hex(random_bytes(4));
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

function mfRun(string ...$parts): void
{
    $lines = [];
    $code = 0;
    exec(implode(' ', array_map(escapeshellarg(...), $parts)).' 2>&1', $lines, $code);
    if ($code !== 0) {
        throw new RuntimeException("command failed ({$code}): ".implode(' ', $parts)."\n".implode("\n", $lines));
    }
}

function mfBstr(string $b): string
{
    $n = strlen($b);

    return ($n < 24 ? chr(0x40 + $n) : ($n < 256 ? "\x58".chr($n) : "\x59".pack('n', $n))).$b;
}

/** An ECDSA DER signature as COSE's fixed-width r || s. */
function mfDerToRs(string $der, int $width): string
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
function mfCose(string $claim, int $length, int $alg, string $key, string $leafDer, string $rootDer, string $keys): string
{
    $algBytes = match ($alg) {
        -7 => "\x26",          // CBOR −7
        -48 => "\x38\x2f",     // CBOR −48: one byte, 47, after 0x38
        default => throw new RuntimeException("alg {$alg} is not one this script signs with"),
    };
    $protected = "\xa2\x01".$algBytes."\x18\x21\x82".mfBstr($leafDer).mfBstr($rootDer);
    $draft = "\xd2\x84".mfBstr($protected)."\xa1\x63pad".mfBstr('')."\xf6".mfBstr(str_repeat("\0", 64));
    file_put_contents("{$keys}/tbs", CoseSign1::fromBytes($draft)->sigStructure($claim));
    if ($alg === -7) {
        mfRun('openssl', 'dgst', '-sha256', '-sign', $key, '-out', "{$keys}/sig", "{$keys}/tbs");
        $signature = mfDerToRs((string) file_get_contents("{$keys}/sig"), 32);
    } else {
        mfRun('openssl', 'pkeyutl', '-sign', '-rawin', '-inkey', $key, '-in', "{$keys}/tbs", '-out', "{$keys}/sig");
        $signature = (string) file_get_contents("{$keys}/sig");
    }
    $padLength = $length - (2 + strlen(mfBstr($protected)) + 5 + 3 + 1 + strlen(mfBstr($signature)));
    if ($padLength < 256) {
        throw new RuntimeException("the pad would be {$padLength} bytes");
    }
    $cose = "\xd2\x84".mfBstr($protected)."\xa1\x63pad\x59".pack('n', $padLength).str_repeat("\0", $padLength)."\xf6".mfBstr($signature);
    if (strlen($cose) !== $length) {
        throw new RuntimeException('COSE is '.strlen($cose)." bytes, not {$length}");
    }

    return $cose;
}

// ---- the throw-away hierarchy: a P-256 root and an ML-DSA-44 leaf ----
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
mfRun('openssl', 'ecparam', '-genkey', '-name', 'prime256v1', '-noout', '-out', "{$keys}/root.key");
mfRun('openssl', 'req', '-x509', '-new', '-sha256', '-key', "{$keys}/root.key", '-subj', $subject('ML-DSA fragmented probe root (P-256)'), '-days', '3650', '-config', "{$keys}/ext.cnf", '-extensions', 'root', '-out', "{$keys}/root.pem");
mfRun('openssl', 'genpkey', '-algorithm', 'ML-DSA-44', '-out', "{$keys}/leaf.key");
mfRun('openssl', 'req', '-new', '-key', "{$keys}/leaf.key", '-subj', $subject('ML-DSA fragmented probe, init segment'), '-config', "{$keys}/ext.cnf", '-out', "{$keys}/leaf.csr");
mfRun('openssl', 'x509', '-req', '-sha256', '-in', "{$keys}/leaf.csr", '-CA', "{$keys}/root.pem", '-CAkey', "{$keys}/root.key", '-set_serial', (string) random_int(1000, 999999), '-days', '3650', '-extfile', "{$keys}/ext.cnf", '-extensions', 'leaf', '-out', "{$keys}/leaf.pem");
$rootPem = (string) file_get_contents("{$keys}/root.pem");

// ---- the init segment ----
$source = dirname(__DIR__).'/tests/Fixtures/bmff-fragmented/init.mp4';
$init = (string) file_get_contents($source);
$stream = fopen($source, 'rb');
$extracted = $stream === false ? null : (new IsobmffManifestStoreExtractor)->extract($stream);
if ($extracted === null) {
    throw new RuntimeException('no store in init.mp4');
}
$active = ManifestStore::fromTree((new JumbfParser)->parse($extracted->bytes))->active;
$cose = $active->signatureBytes();
if (substr_count($init, $cose) !== 1) {
    throw new RuntimeException('the COSE is not in init.mp4 exactly once');
}
$at = (int) strpos($init, $cose);
$signed = substr_replace($init, mfCose($active->claimBytes(), strlen($cose), -48, "{$keys}/leaf.key", $pemToDer((string) file_get_contents("{$keys}/leaf.pem")), $pemToDer($rootPem), $keys), $at, strlen($cose));

$file = rtrim($out, '/').'/mldsa44-fragmented-init.mp4';
file_put_contents($file, $signed);
$settings = ['trust' => ['trust_anchors' => $rootPem, 'trust_config' => (string) file_get_contents(dirname(__DIR__).'/tests/Fixtures/trust/store.cfg')], 'verify' => ['verify_trust' => true]];
file_put_contents(rtrim($out, '/').'/mldsa44-fragmented-init.settings.json', json_encode($settings, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
printf("mldsa44-fragmented-init.mp4 %s\n", hash_file('sha256', $file));
