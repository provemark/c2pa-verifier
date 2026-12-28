<?php

declare(strict_types=1);

/*
 * Step 644 (SPEC-096): files whose CAWG identity assertion is a cawg.x509.cose credential (CAWG Identity Assertion
 * 1.4 §8.2), written by c2patool 0.29.1 itself through its cawg_x509_signer setting, so that SPEC-096 is built
 * against an honest writer before any file is altered. Two throw-away hierarchies (root ← intermediate ← leaf):
 *   C2PA  the claim signer, P-256, EKU emailProtection (as tests/Fixtures/trust/store.cfg accepts)
 *   CAWG  the named actor, EKU id-kp-documentSigning (1.3.6.1.5.5.7.3.36, CAWG 1.4 §8.2.4), P-256 or Ed25519
 * The identity references c2pa.actions.v2 (c2patool adds the hard binding itself) with the role cawg.creator.
 *   x509-es256.png    PNG, the named actor signs with ES256
 *   x509-es256.jpg    JPEG, the same
 *   x509-ed25519.png  PNG, the named actor signs with Ed25519
 * Altered afterwards (step 645), each at the same length, the assertion's hash recomputed in the claim, the claim
 * signed again with the C2PA signer's key and a PNG's caBX CRC recomputed, so that only the identity is wrong:
 *   x509-es256-signature.png  x509-es256.png with one bit of the identity's COSE signature flipped
 *   x509-es256-payload.png    x509-es256.png with signer_payload changed after signing (role cawg.creator to
 *                             cawg.sponsor, the same length)
 * For trust (step 646), signed by c2patool as the first three:
 *   x509-email.png       the named actor's EKU is emailProtection, not documentSigning (no certificate policy)
 *   x509-no-aki.png      the named actor's certificate has no AuthorityKeyIdentifier (C2PA §14.5 profile)
 *   x509-expired.png     the named actor's certificate was valid from 2020-01-01 to 2021-01-01
 *   x509-es256-pixel.png x509-es256.png with one pixel byte changed: the C2PA data hash breaks
 * For the interim S/MIME model (step 647, CAWG 1.4 §8.2.4.1), signed by c2patool as the first three:
 *   x509-smime.png          the named actor's EKU is emailProtection, with the certificate policy
 *                           Sponsor-validated Multipurpose (2.23.140.1.5.3.2), one of the six §8.2.4.1 accepts
 *   x509-smime-mailbox.png  the same with Mailbox-validated Multipurpose (2.23.140.1.5.1.2), which it does not
 * For the identity's own time stamp (step 648, CAWG 1.4 §8.2.2.2): c2patool 0.29.1 writes none (its CAWG signer
 * drops tsa_url), so a token from a throw-away TSA (`openssl ts -reply`, P-256, EKU timeStamping) over the
 * identity's signature (the sigTst2 countersignature of C2PA §10.3.2.5) is put in the identity's unprotected
 * header afterwards. The room comes from pad1 (CAWG 1.4 §5.2) and then from the pad of the claim signature's
 * unprotected header (c2pa-rs reserves both): the manifest store keeps its length, so the hard binding, the
 * identity's references and its signature stay as they were; the boxes' lengths and the identity's hash in the
 * claim are made right and the claim is signed again, as for the altered files above:
 *   x509-tst.png          x509-es256.png's actor, a sound sigTst2 (one token, the TSA certificate in it)
 *   x509-tst-short.png    an actor whose certificate ended two minutes after signing, a sound sigTst2 from
 *                         inside that time
 *   x509-tst-two.png      two tokens in sigTst2 (without certificates, for room)
 *   x509-tst-imprint.png  one token over other bytes than the signature
 *   x509-tst-v1.png       the sound token under the v1 header sigTst
 * x509-cawg-tsa.settings.json is x509-cawg with the TSA root as a "tsa" entry (x509-tsa-root.pem).
 * For revocation (step 649, CAWG 1.4 §8.2.2.3): OCSP responses from `openssl ocsp`, signed by the issuer itself,
 * without certificates, stapled in the identity's unprotected rVals header ({"ocspVals": [bstr]}) beside the
 * sound sigTst2 of x509-tst.png, put in as the time stamp is:
 *   x509-ocsp-good.png             the named actor good
 *   x509-ocsp-revoked.png          the named actor revoked (keyCompromise) a second before the time stamp
 *   x509-ocsp-unknown.png          the responder does not know the named actor (its serial absent from its index)
 *   x509-ocsp-nostamp.png          the named actor good, without a time stamp of the identity's own
 *   x509-ocsp-revoked-nostamp.png  the named actor revoked, without a time stamp of the identity's own
 *   x509-ocsp-ca.png               the intermediate revoked (keyCompromise) by the root, without a time stamp
 *   x509-ocsp-later.png            the named actor revoked (keyCompromise) a day after the time stamp
 *   x509-ocsp-removed.png          the named actor revoked with the reason removeFromCRL, a reinstatement
 * In an ingredient (step 667): the parentOf ingredient is x509-es256.png broken, and c2patool records that failure in
 * the ingredient assertion, so it is acknowledged; the identity sits in a manifest whose C2PA validation failed:
 *   x509-ingredient.png                    x509-es256.png as it is, the control
 *   x509-ingredient-failed-signature.png   one byte of the ingredient's claim signature flipped
 *   x509-ingredient-stamped.png            the short-lived actor's file (ended two minutes after signing) as the
 *                                          parentOf ingredient, with a trusted time stamp for it in the active
 *                                          manifest's c2pa.time-stamp assertion (C2PA 2.4 §18.18; step 668)
 *   x509-ingredient-unstamped.png          the same without the assertion: the control
 *   x509-ingredient-changed-reference.png  one byte of the hash inside its c2pa.hash.data changed, an assertion the
 *                                          identity references
 * x509-ocsp-good.der is the good response alone, for a certificate-status assertion in a test.
 *
 * Usage: php bin/make-x509-identity-variants.php <scratch-dir> <c2patool-0.29.1>
 * The keys live in a scratch directory for the run and are deleted before it ends. Tooling, not the verification
 * path.
 *
 * Writes:
 *   tests/Fixtures/x509/<file>, x509-c2pa-root.pem, x509-cawg-root.pem, x509-none.settings.json (the C2PA root as a
 *   manifest anchor), x509-cawg.settings.json (the same, and a "cawg" entry with the CAWG root),
 *   x509-crossed.settings.json (both roots as legacy trust_anchors, no "cawg" entry: a C2PA anchor never anchors
 *   an identity) and x509-cawg-email.settings.json (the "cawg" entry with trust_config emailProtection)
 *   tests/Fixtures/c2patool/x509/<file>--<settings>--0.29.1.json
 */

require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/variant-helpers.php';

use Provemark\C2paVerifier\Container\JpegManifestStoreExtractor;
use Provemark\C2paVerifier\Container\PngManifestStoreExtractor;
use Provemark\C2paVerifier\Cose\CoseSign1;
use Provemark\C2paVerifier\Jumbf\JumbfParser;
use Provemark\C2paVerifier\Jumbf\Superbox;
use Provemark\C2paVerifier\Manifest\Manifest;
use Provemark\C2paVerifier\Manifest\ManifestStore;
use Provemark\C2paVerifier\Timestamp\TimestampCheck;

/** @var list<string> $argv */
$argv = $_SERVER['argv'];
[$scratch, $tool] = [$argv[1] ?? null, $argv[2] ?? ''];
exec(escapeshellarg($tool).' --version 2>&1', $versionLines);
if (! is_string($scratch) || ! is_dir($scratch) || ($versionLines[0] ?? '') !== 'c2patool 0.29.1') {
    fwrite(STDERR, "usage: php bin/make-x509-identity-variants.php <scratch-dir outside the repository> <c2patool-0.29.1>\n");
    exit(1);
}
$keys = rtrim($scratch, '/').'/x509-keys-'.bin2hex(random_bytes(4));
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

function xiRun(string $command): void
{
    $lines = [];
    $code = 0;
    exec($command.' 2>&1', $lines, $code);
    if ($code !== 0) {
        throw new RuntimeException("command failed ({$code}): {$command}\n".implode("\n", $lines));
    }
}

function xiSh(string ...$parts): string
{
    return implode(' ', array_map('escapeshellarg', $parts));
}

/**
 * A key (P-256 or Ed25519) and its certificate, self-signed or issued by $issuer; the key also as PKCS#8.
 *
 * @param  array{0: string, 1: string}|null  $dates  notBefore and notAfter as YYYYMMDDHHMMSSZ; null = from now, ten years
 * @param  string|null  $subject  the whole subject; null = the throw-away hierarchy's names with $cn
 */
function xiCert(string $keys, string $name, string $cn, string $section, ?string $issuer, string $serial, string $curve = 'p256', ?array $dates = null, ?string $subject = null): void
{
    if ($curve === 'ed25519') {
        xiRun(xiSh('openssl', 'genpkey', '-algorithm', 'ed25519', '-out', "{$keys}/{$name}.key"));
    } else {
        xiRun(xiSh('openssl', 'ecparam', '-genkey', '-name', 'prime256v1', '-noout', '-out', "{$keys}/{$name}.key"));
    }
    $subject ??= "/O=C2PA Verifier throw-away hierarchy/OU=FOR TESTING ONLY/CN={$cn}";
    if ($issuer === null) {
        xiRun(xiSh('openssl', 'req', '-x509', '-new', '-key', "{$keys}/{$name}.key", '-subj', $subject, '-days', '3650', '-set_serial', '0x'.$serial, '-config', "{$keys}/ext.cnf", '-extensions', $section, '-out', "{$keys}/{$name}.pem"));
    } else {
        xiRun(xiSh('openssl', 'req', '-new', '-key', "{$keys}/{$name}.key", '-subj', $subject, '-config', "{$keys}/ext.cnf", '-out', "{$keys}/{$name}.csr"));
        $validity = $dates === null ? ['-days', '3650'] : ['-not_before', $dates[0], '-not_after', $dates[1]];
        xiRun(xiSh('openssl', 'x509', '-req', '-in', "{$keys}/{$name}.csr", '-CA', "{$keys}/{$issuer}.pem", '-CAkey', "{$keys}/{$issuer}.key", '-set_serial', '0x'.$serial, ...[...$validity, '-extfile', "{$keys}/ext.cnf", '-extensions', $section, '-out', "{$keys}/{$name}.pem"]));
    }
    xiRun(xiSh('openssl', 'pkcs8', '-topk8', '-nocrypt', '-in', "{$keys}/{$name}.key", '-out', "{$keys}/{$name}.pk8"));
}

function xiRead(string $path): string
{
    $bytes = file_get_contents($path);
    if ($bytes === false) {
        throw new RuntimeException("cannot read {$path}");
    }

    return $bytes;
}

/** $source signed by the C2PA signer, its identity assertion by the named actor $actor with $alg. */
function xiSign(string $keys, string $tool, string $source, string $out, string $actor, string $alg): void
{
    file_put_contents("{$keys}/sign.json", (string) json_encode([
        'signer' => ['local' => ['alg' => 'es256', 'sign_cert' => xiRead("{$keys}/signer.pem").xiRead("{$keys}/c2pa-int.pem"), 'private_key' => xiRead("{$keys}/signer.pk8")]],
        'cawg_x509_signer' => ['local' => [
            'alg' => $alg, 'sign_cert' => xiRead("{$keys}/{$actor}.pem").xiRead("{$keys}/cawg-int.pem"), 'private_key' => xiRead("{$keys}/{$actor}.pk8"),
            'referenced_assertions' => ['c2pa.actions'], 'roles' => ['cawg.creator'],
        ]],
    ], JSON_UNESCAPED_SLASHES));
    file_put_contents("{$keys}/m.json", (string) json_encode([
        'claim_generator_info' => [['name' => 'c2pa-verifier x509 identity probes', 'version' => '1']],
        'assertions' => [['label' => 'c2pa.actions.v2', 'data' => ['actions' => [['action' => 'c2pa.created', 'digitalSourceType' => 'http://cv.iptc.org/newscodes/digitalsourcetype/digitalCapture']]]]],
    ], JSON_UNESCAPED_SLASHES));
    xiRun(xiSh($tool, $source, '-m', "{$keys}/m.json", '--settings', "{$keys}/sign.json", '-o', $out, '-f'));
}

/** @return array{0: Manifest, 1: string} the active manifest and the store's bytes */
function xiManifest(string $file): array
{
    $stream = fopen('php://memory', 'w+b');
    assert($stream !== false);
    fwrite($stream, $file);
    rewind($stream);
    $store = str_starts_with($file, "\x89PNG") ? (new PngManifestStoreExtractor)->extract($stream) : (new JpegManifestStoreExtractor)->extract($stream);
    fclose($stream);
    if ($store === null) {
        throw new RuntimeException('no manifest store');
    }

    return [ManifestStore::fromTree((new JumbfParser)->parse($store->bytes))->active, $store->bytes];
}

function xiSwap(string &$bytes, string $old, string $new): void
{
    if (strlen($old) !== strlen($new) || substr_count($bytes, $old) !== 1) {
        throw new RuntimeException(sprintf('expected one occurrence of %d bytes, to be replaced at the same length', strlen($old)));
    }
    $bytes = str_replace($old, $new, $bytes);
}

function xiCrc(string $file): string
{
    return str_starts_with($file, "\x89PNG") ? pngWithStore($file, substr($file, 41, bU32($file, 33))) : $file;
}

/** A DER ECDSA signature as R || S of $n bytes each (RFC 9053 §2.1). */
function xiRs(string $der, int $n): string
{
    $p = 2;
    $out = '';
    for ($i = 0; $i < 2; $i++) {
        $length = ord($der[$p + 1]);
        $out .= str_pad(ltrim(substr($der, $p + 2, $length), "\x00"), $n, "\x00", STR_PAD_LEFT);
        $p += 2 + $length;
    }

    return $out;
}

/**
 * The signed $file with its identity assertion's content changed by $alter at the same length, the assertion's
 * hash recomputed in the claim and the claim signed again (ES256) with the C2PA signer's $key.
 *
 * @param  Closure(string): string  $alter  the assertion's superbox content in, the altered content out
 */
function xiAlter(string $file, Closure $alter, string $key, string $label = 'cawg.identity'): string
{
    [$manifest, $store] = xiManifest($file);
    $payload = null;
    foreach ($manifest->assertionStore->children as $child) {
        if ($child instanceof Superbox && $child->description->label === $label) {
            $payload = substr($store, $child->offset + 8, $child->length - 8);
        }
    }
    if ($payload === null) {
        throw new RuntimeException("no {$label} assertion");
    }
    $newPayload = $alter($payload);
    xiSwap($file, $payload, $newPayload);
    xiSwap($file, hash('sha256', $payload, true), hash('sha256', $newPayload, true));
    $file = xiCrc($file);

    [$manifest] = xiManifest($file);
    $signature = $manifest->signatureBytes();
    if (substr($signature, -66, 2) !== "\x58\x40") {
        throw new RuntimeException('the claim\'s COSE_Sign1 does not end in a 64-byte signature');
    }
    file_put_contents(dirname($key).'/tbs', CoseSign1::fromBytes($signature)->sigStructure($manifest->claimBytes()));
    xiRun(xiSh('openssl', 'dgst', '-sha256', '-sign', $key, '-out', dirname($key).'/sig', dirname($key).'/tbs'));
    xiSwap($file, substr($signature, -64), xiRs(xiRead(dirname($key).'/sig'), 32));

    return xiCrc($file);
}

function xiBstr(string $b): string
{
    $n = strlen($b);

    return match (true) {
        $n < 24 => chr(0x40 + $n).$b,
        $n < 256 => "\x58".chr($n).$b,
        default => "\x59".pack('n', $n).$b,
    };
}

/** The big-endian 16-bit number at $at */
function xiU16(string $bytes, int $at): int
{
    return (ord($bytes[$at]) << 8) | ord($bytes[$at + 1]);
}

/** The longest run of zeros whose byte string, head included, takes at most $room bytes */
function xiPadLength(int $room): int
{
    for ($n = $room; $n >= 0; $n--) {
        if (strlen(xiBstr(str_repeat("\x00", $n))) <= $room) {
            return $n;
        }
    }
    throw new RuntimeException("no byte string fits in {$room} bytes");
}

/** $bytes with the big-endian 32-bit box length at $at changed by $by */
function xiLength(string $bytes, int $at, int $by): string
{
    return substr($bytes, 0, $at).pack('N', bU32($bytes, $at) + $by).substr($bytes, $at + 4);
}

/**
 * The signed PNG $file with its identity assertion's content changed by $alter, which may make it longer: the
 * pad of the claim signature's unprotected header shrinks by as much, so the manifest store keeps its length. The
 * lengths of the identity's boxes, the assertion store and the signature's boxes are made right, the identity's
 * hash in the claim recomputed and the claim signed again (ES256) with the C2PA signer's $key.
 *
 * @param  Closure(string): string  $alter  the assertion's superbox content in, the altered content out
 */
function xiGrow(string $file, Closure $alter, string $key): string
{
    [$manifest, $store] = xiManifest($file);
    $identity = null;
    foreach ($manifest->assertionStore->children as $child) {
        if ($child instanceof Superbox && $child->description->label === 'cawg.identity') {
            $identity = $child;
        }
    }
    $signature = null;
    foreach ($manifest->box->children as $child) {
        if ($child instanceof Superbox && $child->description->label === 'c2pa.signature') {
            $signature = $child;
        }
    }
    if ($identity === null || $signature === null || $signature->offset < $identity->offset) {
        throw new RuntimeException('no cawg.identity before a c2pa.signature');
    }
    $payload = substr($store, $identity->offset + 8, $identity->length - 8);
    $newPayload = $alter($payload);
    $grown = strlen($newPayload) - strlen($payload);

    // the claim signature's pad gives the room, from the back of the store forward so the offsets hold
    $cborAt = $signature->offset + 8 + bU32($store, $signature->offset + 8);
    $padAt = strpos($store, "\x63pad\x59", $cborAt);
    if ($padAt === false || $padAt > $signature->offset + $signature->length) {
        throw new RuntimeException('no pad of two-byte length in the claim signature');
    }
    $padLength = xiU16($store, $padAt + 5);
    $n = xiPadLength(3 + $padLength - $grown);
    if (strlen(xiBstr(str_repeat("\x00", $n))) !== 3 + $padLength - $grown) {
        throw new RuntimeException(sprintf('the claim signature\'s pad (%d bytes) cannot give %d bytes exactly', $padLength, $grown));
    }
    $store = substr($store, 0, $padAt + 4).xiBstr(str_repeat("\x00", $n)).substr($store, $padAt + 7 + $padLength);
    $store = xiLength(xiLength($store, $cborAt, -$grown), $signature->offset, -$grown);
    // the identity: its content, its cbor box (after the description box), itself, the assertion store
    $store = substr($store, 0, $identity->offset + 8).$newPayload.substr($store, $identity->offset + $identity->length);
    $store = xiLength($store, $identity->offset + 8 + bU32($store, $identity->offset + 8), $grown);
    $store = xiLength(xiLength($store, $identity->offset, $grown), $manifest->assertionStore->offset, $grown);
    // the hash over the content as it now stands, its cbor box's length included
    xiSwap($store, hash('sha256', $payload, true), hash('sha256', substr($store, $identity->offset + 8, $identity->length - 8 + $grown), true));
    $file = pngWithStore($file, $store);

    [$manifest] = xiManifest($file);
    $claimSignature = $manifest->signatureBytes();
    if (substr($claimSignature, -66, 2) !== "\x58\x40") {
        throw new RuntimeException('the claim\'s COSE_Sign1 does not end in a 64-byte signature');
    }
    file_put_contents(dirname($key).'/tbs', CoseSign1::fromBytes($claimSignature)->sigStructure($manifest->claimBytes()));
    xiRun(xiSh('openssl', 'dgst', '-sha256', '-sign', $key, '-out', dirname($key).'/sig', dirname($key).'/tbs'));
    xiSwap($file, substr($claimSignature, -64), xiRs(xiRead(dirname($key).'/sig'), 32));

    return xiCrc($file);
}

/**
 * The identity's COSE_Sign1 inside an assertion's content: [offset of its bytes, its bytes]
 *
 * @return array{0: int, 1: string}
 */
function xiIdentityCose(string $payload): array
{
    $at = strpos($payload, "\x69signature\x59");
    if ($at === false) {
        throw new RuntimeException('no signature of two-byte length in the identity');
    }
    $start = $at + 13;

    return [$start, substr($payload, $start, xiU16($payload, $at + 11))];
}

/** What a sigTst2 token covers for the identity's COSE_Sign1 in $payload (C2PA §10.3.2.5, as the verifier reads it) */
function xiCountersigned(string $payload): string
{
    return TimestampCheck::countersignedBytes(CoseSign1::fromBytes(xiIdentityCose($payload)[1]), 'sigTst2', '');
}

/** An RFC 3161 TimeStampToken (DER) from the throw-away TSA over the SHA-256 of $data, now; with its certificate or without */
function xiToken(string $keys, string $data, bool $withCert): string
{
    xiRun(xiSh('openssl', 'ts', '-query', '-digest', hash('sha256', $data), '-sha256', ...[...($withCert ? ['-cert'] : []), '-no_nonce', '-out', "{$keys}/q.tsq"]));
    xiRun(xiSh('openssl', 'ts', '-reply', '-config', "{$keys}/tsa.cnf", '-queryfile', "{$keys}/q.tsq", '-signer', "{$keys}/tsa.pem", '-inkey', "{$keys}/tsa.key", '-token_out', '-out', "{$keys}/tok.der"));

    return xiRead("{$keys}/tok.der");
}

/**
 * $payload with the identity's empty unprotected header replaced by $header (CBOR of a map), and pad1 shorter by
 * as much, so that the content keeps its length (CAWG 1.4 §5.2: pad1 is there to be replaced).
 */
function xiWithHeader(string $payload, string $header): string
{
    [$start, $cose] = xiIdentityCose($payload);
    // d2 84, the protected bstr, the unprotected map, nil, the 64-byte signature (58 40 …)
    $protectedLength = xiU16($cose, 3);
    $unprotectedAt = 5 + $protectedLength;
    if (! str_starts_with($cose, "\xd2\x84\x59") || substr($cose, $unprotectedAt, 4) !== "\xa0\xf6\x58\x40" || strlen($cose) !== $unprotectedAt + 68) {
        throw new RuntimeException('the identity\'s COSE_Sign1 is not d2 84, a protected header, {}, nil and a 64-byte signature');
    }
    $newCose = substr($cose, 0, $unprotectedAt).$header.substr($cose, $unprotectedAt + 1);
    $grown = strlen($newCose) - strlen($cose);
    $padAt = strpos($payload, "\x64pad1\x59", $start + strlen($cose));
    if ($padAt === false) {
        throw new RuntimeException('no pad1 of two-byte length after the signature');
    }
    $padLength = xiU16($payload, $padAt + 6);
    // what the new pad1, its head included, may take; what does not fit grows the content (xiGrow)
    $n = xiPadLength(max(1, 3 + $padLength - $grown));

    return substr($payload, 0, $start - 2).pack('n', strlen($newCose)).$newCose
        .substr($payload, $start + strlen($cose), $padAt + 5 - $start - strlen($cose)).xiBstr(str_repeat("\x00", $n))
        .substr($payload, $padAt + 8 + $padLength);
}

/** An OCSP response about $cert from its issuer $issuer, signed by it; $index is the responder's database */
function xiOcsp(string $keys, string $cert, string $issuer, string $index): string
{
    file_put_contents("{$keys}/index.txt", $index);
    xiRun(xiSh('openssl', 'ocsp', '-issuer', "{$keys}/{$issuer}.pem", '-cert', "{$keys}/{$cert}.pem", '-reqout', "{$keys}/req.der", '-no_nonce'));
    xiRun(xiSh('openssl', 'ocsp', '-index', "{$keys}/index.txt", '-CA', "{$keys}/{$issuer}.pem", '-rsigner', "{$keys}/{$issuer}.pem", '-rkey', "{$keys}/{$issuer}.key", '-reqin', "{$keys}/req.der", '-respout', "{$keys}/resp.der", '-ndays', '3650', '-resp_no_certs'));

    return xiRead("{$keys}/resp.der");
}

$root = dirname(__DIR__);
$dir = $root.'/tests/Fixtures/x509';
$oracles = $root.'/tests/Fixtures/c2patool/x509';
foreach ([$dir, $oracles] as $d) {
    if (! is_dir($d) && ! mkdir($d, 0755, true)) {
        throw new RuntimeException("cannot create {$d}");
    }
}

// ---- the two hierarchies ----
file_put_contents("{$keys}/ext.cnf", "[req]\ndistinguished_name=dn\n[dn]\n"
    ."[ca]\nbasicConstraints=critical,CA:TRUE\nkeyUsage=critical,keyCertSign,cRLSign\nsubjectKeyIdentifier=hash\nauthorityKeyIdentifier=keyid\n"
    ."[root]\nbasicConstraints=critical,CA:TRUE\nkeyUsage=critical,keyCertSign,cRLSign\nsubjectKeyIdentifier=hash\n"
    ."[leaf]\nbasicConstraints=critical,CA:FALSE\nkeyUsage=critical,digitalSignature\nextendedKeyUsage=emailProtection\nsubjectKeyIdentifier=hash\nauthorityKeyIdentifier=keyid\n"
    ."[actor]\nbasicConstraints=critical,CA:FALSE\nkeyUsage=critical,digitalSignature\nextendedKeyUsage=1.3.6.1.5.5.7.3.36\nsubjectKeyIdentifier=hash\nauthorityKeyIdentifier=keyid\n"
    ."[actor-noaki]\nbasicConstraints=critical,CA:FALSE\nkeyUsage=critical,digitalSignature\nextendedKeyUsage=1.3.6.1.5.5.7.3.36\nsubjectKeyIdentifier=hash\n"
    ."[tsa]\nbasicConstraints=critical,CA:FALSE\nkeyUsage=critical,digitalSignature\nextendedKeyUsage=critical,timeStamping\nsubjectKeyIdentifier=hash\nauthorityKeyIdentifier=keyid\n"
    ."[actor-smime]\nbasicConstraints=critical,CA:FALSE\nkeyUsage=critical,digitalSignature\nextendedKeyUsage=emailProtection\ncertificatePolicies=2.23.140.1.5.3.2\nsubjectKeyIdentifier=hash\nauthorityKeyIdentifier=keyid\n"
    ."[actor-mailbox]\nbasicConstraints=critical,CA:FALSE\nkeyUsage=critical,digitalSignature\nextendedKeyUsage=emailProtection\ncertificatePolicies=2.23.140.1.5.1.2\nsubjectKeyIdentifier=hash\nauthorityKeyIdentifier=keyid\n");
xiCert($keys, 'c2pa-root', 'Throw-away Root (x509 identity, C2PA)', 'root', null, '0E');
xiCert($keys, 'c2pa-int', 'Throw-away Intermediate (x509 identity, C2PA)', 'ca', 'c2pa-root', '1E');
xiCert($keys, 'signer', 'Signer (x509 identity)', 'leaf', 'c2pa-int', '2E');
xiCert($keys, 'cawg-root', 'Throw-away Root (x509 identity, CAWG)', 'root', null, '0F');
xiCert($keys, 'cawg-int', 'Throw-away Intermediate (x509 identity, CAWG)', 'ca', 'cawg-root', '1F');
xiCert($keys, 'actor-p256', 'Named Actor (x509 identity, P-256)', 'actor', 'cawg-int', '2F');
xiCert($keys, 'actor-ed25519', 'Named Actor (x509 identity, Ed25519)', 'actor', 'cawg-int', '3F', 'ed25519');
xiCert($keys, 'actor-email', 'Named Actor (x509 identity, emailProtection)', 'leaf', 'cawg-int', '4F');
xiCert($keys, 'actor-noaki', 'Named Actor (x509 identity, no AKI)', 'actor-noaki', 'cawg-int', '5F');
xiCert($keys, 'actor-smime', 'Named Actor (x509 identity, SMIME sponsor-validated)', 'actor-smime', 'cawg-int', '7F');
xiCert($keys, 'actor-mailbox', 'Named Actor (x509 identity, SMIME mailbox-validated)', 'actor-mailbox', 'cawg-int', '8F');
$shortEnds = time() + 120;
xiCert($keys, 'actor-short', 'Named Actor (x509 identity, short-lived)', 'actor', 'cawg-int', '9F', 'p256', [gmdate('YmdHis\Z', time() - 86400), gmdate('YmdHis\Z', $shortEnds)]);
// short names: a token names its TSA and the TSA's issuer more than once, and it must fit in pad1
xiCert($keys, 'tsa-root', '', 'root', null, '0D', subject: '/OU=TEST ONLY/CN=TSA Root');
xiCert($keys, 'tsa', '', 'tsa', 'tsa-root', '1D', subject: '/OU=TEST ONLY/CN=TSA');
file_put_contents("{$keys}/tsa.cnf", "[tsa]\ndefault_tsa = t\n[t]\nserial = {$keys}/tsa-serial\ncrypto_device = builtin\nsigner_digest = sha256\ndefault_policy = 1.3.6.1.4.1.99999.10\ndigests = sha256\naccuracy = secs:1\ness_cert_id_alg = sha256\ness_cert_id_chain = no\n");
file_put_contents("{$keys}/tsa-serial", "01\n");
xiCert($keys, 'actor-expired', 'Named Actor (x509 identity, expired)', 'actor', 'cawg-int', '6F', 'p256', ['20200101000000Z', '20210101000000Z']);
$c2paRoot = xiRead("{$keys}/c2pa-root.pem");
$cawgRoot = xiRead("{$keys}/cawg-root.pem");
file_put_contents("{$dir}/x509-c2pa-root.pem", $c2paRoot);
file_put_contents("{$dir}/x509-cawg-root.pem", $cawgRoot);
$tsaRoot = xiRead("{$keys}/tsa-root.pem");
file_put_contents("{$dir}/x509-tsa-root.pem", $tsaRoot);

// ---- the files ----
$files = [
    'x509-es256.png' => ['fixture-unsigned.png', 'actor-p256', 'es256'],
    'x509-es256.jpg' => ['fixture-unsigned.jpg', 'actor-p256', 'es256'],
    'x509-ed25519.png' => ['fixture-unsigned.png', 'actor-ed25519', 'ed25519'],
    'x509-email.png' => ['fixture-unsigned.png', 'actor-email', 'es256'],
    'x509-no-aki.png' => ['fixture-unsigned.png', 'actor-noaki', 'es256'],
    'x509-expired.png' => ['fixture-unsigned.png', 'actor-expired', 'es256'],
    'x509-smime.png' => ['fixture-unsigned.png', 'actor-smime', 'es256'],
    'x509-smime-mailbox.png' => ['fixture-unsigned.png', 'actor-mailbox', 'es256'],
];
xiSign($keys, $tool, "{$root}/tests/Fixtures/fixture-unsigned.png", "{$keys}/short.png", 'actor-short', 'es256');
// step 668: a token for short.png's claim signature, taken now, while the actor's certificate is still valid
[$shortManifest] = xiManifest(xiRead("{$keys}/short.png"));
$shortToken = xiToken($keys, substr($shortManifest->signatureBytes(), -64), true);   // the raw signature field, as c2pa-rs stamps it
foreach ($files as $name => [$source, $actor, $alg]) {
    xiSign($keys, $tool, "{$root}/tests/Fixtures/{$source}", "{$dir}/{$name}", $actor, $alg);
}
$sound = xiRead("{$dir}/x509-es256.png");
file_put_contents("{$dir}/x509-es256-signature.png", xiAlter($sound, static function (string $payload): string {
    // the identity's own COSE signature: the 64 bytes of R || S that end its COSE_Sign1, directly before the
    // key pad1 (the map is signer_payload, signature, pad1, pad2, as c2patool writes it); one bit of S flipped
    $end = strpos($payload, "\x64pad1");
    if ($end === false || substr($payload, $end - 66, 2) !== "\x58\x40") {
        throw new RuntimeException('the identity\'s COSE_Sign1 does not end in a 64-byte signature before pad1');
    }
    $payload[$end - 1] = chr(ord($payload[$end - 1]) ^ 0x01);

    return $payload;
}, "{$keys}/signer.key"));
file_put_contents("{$dir}/x509-es256-payload.png", xiAlter($sound, static function (string $payload): string {
    xiSwap($payload, 'cawg.creator', 'cawg.sponsor');

    return $payload;
}, "{$keys}/signer.key"));
file_put_contents("{$dir}/x509-es256-pixel.png", pngPixelChanged($sound));
$files += ['x509-es256-signature.png' => [], 'x509-es256-payload.png' => [], 'x509-es256-pixel.png' => []];

// ---- the identity's own time stamp (step 648) ----
/** @param string $key the header's name as CBOR text */
$sigTst = static function (string $key, string $tokens): string {
    return "\xa1".$key."\xa1\x69tstTokens".$tokens;
};
$entry = static fn (string $token): string => "\xa1\x63val".xiBstr($token);
/** @param Closure(string): string $header the header's CBOR for the countersigned bytes */
$stamp = static function (string $file, Closure $header) use ($keys): string {
    return xiGrow($file, static function (string $payload) use ($header): string {
        $made = $header(xiCountersigned($payload));
        assert(is_string($made));

        return xiWithHeader($payload, $made);
    }, "{$keys}/signer.key");
};
file_put_contents("{$dir}/x509-tst.png", $stamp($sound, static fn (string $tbs): string => $sigTst("\x67sigTst2", "\x81".$entry(xiToken($keys, $tbs, true)))));
file_put_contents("{$dir}/x509-tst-short.png", $stamp(xiRead("{$keys}/short.png"), static fn (string $tbs): string => $sigTst("\x67sigTst2", "\x81".$entry(xiToken($keys, $tbs, true)))));
file_put_contents("{$dir}/x509-tst-two.png", $stamp($sound, static fn (string $tbs): string => $sigTst("\x67sigTst2", "\x82".$entry(xiToken($keys, $tbs, false)).$entry(xiToken($keys, $tbs, false)))));
file_put_contents("{$dir}/x509-tst-imprint.png", $stamp($sound, static fn (string $tbs): string => $sigTst("\x67sigTst2", "\x81".$entry(xiToken($keys, $tbs.'other', true)))));
file_put_contents("{$dir}/x509-tst-v1.png", $stamp($sound, static fn (string $tbs): string => $sigTst("\x66sigTst", "\x81".$entry(xiToken($keys, $tbs, true)))));
$files += ['x509-tst.png' => [], 'x509-tst-short.png' => [], 'x509-tst-two.png' => [], 'x509-tst-imprint.png' => [], 'x509-tst-v1.png' => []];

// ---- revocation (step 649) ----
$expires = gmdate('ymdHis\Z', time() + 3650 * 86400);
$dn = '/O=C2PA Verifier throw-away hierarchy';
$revokedAt = gmdate('ymdHis\Z', time() - 1);
$ocsp = [
    'good' => xiOcsp($keys, 'actor-p256', 'cawg-int', "V\t{$expires}\t\t2F\tunknown\t{$dn}\n"),
    'revoked' => xiOcsp($keys, 'actor-p256', 'cawg-int', "R\t{$expires}\t{$revokedAt},keyCompromise\t2F\tunknown\t{$dn}\n"),
    'unknown' => xiOcsp($keys, 'actor-p256', 'cawg-int', "V\t{$expires}\t\t2E\tunknown\t{$dn}\n"),
    'later' => xiOcsp($keys, 'actor-p256', 'cawg-int', "R\t{$expires}\t".gmdate('ymdHis\Z', time() + 86400).",keyCompromise\t2F\tunknown\t{$dn}\n"),
    'removed' => xiOcsp($keys, 'actor-p256', 'cawg-int', "R\t{$expires}\t{$revokedAt},removeFromCRL\t2F\tunknown\t{$dn}\n"),
    'ca' => xiOcsp($keys, 'cawg-int', 'cawg-root', "R\t{$expires}\t{$revokedAt},keyCompromise\t1F\tunknown\t{$dn}\n"),
];
file_put_contents("{$dir}/x509-ocsp-good.der", $ocsp['good']);
$rVals = static fn (string $der): string => "\x65rVals\xa1\x68ocspVals\x81".xiBstr($der);
$stamped = static fn (string $der): Closure => static fn (string $tbs): string => "\xa2\x67sigTst2\xa1\x69tstTokens\x81".$entry(xiToken($keys, $tbs, true)).$rVals($der);
$bare = static fn (string $der): Closure => static fn (string $tbs): string => "\xa1".$rVals($der);
file_put_contents("{$dir}/x509-ocsp-good.png", $stamp($sound, $stamped($ocsp['good'])));
file_put_contents("{$dir}/x509-ocsp-revoked.png", $stamp($sound, $stamped($ocsp['revoked'])));
file_put_contents("{$dir}/x509-ocsp-unknown.png", $stamp($sound, $stamped($ocsp['unknown'])));
file_put_contents("{$dir}/x509-ocsp-nostamp.png", $stamp($sound, $bare($ocsp['good'])));
file_put_contents("{$dir}/x509-ocsp-revoked-nostamp.png", $stamp($sound, $bare($ocsp['revoked'])));
file_put_contents("{$dir}/x509-ocsp-ca.png", $stamp($sound, $bare($ocsp['ca'])));
file_put_contents("{$dir}/x509-ocsp-later.png", $stamp($sound, $stamped($ocsp['later'])));
file_put_contents("{$dir}/x509-ocsp-removed.png", $stamp($sound, $stamped($ocsp['removed'])));
// an identity in an ingredient manifest whose C2PA validation failed, the failure acknowledged (step 667)
$es256 = (string) file_get_contents("{$dir}/x509-es256.png");
[$es256Manifest] = xiManifest($es256);
$signatureTail = substr($es256Manifest->signatureBytes(), -16);
$broken = $es256;
xiSwap($broken, $signatureTail, substr($signatureTail, 0, 15).chr(ord($signatureTail[15]) ^ 0x01));
file_put_contents("{$keys}/failed-signature.png", xiCrc($broken));
$dataHash = $es256Manifest->assertions['c2pa.hash.data']->data;
assert(is_array($dataHash) && is_object($dataHash['hash'] ?? null) && property_exists($dataHash['hash'], 'bytes') && is_string($dataHash['hash']->bytes));
$hashBytes = $dataHash['hash']->bytes;
$broken = $es256;
xiSwap($broken, $hashBytes, chr(ord($hashBytes[0]) ^ 0x01).substr($hashBytes, 1));
file_put_contents("{$keys}/changed-reference.png", xiCrc($broken));
file_put_contents("{$keys}/plain.json", (string) json_encode([
    'signer' => ['local' => ['alg' => 'es256', 'sign_cert' => xiRead("{$keys}/signer.pem").xiRead("{$keys}/c2pa-int.pem"), 'private_key' => xiRead("{$keys}/signer.pk8")]],
], JSON_UNESCAPED_SLASHES));
file_put_contents("{$keys}/plain-m.json", (string) json_encode(['claim_generator_info' => [['name' => 'c2pa-verifier x509 identity probes', 'version' => '1']]], JSON_UNESCAPED_SLASHES));
copy("{$dir}/x509-es256.png", "{$keys}/sound.png");
foreach (['sound', 'failed-signature', 'changed-reference'] as $name) {
    xiRun(xiSh($tool, "{$root}/tests/Fixtures/fixture-unsigned.png", '-m', "{$keys}/plain-m.json", '--settings', "{$keys}/plain.json", '-p', "{$keys}/{$name}.png", '-o', $name === 'sound' ? "{$dir}/x509-ingredient.png" : "{$dir}/x509-ingredient-{$name}.png", '-f'));
}
$files += ['x509-ingredient.png' => [], 'x509-ingredient-failed-signature.png' => [], 'x509-ingredient-changed-reference.png' => []];
// step 668: an identity in an ingredient manifest judged at that manifest's own trusted time stamp
copy("{$keys}/short.png", "{$keys}/short-parent.png");
$n = strlen($shortToken);
file_put_contents("{$keys}/stamp-m.json", (string) json_encode(['claim_generator_info' => [['name' => 'c2pa-verifier x509 identity probes', 'version' => '1']], 'assertions' => [['label' => 'c2pa.time-stamp', 'data' => [$shortManifest->label => str_repeat('A', $n)]]]], JSON_UNESCAPED_SLASHES));
xiRun(xiSh($tool, "{$root}/tests/Fixtures/fixture-unsigned.png", '-m', "{$keys}/stamp-m.json", '--settings', "{$keys}/plain.json", '-p', "{$keys}/short-parent.png", '-o', "{$keys}/stamp-child.png", '-f'));
file_put_contents("{$dir}/x509-ingredient-stamped.png", xiAlter(xiRead("{$keys}/stamp-child.png"), static function (string $payload) use ($n, $shortToken): string {
    xiSwap($payload, ($n < 256 ? "\x78".chr($n) : "\x79".pack('n', $n)).str_repeat('A', $n), ($n < 256 ? "\x58".chr($n) : "\x59".pack('n', $n)).$shortToken);

    return $payload;
}, "{$keys}/signer.key", 'c2pa.time-stamp'));
xiRun(xiSh($tool, "{$root}/tests/Fixtures/fixture-unsigned.png", '-m', "{$keys}/plain-m.json", '--settings', "{$keys}/plain.json", '-p', "{$keys}/short-parent.png", '-o', "{$dir}/x509-ingredient-unstamped.png", '-f'));
$files += ['x509-ingredient-stamped.png' => [], 'x509-ingredient-unstamped.png' => []];
$files += ['x509-ocsp-later.png' => [], 'x509-ocsp-removed.png' => [], 'x509-ocsp-good.png' => [], 'x509-ocsp-revoked.png' => [], 'x509-ocsp-unknown.png' => [], 'x509-ocsp-nostamp.png' => [], 'x509-ocsp-revoked-nostamp.png' => [], 'x509-ocsp-ca.png' => []];
while (time() <= $shortEnds + 1) {
    sleep(1);   // the short-lived actor's certificate has ended before any file is judged
}

// ---- the settings ----
$none = ['verify' => ['verify_trust' => true], 'trust' => ['trust_anchors' => $c2paRoot, 'trust_config' => xiRead($root.'/tests/Fixtures/trust/store.cfg')]];
$cawg = $none;
$cawg['trust']['anchors'] = [['trust_kind' => 'cawg', 'trust_anchors' => $cawgRoot]];
$crossed = $none;
$crossed['trust']['trust_anchors'] = $c2paRoot.$cawgRoot;
$cawgEmail = $none;
$cawgEmail['trust']['anchors'] = [['trust_kind' => 'cawg', 'trust_anchors' => $cawgRoot, 'trust_config' => "1.3.6.1.5.5.7.3.4\n"]];
$cawgTsa = $cawg;
$cawgTsa['trust']['anchors'][] = ['trust_kind' => 'tsa', 'trust_anchors' => $tsaRoot];
$allSettings = ['x509-none' => $none, 'x509-cawg' => $cawg, 'x509-crossed' => $crossed, 'x509-cawg-email' => $cawgEmail, 'x509-cawg-tsa' => $cawgTsa];
foreach ($allSettings as $name => $settings) {
    file_put_contents("{$dir}/{$name}.settings.json", json_encode($settings, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
}

// ---- the oracle ----
foreach (array_keys($files) as $name) {
    foreach (array_keys($allSettings) as $settings) {
        $lines = [];
        exec(xiSh($tool, "{$dir}/{$name}", '--settings', "{$dir}/{$settings}.settings.json").' 2>&1', $lines);
        file_put_contents("{$oracles}/{$name}--{$settings}--0.29.1.json", implode("\n", $lines)."\n");
        $json = json_decode(implode("\n", $lines), true);
        printf("  %-18s %-10s %s\n", $name, $settings, is_array($json) && is_string($json['validation_state'] ?? null) ? $json['validation_state'] : 'error: '.substr(implode(' ', $lines), 0, 90));
    }
}
