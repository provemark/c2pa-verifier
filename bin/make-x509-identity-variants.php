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
 */
function xiCert(string $keys, string $name, string $cn, string $section, ?string $issuer, string $serial, string $curve = 'p256', ?array $dates = null): void
{
    if ($curve === 'ed25519') {
        xiRun(xiSh('openssl', 'genpkey', '-algorithm', 'ed25519', '-out', "{$keys}/{$name}.key"));
    } else {
        xiRun(xiSh('openssl', 'ecparam', '-genkey', '-name', 'prime256v1', '-noout', '-out', "{$keys}/{$name}.key"));
    }
    $subject = "/O=C2PA Verifier throw-away hierarchy/OU=FOR TESTING ONLY/CN={$cn}";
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
function xiAlter(string $file, Closure $alter, string $key): string
{
    [$manifest, $store] = xiManifest($file);
    $payload = null;
    foreach ($manifest->assertionStore->children as $child) {
        if ($child instanceof Superbox && $child->description->label === 'cawg.identity') {
            $payload = substr($store, $child->offset + 8, $child->length - 8);
        }
    }
    if ($payload === null) {
        throw new RuntimeException('no cawg.identity assertion');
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
xiCert($keys, 'actor-expired', 'Named Actor (x509 identity, expired)', 'actor', 'cawg-int', '6F', 'p256', ['20200101000000Z', '20210101000000Z']);
$c2paRoot = xiRead("{$keys}/c2pa-root.pem");
$cawgRoot = xiRead("{$keys}/cawg-root.pem");
file_put_contents("{$dir}/x509-c2pa-root.pem", $c2paRoot);
file_put_contents("{$dir}/x509-cawg-root.pem", $cawgRoot);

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

// ---- the settings ----
$none = ['verify' => ['verify_trust' => true], 'trust' => ['trust_anchors' => $c2paRoot, 'trust_config' => xiRead($root.'/tests/Fixtures/trust/store.cfg')]];
$cawg = $none;
$cawg['trust']['anchors'] = [['trust_kind' => 'cawg', 'trust_anchors' => $cawgRoot]];
$crossed = $none;
$crossed['trust']['trust_anchors'] = $c2paRoot.$cawgRoot;
$cawgEmail = $none;
$cawgEmail['trust']['anchors'] = [['trust_kind' => 'cawg', 'trust_anchors' => $cawgRoot, 'trust_config' => "1.3.6.1.5.5.7.3.4\n"]];
$allSettings = ['x509-none' => $none, 'x509-cawg' => $cawg, 'x509-crossed' => $crossed, 'x509-cawg-email' => $cawgEmail];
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
