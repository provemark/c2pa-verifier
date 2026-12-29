<?php

declare(strict_types=1);

/*
 * Step 629 (SPEC-095 amendment 6): files with an identity claims aggregation credential that passes every check
 * of CAWG Identity Assertion 1.2 §8.1.5, made at run time, so that the path to `cawg.ica.credential_valid` is
 * walked end to end. `c2patool` 0.29.1 signs a fixture with a throw-away hierarchy (root ← intermediate ←
 * signer, P-256) and a placeholder assertion `cawg.identitx` (the length of `cawg.identity`). The placeholder is
 * then replaced, in place and at the same length, by an identity assertion (§5.2) whose credential is signed by
 * a throw-away `did:jwk` key: only the hard binding referenced, as the claim lists it; `pad1` (§6.2) takes up
 * the rest. The assertion's hash is recomputed in the claim, the claim signed again with the same key, and a
 * PNG's caBX CRC recomputed. The data hash is untouched: the store keeps its length.
 *   ica-ed25519.png        PNG, the credential signed with Ed25519 (EdDSA, -8)
 *   ica-es256.jpg          JPEG, the credential signed with ES256 (-7)
 *   ica-ed25519-pixel.png  ica-ed25519.png with one pixel byte changed: the data hash breaks
 *   ica-ed25519-credential-signature.png  the credential's signature with one bit flipped, the C2PA claim sound
 *   ica-did-web.png        PNG, the issuer did:web:example.org (RFC 2606), Ed25519, its DID document beside it
 *   ica-expected-fields.png  PNG, Ed25519, signer_payload and c2paAsset carrying the three expected_* fields of
 *                          1.2, which 1.4 §5.2 says to ignore (step 639, SPEC-095 amendment 10)
 *   ica-empty-containers.png  PNG, Ed25519, signer_payload and c2paAsset carrying an extra field (ignored, §7.1)
 *                          with an empty array and an empty map (step 640, SPEC-095 amendment 11)
 *   ica-empty-role.png     PNG, Ed25519, "role": [] in signer_payload and c2paAsset alike, which §5.2's CDDL
 *                          refuses ([1* tstr]; step 641, SPEC-095 amendment 12)
 * Step 651 (SPEC-095 amendment 13, AC16): the credential's own time stamp (CAWG 1.4 §8.1.5.2.5), a token from a
 * throw-away TSA (`openssl ts -reply`, P-256, EKU timeStamping) over the credential's COSE_Sign1 signature (v2),
 * in its unprotected header, which its signature does not cover:
 *   ica-tst.png            ica-ed25519.png's issuer, a sound sigTst2 (one token, the TSA certificate in it)
 *   ica-tst-imprint.png    the token over other bytes
 *   ica-tst-two.png        two tokens in the sigTst2 header
 *   ica-tst-v1.png         a v1 sigTst only, which a validator should ignore
 *   ica-tst-before.png     a sound sigTst2, and validFrom one day after the time stamp
 * Step 652 (SPEC-095 amendment 14, AC17): the credential's revocation status (CAWG 1.4 §8.1.5.2.7), a
 * credentialStatus that names a status list at example.org (RFC 2606), which is never fetched:
 *   ica-status.png         a BitstringStatusListEntry for revocation, the type 1.4 recommends
 *   ica-status-other.png   a StatusList2021Entry for revocation, a type this verifier does not support
 * Step 654 (SPEC-095 amendment 16, AC19): two status list credentials for ica-status.png's entry (W3C Bitstring
 * Status List 1.0 §2.2), COSE_Sign1 signed by its issuer, 131,072 entries, given by the caller under its URL:
 *   ica-status-good.list.cose     the bit at the entry's index unset
 *   ica-status-revoked.list.cose  the bit set
 * Step 655 (SPEC-095 amendment 17, AC20): two identity assertions in one manifest, cawg.identity (A) and
 * cawg.identity__1 (B), each with its own credential of the Ed25519 issuer and the hard binding referenced:
 *   ica-two.png            B references A with A's url and hash as the claim lists them (CAWG 1.4 §5.1.1)
 *   ica-two-hash.png       B references A with another hash
 *   ica-two-cycle.png      A references B and B references A: B holds the hash of an earlier A, A the hash of B
 * Step 657 (SPEC-095 amendment 19, AC21): an identity that references an assertion of an ingredient's manifest
 * (CAWG 1.4 §5.1.1, C2PA §18.16). The active manifest has a parentOf ingredient M, which has one, G:
 *   ica-ingredient.png         beside the hard binding, M's c2pa.actions.v2 as M's claim lists it
 *   ica-ingredient-deep.png    G's c2pa.actions.v2 as G's claim lists it (an ingredient of the ingredient)
 *   ica-ingredient-hash.png    M's c2pa.actions.v2 with another hash
 *   ica-ingredient-absent.png  an assertion of a manifest the store does not hold
 * Step 658 (SPEC-095 amendment 20, AC22): the specific hard binding (CAWG 1.4 §5.1.1, C2PA §15.12):
 *   ica-update.png             an update manifest; the identity references its parent's c2pa.hash.data
 *   ica-update-none.png        an update manifest; the identity references its own c2pa.actions.v2, no hard binding
 *   ica-binding-ingredient.png a standard manifest; the identity references only its ingredient M's c2pa.hash.data
 *   ica-binding-both.png       a standard manifest; its own c2pa.hash.data and M's
 *   ica-update-ingredient.png  a standard manifest whose parentOf ingredient is ica-update.png's: the identity sits in
 *                              an ingredient's update manifest, so its hard binding is found from there, not the active
 *   ica-ingredient-failed-signature.png   the parentOf ingredient is ica-ed25519.png with one byte of its claim
 *                              signature flipped; c2patool records that failure in the ingredient assertion, so it is
 *                              acknowledged (step 667): the identity sits in a manifest whose C2PA validation failed
 *   ica-ingredient-pixel.png   ica-update-ingredient.png with one pixel byte changed: the file is Invalid, the
 *                              identity's own manifest sound (step 667)
 *   ica-ingredient-stamped.png  the parentOf ingredient's identity has validFrom 2029-06-01, after the ingredient's
 *                              trusted time stamp (a token from the throw-away TSA over its claim signature, in the
 *                              active manifest's c2pa.time-stamp assertion, C2PA 2.4 §18.18) and before the validation
 *                              time; judged at its own manifest's time stamp, it is not yet valid (step 668)
 *   ica-ingredient-stamped-early.png  the same with validFrom 2025-12-20, before the stamp: the control (step 668)
 *   ica-active-beside-failed.png  the identity in the active manifest, sound; its parentOf ingredient is the broken
 *                              claim signature above, acknowledged: a failure of another manifest (step 667)
 *   ica-ingredient-changed-reference.png  the same with one byte of the hash inside its c2pa.hash.data changed: the
 *                              assertion the identity references no longer matches its hashed URI (step 667)
 *   ica-ingredient-acknowledged.png  the identity in the active manifest references its parentOf ingredient's
 *                              c2pa.thumbnail.claim as that claim lists it, but one byte of that thumbnail is changed,
 *                              so it no longer matches the claim; the failure is acknowledged (step 683)
 *
 * Usage: php bin/make-ica-variants.php <scratch-dir> <c2patool-0.29.1>
 * The C2PA keys live in a scratch directory for the run and are deleted before it ends; the did:jwk keys
 * never leave memory. Tooling, not the verification path.
 *
 * Writes:
 *   tests/Fixtures/ica/<file>, ica-did-web.did.json (step 631), ica-root.pem, ica-listed.settings.json (the root, and both issuers as
 *   trusted_ica_issuers of a "cawg" entry), ica-unlisted.settings.json (the root only), ica-tsa-root.pem and
 *   ica-listed-tsa.settings.json (ica-listed with the TSA root as a "tsa" entry; step 651)
 *   tests/Fixtures/c2patool/ica/<file>--<settings>--0.29.1.json, for every file but the did:web one: c2patool
 *   would fetch its document from example.org, a request outside that is not made
 */

require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/variant-helpers.php';

use Provemark\C2paVerifier\Cbor\CborBytes;
use Provemark\C2paVerifier\Cbor\CborTag;
use Provemark\C2paVerifier\Container\JpegManifestStoreExtractor;
use Provemark\C2paVerifier\Container\PngManifestStoreExtractor;
use Provemark\C2paVerifier\Cose\CoseSign1;
use Provemark\C2paVerifier\Jumbf\JumbfParser;
use Provemark\C2paVerifier\Jumbf\Superbox;
use Provemark\C2paVerifier\Manifest\HashedUri;
use Provemark\C2paVerifier\Manifest\Manifest;
use Provemark\C2paVerifier\Manifest\ManifestGraph;
use Provemark\C2paVerifier\Manifest\ManifestStore;
use Provemark\C2paVerifier\Timestamp\TimestampCheck;

/** @var list<string> $argv */
$argv = $_SERVER['argv'];
[$scratch, $tool] = [$argv[1] ?? null, $argv[2] ?? ''];
exec(escapeshellarg($tool).' --version 2>&1', $versionLines);
if (! is_string($scratch) || ! is_dir($scratch) || ($versionLines[0] ?? '') !== 'c2patool 0.29.1') {
    fwrite(STDERR, "usage: php bin/make-ica-variants.php <scratch-dir outside the repository> <c2patool-0.29.1>\n");
    exit(1);
}
$keys = rtrim($scratch, '/').'/ica-keys-'.bin2hex(random_bytes(4));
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

const IC_PLACEHOLDER = 'cawg.identitx';
const IC_LABEL = 'cawg.identity';

function icRun(string $command): void
{
    $lines = [];
    $code = 0;
    exec($command.' 2>&1', $lines, $code);
    if ($code !== 0) {
        throw new RuntimeException("command failed ({$code}): {$command}\n".implode("\n", $lines));
    }
}

function icSh(string ...$parts): string
{
    return implode(' ', array_map('escapeshellarg', $parts));
}

function icCert(string $keys, string $name, string $cn, string $section, ?string $issuer, string $serial): void
{
    icRun(icSh('openssl', 'ecparam', '-genkey', '-name', 'prime256v1', '-noout', '-out', "{$keys}/{$name}.key"));
    $subject = "/O=C2PA Verifier throw-away hierarchy/OU=FOR TESTING ONLY/CN={$cn}";
    if ($issuer === null) {
        icRun(icSh('openssl', 'req', '-x509', '-new', '-key', "{$keys}/{$name}.key", '-subj', $subject, '-days', '3650', '-set_serial', '0x'.$serial, '-config', "{$keys}/ext.cnf", '-extensions', $section, '-out', "{$keys}/{$name}.pem"));

        return;
    }
    icRun(icSh('openssl', 'req', '-new', '-key', "{$keys}/{$name}.key", '-subj', $subject, '-config', "{$keys}/ext.cnf", '-out', "{$keys}/{$name}.csr"));
    icRun(icSh('openssl', 'x509', '-req', '-in', "{$keys}/{$name}.csr", '-CA', "{$keys}/{$issuer}.pem", '-CAkey', "{$keys}/{$issuer}.key", '-set_serial', '0x'.$serial, '-days', '3650', '-extfile', "{$keys}/ext.cnf", '-extensions', $section, '-out', "{$keys}/{$name}.pem"));
}

/** $source signed by the throw-away signer with the placeholder assertion. */
function icSign(string $keys, string $tool, string $source, string $out): void
{
    file_put_contents("{$keys}/m.json", (string) json_encode([
        'alg' => 'es256', 'private_key' => "{$keys}/signer.pk8", 'sign_cert' => "{$keys}/signer-chain.pem",
        'claim_generator_info' => [['name' => 'c2pa-verifier ica probes', 'version' => '1']],
        'assertions' => [['label' => IC_PLACEHOLDER, 'data' => ['pad' => str_repeat('x', 4000)]]],
    ], JSON_UNESCAPED_SLASHES));
    icRun(icSh($tool, $source, '-m', "{$keys}/m.json", '-o', $out, '-f'));
}

/** $source signed with no placeholder, $parent (if any) its parentOf ingredient (step 657). */
function icSignPlain(string $keys, string $tool, string $source, string $out, ?string $parent): void
{
    file_put_contents("{$keys}/m0.json", (string) json_encode([
        'alg' => 'es256', 'private_key' => "{$keys}/signer.pk8", 'sign_cert' => "{$keys}/signer-chain.pem",
        'claim_generator_info' => [['name' => 'c2pa-verifier ica probes', 'version' => '1']],
    ], JSON_UNESCAPED_SLASHES));
    icRun(icSh($tool, $source, '-m', "{$keys}/m0.json", ...[...($parent === null ? [] : ['-p', $parent]), '-o', $out, '-f']));
}

/** $source signed with the placeholder assertion and $parent as its parentOf ingredient (step 657). */
function icSignWithParent(string $keys, string $tool, string $source, string $parent, string $out): void
{
    file_put_contents("{$keys}/m1.json", (string) json_encode([
        'alg' => 'es256', 'private_key' => "{$keys}/signer.pk8", 'sign_cert' => "{$keys}/signer-chain.pem",
        'claim_generator_info' => [['name' => 'c2pa-verifier ica probes', 'version' => '1']],
        'assertions' => [['label' => IC_PLACEHOLDER, 'data' => ['pad' => str_repeat('x', 4000)]]],
    ], JSON_UNESCAPED_SLASHES));
    icRun(icSh($tool, $source, '-m', "{$keys}/m1.json", '-p', $parent, '-o', $out, '-f'));
}

/** $source (signed) given an update manifest with the placeholder assertion: no hard binding of its own (step 658). */
function icSignUpdate(string $keys, string $tool, string $source, string $out): void
{
    file_put_contents("{$keys}/mu.json", (string) json_encode([
        'alg' => 'es256', 'private_key' => "{$keys}/signer.pk8", 'sign_cert' => "{$keys}/signer-chain.pem",
        'claim_generator_info' => [['name' => 'c2pa-verifier ica probes', 'version' => '1']],
        'assertions' => [['label' => IC_PLACEHOLDER, 'data' => ['pad' => str_repeat('x', 4000)]]],
    ], JSON_UNESCAPED_SLASHES));
    icRun(icSh($tool, $source, '-m', "{$keys}/mu.json", '--update', '-o', $out, '-f'));
}

/** $source signed with two placeholder assertions, which c2patool labels cawg.identitx and cawg.identitx__1. */
function icSignTwo(string $keys, string $tool, string $source, string $out): void
{
    file_put_contents("{$keys}/m2.json", (string) json_encode([
        'alg' => 'es256', 'private_key' => "{$keys}/signer.pk8", 'sign_cert' => "{$keys}/signer-chain.pem",
        'claim_generator_info' => [['name' => 'c2pa-verifier ica probes', 'version' => '1']],
        'assertions' => [['label' => IC_PLACEHOLDER, 'data' => ['pad' => str_repeat('x', 4000)]], ['label' => IC_PLACEHOLDER, 'data' => ['pad' => str_repeat('x', 4000)]]],
    ], JSON_UNESCAPED_SLASHES));
    icRun(icSh($tool, $source, '-m', "{$keys}/m2.json", '-o', $out, '-f'));
}

/** Definite-length CBOR of ints, text, byte strings, tags, lists and maps (an empty array is a map). */
function icCbor(mixed $value): string
{
    $head = static fn (int $major, int $n): string => match (true) {
        $n < 24 => pack('C', $major << 5 | $n),
        $n < 0x100 => pack('CC', $major << 5 | 24, $n),
        $n < 0x10000 => pack('Cn', $major << 5 | 25, $n),
        default => pack('CN', $major << 5 | 26, $n),
    };

    return match (true) {
        is_int($value) => $value >= 0 ? $head(0, $value) : $head(1, -1 - $value),
        is_string($value) => $head(3, strlen($value)).$value,
        $value instanceof CborBytes => $head(2, strlen($value->bytes)).$value->bytes,
        $value instanceof CborTag => $head(6, $value->number).icCbor($value->value),
        $value instanceof ArrayObject && count($value) === 0 => $head(4, 0),   // an empty array, which [] cannot say (a map here)
        is_array($value) && array_is_list($value) && $value !== [] => $head(4, count($value)).implode('', array_map(icCbor(...), $value)),
        is_array($value) => $head(5, count($value)).implode('', array_map(static fn (int|string $k, mixed $v): string => icCbor($k).icCbor($v), array_keys($value), $value)),
        default => throw new RuntimeException('cannot encode '.get_debug_type($value)),
    };
}

function icB64u(string $bytes): string
{
    return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
}

/**
 * A throw-away issuer: its did:jwk, its COSE alg, and a signer over a message. The secret stays in the closure.
 *
 * @return array{0: string, 1: int, 2: Closure(string): string}
 */
function icIssuer(string $kind): array
{
    if ($kind === 'ed25519') {
        $pair = sodium_crypto_sign_keypair();
        $secret = sodium_crypto_sign_secretkey($pair);
        // with `alg`, as c2pa-rs's own success.jpg writes it (RFC 7517 §4.4: optional)
        $jwk = ['alg' => 'EdDSA', 'crv' => 'Ed25519', 'kty' => 'OKP', 'x' => icB64u(sodium_crypto_sign_publickey($pair))];

        return ['did:jwk:'.icB64u((string) json_encode($jwk)), -8, static fn (string $m): string => sodium_crypto_sign_detached($m, $secret)];
    }
    $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
    $details = $key === false ? false : openssl_pkey_get_details($key);
    if ($key === false || $details === false || ! is_array($details['ec'] ?? null)) {
        throw new RuntimeException('no P-256 key');
    }
    $ec = $details['ec'];
    $coordinate = static function (string $name) use ($ec): string {
        $value = $ec[$name] ?? null;
        if (! is_string($value)) {
            throw new RuntimeException("no P-256 {$name}");
        }

        return str_pad($value, 32, "\0", STR_PAD_LEFT);
    };
    $jwk = ['crv' => 'P-256', 'kty' => 'EC', 'x' => icB64u($coordinate('x')), 'y' => icB64u($coordinate('y'))];

    return ['did:jwk:'.icB64u((string) json_encode($jwk)), -7, static function (string $m) use ($key): string {
        if (! openssl_sign($m, $der, $key, OPENSSL_ALGO_SHA256) || ! is_string($der)) {
            throw new RuntimeException('ES256 signing failed');
        }

        return icRs($der, 32);
    }];
}

/** An ECDSA DER signature (SEQUENCE of two INTEGERs) as r || s of $n bytes each. */
function icRs(string $der, int $n): string
{
    if (ord($der[0]) !== 0x30 || ord($der[1]) > 0x7F) {
        throw new RuntimeException('not a short DER SEQUENCE');
    }
    $rs = '';
    for ($i = 0, $q = 2; $i < 2; $i++) {
        if (ord($der[$q]) !== 0x02) {
            throw new RuntimeException('not a DER INTEGER');
        }
        $l = ord($der[$q + 1]);
        $rs .= str_pad(ltrim(substr($der, $q + 2, $l), "\0"), $n, "\0", STR_PAD_LEFT);
        $q += 2 + $l;
    }

    return $rs;
}

/**
 * The identity claims aggregation credential (CAWG 1.2 §8.1.2, VC data model 2.0) as a COSE_Sign1 (§8.1.4).
 *
 * @param  array{0: string, 1: int, 2: Closure(string): string}  $issuer
 * @param  array<string, mixed>  $asset  the signer_payload as JSON holds it (§8.1.2.6: byte strings as base64 text)
 * @param  array<string, string>|null  $status  a credentialStatus entry (§8.1.2.7), or none
 */
function icCredential(array $issuer, array $asset, bool $breakSignature = false, ?Closure $header = null, string $validFrom = '2025-12-20T00:00:00Z', ?array $status = null): string
{
    [$did, $alg, $sign] = $issuer;
    $vc = [
        '@context' => ['https://www.w3.org/ns/credentials/v2', 'https://cawg.io/identity/1.1/ica/context/'],
        'type' => ['VerifiableCredential', 'IdentityClaimsAggregationCredential'],
        'issuer' => $did,
        'validFrom' => $validFrom,
        'credentialSubject' => [
            'verifiedIdentities' => [[
                'type' => 'cawg.web_site',
                'uri' => 'https://example.org/',
                'verifiedAt' => '2025-12-19T00:00:00Z',
                'provider' => ['id' => 'https://example.org/provider', 'name' => 'Throw-away provider (FOR TESTING ONLY)'],
            ]],
            'c2paAsset' => $asset,
        ],
    ];
    if ($status !== null) {
        $vc['credentialStatus'] = $status;
    }
    $protected = icCbor([1 => $alg, 3 => 'application/vc']);
    $payload = (string) json_encode($vc, JSON_UNESCAPED_SLASHES);
    $signature = $sign(icCbor(['Signature1', new CborBytes($protected), new CborBytes(''), new CborBytes($payload)]));
    if ($breakSignature) {
        $signature[0] = chr(ord($signature[0]) ^ 0x01);
    }
    if ($header !== null) {
        // the unprotected header, from what a sigTst2 token covers (C2PA §10.3.2.5 v2, as the verifier reads it)
        $covered = TimestampCheck::countersignedBytes(new CoseSign1($protected, [], [], $signature, $alg, [], false, null, []), 'sigTst2', '');
        $made = $header($covered);
        assert(is_string($made));

        return "\xd2\x84".icCbor(new CborBytes($protected)).$made.icCbor(new CborBytes($payload)).icCbor(new CborBytes($signature));
    }

    return icCbor(new CborTag(18, [new CborBytes($protected), [], new CborBytes($payload), new CborBytes($signature)]));
}

/**
 * The identity assertion (§5.2) of exactly $length bytes, `pad1` taking up what the rest leaves.
 *
 * @param  array<string, mixed>  $signerPayload
 */
function icIdentity(array $signerPayload, string $cose, int $length): string
{
    $make = static fn (int $k): string => icCbor(['signer_payload' => $signerPayload, 'signature' => new CborBytes($cose), 'pad1' => new CborBytes(str_repeat("\0", $k))]);
    for ($k = $length - strlen($make(0)); $k >= 0 && $k > $length - strlen($make(0)) - 6; $k--) {
        if (strlen($make($k)) === $length) {
            return $make($k);
        }
    }
    throw new RuntimeException("no pad1 makes the identity assertion {$length} bytes");
}

/** $old replaced by $new (the same length) in $bytes, exactly $count times. */
function icSwap(string &$bytes, string $old, string $new, int $count): void
{
    if (strlen($old) !== strlen($new) || substr_count($bytes, $old) !== $count) {
        throw new RuntimeException(sprintf('expected %s %d time(s), found %d', bin2hex(substr($old, 0, 8)), $count, substr_count($bytes, $old)));
    }
    $bytes = str_replace($old, $new, $bytes);
}

/** @return array{0: Manifest, 1: string} the active manifest and the store's bytes */
function icManifest(string $file): array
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

/** A PNG's caBX CRC recomputed (the store right after IHDR, as c2patool writes it); a JPEG as it is. */
function icCrc(string $file): string
{
    return str_starts_with($file, "\x89PNG") ? pngWithStore($file, substr($file, 41, bU32($file, 33))) : $file;
}

/** An RFC 3161 TimeStampToken (DER) from the throw-away TSA over the SHA-256 of $data, now; with its certificate or without */
function icToken(string $keys, string $data, bool $withCert): string
{
    icRun(icSh('openssl', 'ts', '-query', '-digest', hash('sha256', $data), '-sha256', ...[...($withCert ? ['-cert'] : []), '-no_nonce', '-out', "{$keys}/q.tsq"]));
    icRun(icSh('openssl', 'ts', '-reply', '-config', "{$keys}/tsa.cnf", '-queryfile', "{$keys}/q.tsq", '-signer', "{$keys}/tsa.pem", '-inkey', "{$keys}/tsa.key", '-token_out', '-out', "{$keys}/tok.der"));

    return (string) file_get_contents("{$keys}/tok.der");
}

/**
 * The signed file with the placeholder replaced by an identity assertion whose credential $issuer signs, the
 * assertion's hash recomputed in the claim and the claim signed again with $key.
 *
 * @param  array{0: string, 1: int, 2: Closure(string): string}  $issuer
 * @param  array<string, string>|null  $status
 * @param  list<array{0: string, 1: string}>  $more  url and hash of each reference beyond the hard binding (step 657)
 * @param  array{0: string, 1: string}|false|null  $hardBinding  null: the claim's own c2pa.hash.data; url and hash: that one
 *                                                               instead; false: no hard binding (step 658)
 */
function icReplace(string $file, array $issuer, string $key, bool $breakCredential = false, bool $expectedFields = false, bool $emptyContainers = false, bool $emptyRole = false, ?Closure $header = null, string $validFrom = '2025-12-20T00:00:00Z', ?array $status = null, array $more = [], array|false|null $hardBinding = null): string
{
    [$manifest, $store] = icManifest($file);
    $payload = null;
    foreach ($manifest->assertionStore->children as $child) {
        if ($child instanceof Superbox && $child->description->label === IC_PLACEHOLDER) {
            $payload = substr($store, $child->offset + 8, $child->length - 8);
        }
    }
    if ($payload === null) {
        throw new RuntimeException('no placeholder assertion');
    }
    $descLength = bU32($payload, 0);
    $contentLength = bU32($payload, $descLength);
    if (substr($payload, $descLength + 4, 4) !== 'cbor' || $descLength + $contentLength !== strlen($payload)) {
        throw new RuntimeException('the placeholder is not one CBOR content box');
    }

    // the hard binding, as the claim lists it (§5.1.1: the same url, alg and hash); step 658: another, or none
    $binding = null;
    foreach ($manifest->claim->createdAssertions as $uri) {
        if (str_ends_with($uri->url, '/c2pa.hash.data')) {
            $binding = $uri;
        }
    }
    if (is_array($hardBinding)) {
        $binding = new HashedUri($hardBinding[0], new CborBytes($hardBinding[1]), null);
    }
    if ($binding === null && $hardBinding !== false) {
        throw new RuntimeException('no c2pa.hash.data in the claim');
    }
    $binding ??= new HashedUri('', new CborBytes(''), null);
    $reference = ['url' => $binding->url, 'hash' => new CborBytes($binding->hash->bytes)];
    if ($binding->alg !== null) {
        $reference['alg'] = $binding->alg;
    }
    $jsonReference = ['url' => $binding->url, 'hash' => base64_encode($binding->hash->bytes)];
    if ($binding->alg !== null) {
        $jsonReference['alg'] = $binding->alg;
    }
    // step 657: references beyond the hard binding, each url and hash as given (no alg, as the claims write them)
    [$references, $jsonReferences] = $hardBinding === false ? [[], []] : [[$reference], [$jsonReference]];
    foreach ($more as [$url, $hash]) {
        $references[] = ['url' => $url, 'hash' => new CborBytes($hash)];
        $jsonReferences[] = ['url' => $url, 'hash' => base64_encode($hash)];
    }
    $signerPayload = ['referenced_assertions' => $references, 'sig_type' => 'cawg.identity_claims_aggregation'];
    $asset = ['referenced_assertions' => $jsonReferences, 'sig_type' => 'cawg.identity_claims_aggregation'];
    if ($emptyRole) {
        // not the shape of §5.2 (role is [1* tstr]); bound alike, so only the envelope can tell
        $signerPayload['role'] = new ArrayObject;
        $asset['role'] = [];
    }
    if ($emptyContainers) {
        // an empty CBOR array and an empty map, which the binding must match with [] and {} (§8.1.2.6). Not in role:
        // §5.2 asks for one role at least. An extra field is ignored by the envelope (§7.1) and bound all the same
        $signerPayload['x-step-640'] = ['list' => new ArrayObject, 'map' => []];
        $asset['x-step-640'] = ['list' => [], 'map' => new stdClass];
    }
    if ($expectedFields) {
        // CAWG 1.2 §6.1.1–§6.1.3 shapes; what they hold is never read (1.4 §5.2: ignored), so throw-away values.
        // No empty list or map: in PHP both decode to [], and the binding then cannot tell them apart (step 639 note)
        $hash = str_repeat("\x5a", 32);
        $map = ['alg' => 'sha256', 'hash' => new CborBytes($hash)];
        $signerPayload += ['expected_partial_claim' => $map, 'expected_claim_generator' => $map, 'expected_countersigners' => [['partial_signer_payload' => ['referenced_assertions' => [$reference], 'sig_type' => 'cawg.x509.cose'], 'expected_credentials' => $map]]];
        $jsonMap = ['alg' => 'sha256', 'hash' => base64_encode($hash)];
        $asset += ['expected_partial_claim' => $jsonMap, 'expected_claim_generator' => $jsonMap, 'expected_countersigners' => [['partial_signer_payload' => ['referenced_assertions' => [$jsonReference], 'sig_type' => 'cawg.x509.cose'], 'expected_credentials' => $jsonMap]]];
    }
    $identity = icIdentity($signerPayload, icCredential($issuer, $asset, $breakCredential, $header, $validFrom, $status), $contentLength - 8);

    $description = substr($payload, 0, $descLength);
    icSwap($description, IC_PLACEHOLDER, IC_LABEL, 1);
    $newPayload = $description.substr($payload, $descLength, 8).$identity;
    icSwap($file, $payload, $newPayload, 1);
    icSwap($file, 'c2pa.assertions/'.IC_PLACEHOLDER, 'c2pa.assertions/'.IC_LABEL, 1);
    icSwap($file, hash('sha256', $payload, true), hash('sha256', $newPayload, true), 1);
    if (str_contains($file, IC_PLACEHOLDER)) {
        throw new RuntimeException('the placeholder label is still in the file');
    }

    return icResign(icCrc($file), $key);
}

/** The claim of $file signed again with $key: ES256 over the new Sig_structure, DER turned into R || S. */
function icResign(string $file, string $key): string
{
    [$manifest] = icManifest($file);
    $signature = $manifest->signatureBytes();
    if (substr($signature, -66, 2) !== "\x58\x40") {
        throw new RuntimeException('the COSE_Sign1 does not end in a 64-byte signature');
    }
    file_put_contents(dirname($key).'/tbs', CoseSign1::fromBytes($signature)->sigStructure($manifest->claimBytes()));
    icRun(icSh('openssl', 'dgst', '-sha256', '-sign', $key, '-out', dirname($key).'/sig', dirname($key).'/tbs'));
    icSwap($file, substr($signature, -64), icRs((string) file_get_contents(dirname($key).'/sig'), 32), 1);

    return icCrc($file);
}

/**
 * Step 655: both placeholders of $file replaced by identity assertions of $issuer, A (cawg.identity) and B
 * (cawg.identity__1), each referencing the hard binding; then by $mode: "sound" B references A, "hash" B
 * references A with another hash, "cycle" B references an earlier A and A references B.
 *
 * @param  array{0: string, 1: int, 2: Closure(string): string}  $issuer
 */
function icReplaceTwo(string $file, array $issuer, string $key, string $mode): string
{
    [$manifest, $store] = icManifest($file);
    $payloads = [];
    foreach ($manifest->assertionStore->children as $child) {
        if ($child instanceof Superbox && in_array($child->description->label, [IC_PLACEHOLDER, IC_PLACEHOLDER.'__1'], true)) {
            $payloads[$child->description->label] = substr($store, $child->offset + 8, $child->length - 8);
        }
    }
    if (! isset($payloads[IC_PLACEHOLDER], $payloads[IC_PLACEHOLDER.'__1'])) {
        throw new RuntimeException('not two placeholder assertions');
    }
    $binding = null;
    foreach ($manifest->claim->createdAssertions as $uri) {
        if (str_ends_with($uri->url, '/c2pa.hash.data')) {
            $binding = $uri;
        }
    }
    if ($binding === null) {
        throw new RuntimeException('no c2pa.hash.data in the claim');
    }
    $prefix = substr($binding->url, 0, (int) strrpos($binding->url, '/') + 1);
    /** @param list<array{0: string, 1: string}> $extra url and hash of each reference beyond the hard binding */
    $make = static function (string $payload, array $extra) use ($binding, $issuer): string {
        $descLength = bU32($payload, 0);
        $contentLength = bU32($payload, $descLength);
        if (substr($payload, $descLength + 4, 4) !== 'cbor' || $descLength + $contentLength !== strlen($payload)) {
            throw new RuntimeException('the placeholder is not one CBOR content box');
        }
        $references = [];
        $json = [];
        /** @var list<array{0: string, 1: string}> $all */
        $all = array_merge([[$binding->url, $binding->hash->bytes]], $extra);
        foreach ($all as [$url, $hash]) {
            $reference = ['url' => $url, 'hash' => new CborBytes($hash)];
            $jsonReference = ['url' => $url, 'hash' => base64_encode($hash)];
            if ($binding->alg !== null) {
                $reference['alg'] = $binding->alg;
                $jsonReference['alg'] = $binding->alg;
            }
            $references[] = $reference;
            $json[] = $jsonReference;
        }
        $identity = icIdentity(['referenced_assertions' => $references, 'sig_type' => 'cawg.identity_claims_aggregation'], icCredential($issuer, ['referenced_assertions' => $json, 'sig_type' => 'cawg.identity_claims_aggregation']), $contentLength - 8);
        $description = substr($payload, 0, $descLength);
        icSwap($description, IC_PLACEHOLDER, IC_LABEL, 1);

        return $description.substr($payload, $descLength, 8).$identity;
    };
    [$pa, $pb] = [$payloads[IC_PLACEHOLDER], $payloads[IC_PLACEHOLDER.'__1']];
    [$urlA, $urlB] = [$prefix.IC_LABEL, $prefix.IC_LABEL.'__1'];
    if ($mode === 'cycle') {
        $earlier = $make($pa, [[$urlB, str_repeat("\0", 32)]]);
        $b = $make($pb, [[$urlA, hash('sha256', $earlier, true)]]);
        $a = $make($pa, [[$urlB, hash('sha256', $b, true)]]);
    } else {
        $a = $make($pa, []);
        $hashA = hash('sha256', $a, true);
        if ($mode === 'hash') {
            $hashA[0] = chr(ord($hashA[0]) ^ 0x01);
        }
        $b = $make($pb, [[$urlA, $hashA]]);
    }
    foreach ([[$pa, $a], [$pb, $b]] as [$old, $new]) {
        icSwap($file, $old, $new, 1);
        icSwap($file, hash('sha256', $old, true), hash('sha256', $new, true), 1);
    }
    icSwap($file, 'c2pa.assertions/'.IC_PLACEHOLDER, 'c2pa.assertions/'.IC_LABEL, 2);
    if (str_contains($file, IC_PLACEHOLDER)) {
        throw new RuntimeException('a placeholder label is still in the file');
    }

    return icResign(icCrc($file), $key);
}

$root = dirname(__DIR__);
$dir = $root.'/tests/Fixtures/ica';
$oracles = $root.'/tests/Fixtures/c2patool/ica';
foreach ([$dir, $oracles] as $d) {
    if (! is_dir($d) && ! mkdir($d, 0755, true)) {
        throw new RuntimeException("cannot create {$d}");
    }
}

// ---- the C2PA hierarchy ----
file_put_contents("{$keys}/ext.cnf", "[req]\ndistinguished_name=dn\n[dn]\n"
    ."[ca]\nbasicConstraints=critical,CA:TRUE\nkeyUsage=critical,keyCertSign,cRLSign\nsubjectKeyIdentifier=hash\nauthorityKeyIdentifier=keyid\n"
    ."[root]\nbasicConstraints=critical,CA:TRUE\nkeyUsage=critical,keyCertSign,cRLSign\nsubjectKeyIdentifier=hash\n"
    ."[leaf]\nbasicConstraints=critical,CA:FALSE\nkeyUsage=critical,digitalSignature\nextendedKeyUsage=emailProtection\nsubjectKeyIdentifier=hash\nauthorityKeyIdentifier=keyid\n"
    ."[tsa]\nbasicConstraints=critical,CA:FALSE\nkeyUsage=critical,digitalSignature\nextendedKeyUsage=critical,timeStamping\nsubjectKeyIdentifier=hash\nauthorityKeyIdentifier=keyid\n");
icCert($keys, 'root', 'Throw-away Root (ica)', 'root', null, '0D');
icCert($keys, 'int', 'Throw-away Intermediate (ica)', 'ca', 'root', '1D');
icCert($keys, 'signer', 'Signer (ica)', 'leaf', 'int', '2D');
icRun(icSh('openssl', 'pkcs8', '-topk8', '-nocrypt', '-in', "{$keys}/signer.key", '-out', "{$keys}/signer.pk8"));
file_put_contents("{$keys}/signer-chain.pem", (string) file_get_contents("{$keys}/signer.pem").(string) file_get_contents("{$keys}/int.pem"));
$rootPem = (string) file_get_contents("{$keys}/root.pem");
file_put_contents("{$dir}/ica-root.pem", $rootPem);
icCert($keys, 'tsa-root', 'Throw-away TSA Root (ica)', 'root', null, '3D');
icCert($keys, 'tsa', 'Throw-away TSA (ica)', 'tsa', 'tsa-root', '4D');
file_put_contents("{$keys}/tsa.cnf", "[tsa]\ndefault_tsa = t\n[t]\nserial = {$keys}/tsa-serial\ncrypto_device = builtin\nsigner_digest = sha256\ndefault_policy = 1.3.6.1.4.1.99999.10\ndigests = sha256\naccuracy = secs:1\ness_cert_id_alg = sha256\ness_cert_id_chain = no\n");
file_put_contents("{$keys}/tsa-serial", "01\n");
$tsaRootPem = (string) file_get_contents("{$keys}/tsa-root.pem");
file_put_contents("{$dir}/ica-tsa-root.pem", $tsaRootPem);

// ---- the issuers and the files ----
$ed25519 = icIssuer('ed25519');
$web = icIssuer('ed25519');
$webJwk = json_decode((string) base64_decode(strtr(substr($web[0], strlen('did:jwk:')), '-_', '+/')), true);
$web[0] = 'did:web:example.org';
$webDocument = [
    '@context' => ['https://www.w3.org/ns/did/v1', 'https://w3id.org/security/suites/jws-2020/v1'],
    'id' => $web[0],
    'verificationMethod' => [['id' => $web[0].'#key-1', 'type' => 'JsonWebKey2020', 'controller' => $web[0], 'publicKeyJwk' => $webJwk]],
    'assertionMethod' => ['#key-1'],
];
$es256 = icIssuer('es256');
$key = "{$keys}/signer.key";
icSign($keys, $tool, $root.'/tests/Fixtures/fixture-unsigned.png', "{$keys}/p.png");
$png = icReplace((string) file_get_contents("{$keys}/p.png"), $ed25519, $key);
file_put_contents("{$dir}/ica-ed25519.png", $png);
file_put_contents("{$dir}/ica-ed25519-pixel.png", pngPixelChanged($png));
file_put_contents("{$dir}/ica-ed25519-credential-signature.png", icReplace((string) file_get_contents("{$keys}/p.png"), $ed25519, $key, true));
file_put_contents("{$dir}/ica-did-web.png", icReplace((string) file_get_contents("{$keys}/p.png"), $web, $key));
file_put_contents("{$dir}/ica-expected-fields.png", icReplace((string) file_get_contents("{$keys}/p.png"), $ed25519, $key, false, true));
file_put_contents("{$dir}/ica-empty-containers.png", icReplace((string) file_get_contents("{$keys}/p.png"), $ed25519, $key, false, false, true));
file_put_contents("{$dir}/ica-empty-role.png", icReplace((string) file_get_contents("{$keys}/p.png"), $ed25519, $key, false, false, false, true));
file_put_contents("{$dir}/ica-did-web.did.json", json_encode($webDocument, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
// the credential's own time stamp (step 651): {sigTst2: {tstTokens: [{val: token}, ...]}}, or a v1 sigTst
$entry = static fn (string $token): string => "\xa1\x63val".icCbor(new CborBytes($token));
$sigTst = static fn (string $key, string $tokens): string => "\xa1".$key."\xa1\x69tstTokens".$tokens;
$sound = static fn (string $covered): string => $sigTst("\x67sigTst2", "\x81".$entry(icToken($keys, $covered, true)));
$p = (string) file_get_contents("{$keys}/p.png");
file_put_contents("{$dir}/ica-tst.png", icReplace($p, $ed25519, $key, header: $sound));
file_put_contents("{$dir}/ica-tst-imprint.png", icReplace($p, $ed25519, $key, header: static fn (string $covered): string => $sigTst("\x67sigTst2", "\x81".$entry(icToken($keys, $covered.'other', true)))));
file_put_contents("{$dir}/ica-tst-two.png", icReplace($p, $ed25519, $key, header: static fn (string $covered): string => $sigTst("\x67sigTst2", "\x82".$entry(icToken($keys, $covered, false)).$entry(icToken($keys, $covered, false)))));
file_put_contents("{$dir}/ica-tst-v1.png", icReplace($p, $ed25519, $key, header: static fn (string $covered): string => $sigTst("\x66sigTst", "\x81".$entry(icToken($keys, $covered, true)))));
file_put_contents("{$dir}/ica-tst-before.png", icReplace($p, $ed25519, $key, header: $sound, validFrom: gmdate('Y-m-d\TH:i:s\Z', time() + 86400)));
// the credential's revocation status (step 652): an entry naming a list that is never fetched
$statusEntry = static fn (string $type): array => ['id' => 'https://example.org/status/1#94567', 'type' => $type, 'statusPurpose' => 'revocation', 'statusListIndex' => '94567', 'statusListCredential' => 'https://example.org/status/1'];
file_put_contents("{$dir}/ica-status.png", icReplace($p, $ed25519, $key, status: $statusEntry('BitstringStatusListEntry')));
file_put_contents("{$dir}/ica-status-other.png", icReplace($p, $ed25519, $key, status: $statusEntry('StatusList2021Entry')));
// the status list credentials (step 654), signed as the credential is (§3.6), the bit at 94567 unset and set
foreach (['good' => false, 'revoked' => true] as $name => $revoked) {
    $bits = str_repeat("\0", 16_384);
    if ($revoked) {
        $bits[intdiv(94567, 8)] = chr(0x80 >> (94567 % 8));
    }
    $list = (string) json_encode([
        '@context' => ['https://www.w3.org/ns/credentials/v2'],
        'id' => 'https://example.org/status/1',
        'type' => ['VerifiableCredential', 'BitstringStatusListCredential'],
        'issuer' => $ed25519[0],
        'validFrom' => '2025-12-20T00:00:00Z',
        'credentialSubject' => ['id' => 'https://example.org/status/1#list', 'type' => 'BitstringStatusList', 'statusPurpose' => 'revocation', 'encodedList' => 'u'.rtrim(strtr(base64_encode((string) gzencode($bits)), '+/', '-_'), '=')],
    ], JSON_UNESCAPED_SLASHES);
    $listProtected = icCbor([1 => $ed25519[1], 3 => 'application/vc']);
    $listSignature = $ed25519[2](icCbor(['Signature1', new CborBytes($listProtected), new CborBytes(''), new CborBytes($list)]));
    file_put_contents("{$dir}/ica-status-{$name}.list.cose", icCbor(new CborTag(18, [new CborBytes($listProtected), [], new CborBytes($list), new CborBytes($listSignature)])));
}
// an identity referencing an ingredient's assertion (step 657): G, then M with G as parent, then the file with M
icSignPlain($keys, $tool, $root.'/tests/Fixtures/fixture-unsigned.png', "{$keys}/g.png", null);
icSignPlain($keys, $tool, $root.'/tests/Fixtures/fixture-unsigned.png', "{$keys}/m.png", "{$keys}/g.png");
icSignWithParent($keys, $tool, $root.'/tests/Fixtures/fixture-unsigned.png', "{$keys}/m.png", "{$keys}/pi.png");
$pi = (string) file_get_contents("{$keys}/pi.png");
[$active, $piStore] = icManifest($pi);
$tree = ManifestStore::fromTree((new JumbfParser)->parse($piStore));
$actionsOf = static function (Manifest $m): array {
    foreach ($m->claim->createdAssertions as $uri) {
        if (str_ends_with($uri->url, '/c2pa.actions.v2')) {
            return [sprintf('self#jumbf=/c2pa/%s/c2pa.assertions/c2pa.actions.v2', $m->label), $uri->hash->bytes];
        }
    }
    throw new RuntimeException("no c2pa.actions.v2 in {$m->label}");
};
// M is the active manifest's parentOf ingredient, G is M's (each signed file also has its source as an
// ingredient without a manifest, so the graph tells them apart, not the labels)
$graph = ManifestGraph::fromStore($tree);
$parentOf = static function (string $label) use ($graph, $tree): ?Manifest {
    foreach ($graph->ingredients[$label] ?? [] as $ingredient) {
        $named = $ingredient->manifestLabel();
        if ($named !== null) {
            return $tree->manifests[$named] ?? null;
        }
    }

    return null;
};
$mManifest = $parentOf($active->label);
$gManifest = $mManifest === null ? null : $parentOf($mManifest->label);
if ($mManifest === null || $gManifest === null || count($tree->manifests) !== 3) {
    throw new RuntimeException('not the three manifests G, M and the active one');
}
[$mUrl, $mHash] = $actionsOf($mManifest);
$flipped = $mHash;
$flipped[0] = chr(ord($flipped[0]) ^ 0x01);
foreach ([
    'ica-ingredient.png' => [[$mUrl, $mHash]],
    'ica-ingredient-deep.png' => [$actionsOf($gManifest)],
    'ica-ingredient-hash.png' => [[$mUrl, $flipped]],
    'ica-ingredient-absent.png' => [['self#jumbf=/c2pa/urn:c2pa:00000000-0000-4000-8000-000000000657/c2pa.assertions/c2pa.actions.v2', $mHash]],
] as $name => $more) {
    file_put_contents("{$dir}/{$name}", icReplace($pi, $ed25519, $key, more: $more));
}
// step 683: a reference into M, but M's c2pa.thumbnail.claim changed after signing; the file that takes M' as
// its parent acknowledges that failure, which must still stop the identity that vouches for the assertion
$mBroken = (string) file_get_contents("{$keys}/m.png");
[$mTop, $mStore] = icManifest($mBroken);
$thumbnailBox = null;
foreach ($mTop->assertionStore->children as $box) {
    if ($box instanceof Superbox && $box->description->label === 'c2pa.thumbnail.claim') {
        $thumbnailBox = substr($mStore, $box->offset, $box->length);
    }
}
if ($thumbnailBox === null) {
    throw new RuntimeException('no c2pa.thumbnail.claim in M');
}
$middle = intdiv(strlen($thumbnailBox), 2);
$changedBox = substr($thumbnailBox, 0, $middle).chr(ord($thumbnailBox[$middle]) ^ 0x01).substr($thumbnailBox, $middle + 1);
icSwap($mBroken, $thumbnailBox, $changedBox, 1);
file_put_contents("{$keys}/m-broken.png", icCrc($mBroken));
icSignWithParent($keys, $tool, $root.'/tests/Fixtures/fixture-unsigned.png', "{$keys}/m-broken.png", "{$keys}/pib.png");
$pib = (string) file_get_contents("{$keys}/pib.png");
[$activeB, $pibStore] = icManifest($pib);
$treeB = ManifestStore::fromTree((new JumbfParser)->parse($pibStore));
$mBrokenManifest = $treeB->manifests[$mManifest->label] ?? null;
if ($mBrokenManifest === null) {
    throw new RuntimeException('M is not in the file that takes M\' as its parent');
}
$thumbnailOf = static function (Manifest $m): array {
    foreach ($m->claim->createdAssertions as $uri) {
        if (str_ends_with($uri->url, '/c2pa.thumbnail.claim')) {
            return [sprintf('self#jumbf=/c2pa/%s/c2pa.assertions/c2pa.thumbnail.claim', $m->label), $uri->hash->bytes];
        }
    }
    throw new RuntimeException("no c2pa.thumbnail.claim in {$m->label}");
};
file_put_contents("{$dir}/ica-ingredient-acknowledged.png", icReplace($pib, $ed25519, $key, more: [$thumbnailOf($mBrokenManifest)]));

// the specific hard binding (step 658)
$hashDataOf = static function (Manifest $m): array {
    foreach ($m->claim->createdAssertions as $uri) {
        if (str_ends_with($uri->url, '/c2pa.hash.data')) {
            return [sprintf('self#jumbf=/c2pa/%s/c2pa.assertions/c2pa.hash.data', $m->label), $uri->hash->bytes];
        }
    }
    throw new RuntimeException("no c2pa.hash.data in {$m->label}");
};
file_put_contents("{$dir}/ica-binding-ingredient.png", icReplace($pi, $ed25519, $key, hardBinding: $hashDataOf($mManifest)));
file_put_contents("{$dir}/ica-binding-both.png", icReplace($pi, $ed25519, $key, more: [$hashDataOf($mManifest)]));
icSignPlain($keys, $tool, $root.'/tests/Fixtures/fixture-unsigned.png', "{$keys}/s.png", null);
icSignUpdate($keys, $tool, "{$keys}/s.png", "{$keys}/u.png");
$u = (string) file_get_contents("{$keys}/u.png");
[$updateManifest, $uStore] = icManifest($u);
$uTree = ManifestStore::fromTree((new JumbfParser)->parse($uStore));
if (! $updateManifest->isUpdateManifest || count($uTree->manifests) !== 2) {
    throw new RuntimeException('not an update manifest over one standard manifest');
}
$standard = null;
foreach ($uTree->manifests as $other) {
    if ($other->label !== $updateManifest->label) {
        $standard = $other;
    }
}
assert($standard instanceof Manifest);
file_put_contents("{$dir}/ica-update.png", icReplace($u, $ed25519, $key, hardBinding: $hashDataOf($standard)));
file_put_contents("{$dir}/ica-update-none.png", icReplace($u, $ed25519, $key, hardBinding: false, more: [$actionsOf($updateManifest)]));
icSignPlain($keys, $tool, $root.'/tests/Fixtures/fixture-unsigned.png', "{$dir}/ica-update-ingredient.png", "{$dir}/ica-update.png");

// an identity in an ingredient manifest whose C2PA validation failed, the failure acknowledged (step 667)
$sound = (string) file_get_contents("{$dir}/ica-ed25519.png");
[$soundManifest] = icManifest($sound);
$signatureTail = substr($soundManifest->signatureBytes(), -16);
$broken = $sound;
icSwap($broken, $signatureTail, substr($signatureTail, 0, 15).chr(ord($signatureTail[15]) ^ 0x01), 1);
file_put_contents("{$keys}/failed-signature.png", icCrc($broken));
$dataHash = $soundManifest->assertions['c2pa.hash.data']->data;
assert(is_array($dataHash) && ($dataHash['hash'] ?? null) instanceof CborBytes);
$broken = $sound;
icSwap($broken, $dataHash['hash']->bytes, chr(ord($dataHash['hash']->bytes[0]) ^ 0x01).substr($dataHash['hash']->bytes, 1), 1);
file_put_contents("{$keys}/changed-reference.png", icCrc($broken));
foreach (['failed-signature', 'changed-reference'] as $name) {
    icSignPlain($keys, $tool, $root.'/tests/Fixtures/fixture-unsigned.png', "{$dir}/ica-ingredient-{$name}.png", "{$keys}/{$name}.png");
}
// an identity in an ingredient manifest that has a trusted time stamp of its own (step 668)
icSign($keys, $tool, $root.'/tests/Fixtures/fixture-unsigned.png', "{$keys}/stamp-p.png");
foreach (['ica-ingredient-stamped.png' => '2029-06-01T00:00:00Z', 'ica-ingredient-stamped-early.png' => '2025-12-20T00:00:00Z'] as $name => $from) {
    $parent = icReplace((string) file_get_contents("{$keys}/stamp-p.png"), $ed25519, $key, validFrom: $from);
    file_put_contents("{$keys}/stamp-parent.png", $parent);
    [$parentManifest] = icManifest($parent);
    $token = icToken($keys, substr($parentManifest->signatureBytes(), -64), true);   // the raw signature field, as c2pa-rs stamps it
    $n = strlen($token);
    file_put_contents("{$keys}/m-stamp.json", (string) json_encode([
        'alg' => 'es256', 'private_key' => "{$keys}/signer.pk8", 'sign_cert' => "{$keys}/signer-chain.pem",
        'claim_generator_info' => [['name' => 'c2pa-verifier ica probes', 'version' => '1']],
        'assertions' => [['label' => 'c2pa.time-stamp', 'data' => [$parentManifest->label => str_repeat('A', $n)]]],
    ], JSON_UNESCAPED_SLASHES));
    icRun(icSh($tool, $root.'/tests/Fixtures/fixture-unsigned.png', '-m', "{$keys}/m-stamp.json", '-p', "{$keys}/stamp-parent.png", '-o', "{$keys}/stamp-child.png", '-f'));
    $child = (string) file_get_contents("{$keys}/stamp-child.png");
    [$childManifest, $childStore] = icManifest($child);
    $payload = null;
    foreach ($childManifest->assertionStore->children as $box) {
        if ($box instanceof Superbox && $box->description->label === 'c2pa.time-stamp') {
            $payload = substr($childStore, $box->offset + 8, $box->length - 8);
        }
    }
    if ($payload === null) {
        throw new RuntimeException('no c2pa.time-stamp assertion');
    }
    $newPayload = $payload;
    icSwap($newPayload, ($n < 256 ? "\x78".chr($n) : "\x79".pack('n', $n)).str_repeat('A', $n), ($n < 256 ? "\x58".chr($n) : "\x59".pack('n', $n)).$token, 1);
    icSwap($child, $payload, $newPayload, 1);
    icSwap($child, hash('sha256', $payload, true), hash('sha256', $newPayload, true), 1);
    file_put_contents("{$dir}/{$name}", icResign(icCrc($child), $key));
}
file_put_contents("{$dir}/ica-ingredient-pixel.png", pngPixelChanged((string) file_get_contents("{$dir}/ica-update-ingredient.png")));
icSignWithParent($keys, $tool, $root.'/tests/Fixtures/fixture-unsigned.png', "{$keys}/failed-signature.png", "{$keys}/beside.png");
file_put_contents("{$dir}/ica-active-beside-failed.png", icReplace((string) file_get_contents("{$keys}/beside.png"), $ed25519, $key));

// two identity assertions in one manifest (step 655)
icSignTwo($keys, $tool, $root.'/tests/Fixtures/fixture-unsigned.png', "{$keys}/p2.png");
foreach (['ica-two.png' => 'sound', 'ica-two-hash.png' => 'hash', 'ica-two-cycle.png' => 'cycle'] as $name => $mode) {
    file_put_contents("{$dir}/{$name}", icReplaceTwo((string) file_get_contents("{$keys}/p2.png"), $ed25519, $key, $mode));
}
icSign($keys, $tool, $root.'/tests/Fixtures/fixture-unsigned.jpg', "{$keys}/p.jpg");
file_put_contents("{$dir}/ica-es256.jpg", icReplace((string) file_get_contents("{$keys}/p.jpg"), $es256, $key));

// ---- the settings ----
$base = ['verify' => ['verify_trust' => true], 'trust' => ['trust_anchors' => $rootPem, 'trust_config' => (string) file_get_contents($root.'/tests/Fixtures/trust/store.cfg')]];
$listed = $base;
$listed['trust']['anchors'] = [['trust_kind' => 'cawg', 'trust_anchors' => '', 'trusted_ica_issuers' => [$ed25519[0], $es256[0], $web[0]]]];
$listedTsa = $listed;
$listedTsa['trust']['anchors'][] = ['trust_kind' => 'tsa', 'trust_anchors' => $tsaRootPem];
foreach (['ica-unlisted' => $base, 'ica-listed' => $listed, 'ica-listed-tsa' => $listedTsa] as $name => $settings) {
    file_put_contents("{$dir}/{$name}.settings.json", json_encode($settings, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
}

// ---- the oracle ----
foreach (['ica-ed25519.png', 'ica-es256.jpg', 'ica-ed25519-pixel.png', 'ica-ed25519-credential-signature.png', 'ica-expected-fields.png', 'ica-empty-containers.png', 'ica-empty-role.png', 'ica-tst.png', 'ica-tst-imprint.png', 'ica-tst-two.png', 'ica-tst-v1.png', 'ica-tst-before.png', 'ica-status.png', 'ica-status-other.png', 'ica-two.png', 'ica-two-hash.png', 'ica-two-cycle.png', 'ica-ingredient.png', 'ica-ingredient-acknowledged.png', 'ica-ingredient-deep.png', 'ica-ingredient-hash.png', 'ica-ingredient-absent.png', 'ica-update.png', 'ica-update-none.png', 'ica-binding-ingredient.png', 'ica-binding-both.png', 'ica-update-ingredient.png', 'ica-ingredient-failed-signature.png', 'ica-ingredient-changed-reference.png', 'ica-active-beside-failed.png', 'ica-ingredient-pixel.png', 'ica-ingredient-stamped.png', 'ica-ingredient-stamped-early.png'] as $name) {
    foreach (['ica-unlisted', 'ica-listed', 'ica-listed-tsa'] as $settings) {
        $lines = [];
        exec(icSh($tool, "{$dir}/{$name}", '--settings', "{$dir}/{$settings}.settings.json").' 2>&1', $lines);
        file_put_contents("{$oracles}/{$name}--{$settings}--0.29.1.json", implode("\n", $lines)."\n");
        $json = json_decode(implode("\n", $lines), true);
        printf("  %-38s %-13s %s\n", $name, $settings, is_array($json) && is_string($json['validation_state'] ?? null) ? $json['validation_state'] : 'error: '.substr(implode(' ', $lines), 0, 90));
    }
}
