<?php

declare(strict_types=1);

/*
 * SPEC-092: ML-DSA claim signatures (C2PA 2.5 §12.3.1, RFC 9964). No signer makes them yet, so the PNG
 * fixture's manifest is re-signed here with throw-away keys, as bin/make-ecdsa-pairing-variants.php does
 * for ECDSA:
 *   mldsa44, mldsa65, mldsa87   an ML-DSA leaf key under a throw-away P-256 root (ecdsa-with-SHA256),
 *                               the claim signed with the matching COSE alg (−48, −49, −50)
 *   mldsa44-chain               an ML-DSA-44 leaf under a throw-away ML-DSA-44 root: the certificates
 *                               themselves carry ML-DSA signatures (§13.5.1.1, SPEC-092 AC9)
 *   alg44-key65                 alg −48 (ML-DSA-44) over a signature made with an ML-DSA-65 key (AC5)
 * x5chain = leaf + root. The signature is pure ML-DSA with an empty context (RFC 9964 §5):
 * `openssl pkeyutl -sign -rawin`. Keys live in a scratch directory for the run and are deleted before it
 * ends. Tooling, not the verification path. Needs an OpenSSL CLI with ML-DSA (3.5 or later).
 *
 * Usage: php bin/make-ml-dsa-variants.php <scratch-dir> <out-dir> [<c2patool>…]
 * Writes <probe>.png and <probe>.settings.json (the probe's root as anchor) into <out-dir> and prints each
 * c2patool's answer and this verifier's (default options), with the settings and without. When <out-dir>
 * is tests/Fixtures/<set>, each c2patool's JSON goes to tests/Fixtures/c2patool/<set>/
 * <probe>--<version>[--no-settings].json.
 */

require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/variant-helpers.php';

use Provemark\C2paVerifier\Container\PngManifestStoreExtractor;
use Provemark\C2paVerifier\Cose\CoseSign1;
use Provemark\C2paVerifier\Jumbf\JumbfParser;
use Provemark\C2paVerifier\Manifest\ManifestStore;

/** @var list<string> $argv */
$argv = $_SERVER['argv'];
[$scratch, $out] = [$argv[1] ?? null, $argv[2] ?? null];
$tools = array_slice($argv, 3);
if (! is_string($scratch) || ! is_dir($scratch) || ! is_string($out)) {
    fwrite(STDERR, "usage: php bin/make-ml-dsa-variants.php <scratch-dir> <out-dir> [<c2patool>…]\n");
    exit(1);
}
if (! is_dir($out) && ! mkdir($out, 0755, true)) {
    throw new RuntimeException("cannot create {$out}");
}
$keys = rtrim($scratch, '/').'/ml-dsa-keys-'.bin2hex(random_bytes(4));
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

function mdRun(string $command): string
{
    $lines = [];
    $code = 0;
    exec($command.' 2>&1', $lines, $code);
    if ($code !== 0) {
        throw new RuntimeException("command failed ({$code}): {$command}\n".implode("\n", $lines));
    }

    return implode("\n", $lines);
}

function mdSh(string ...$parts): string
{
    return implode(' ', array_map(escapeshellarg(...), $parts));
}

function mdBstr(string $b): string
{
    $n = strlen($b);

    return ($n < 24 ? chr(0x40 + $n) : ($n < 256 ? "\x58".chr($n) : "\x59".pack('n', $n))).$b;
}

// probe => [COSE alg, the leaf's key, the root that signs the leaf: 'ec' or an ML-DSA parameter set]
$probes = [
    'mldsa44' => [-48, 'ML-DSA-44', 'ec'],
    'mldsa65' => [-49, 'ML-DSA-65', 'ec'],
    'mldsa87' => [-50, 'ML-DSA-87', 'ec'],
    'mldsa44-chain' => [-48, 'ML-DSA-44', 'ML-DSA-44'],
    'alg44-key65' => [-48, 'ML-DSA-65', 'ec'],
];

// ---- the throw-away roots ----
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
mdRun(mdSh('openssl', 'ecparam', '-genkey', '-name', 'prime256v1', '-noout', '-out', "{$keys}/root-ec.key"));
mdRun(mdSh('openssl', 'req', '-x509', '-new', '-sha256', '-key', "{$keys}/root-ec.key", '-subj', $subject('ML-DSA probe root (P-256)'), '-days', '3650', '-config', "{$keys}/ext.cnf", '-extensions', 'root', '-out', "{$keys}/root-ec.pem"));
mdRun(mdSh('openssl', 'genpkey', '-algorithm', 'ML-DSA-44', '-out', "{$keys}/root-ML-DSA-44.key"));
mdRun(mdSh('openssl', 'req', '-x509', '-new', '-key', "{$keys}/root-ML-DSA-44.key", '-subj', $subject('ML-DSA probe root (ML-DSA-44)'), '-days', '3650', '-config', "{$keys}/ext.cnf", '-extensions', 'root', '-out', "{$keys}/root-ML-DSA-44.pem"));

// ---- the fixture's store and its signature box (step 31 offsets) ----
$root = dirname(__DIR__);
$png = (string) file_get_contents($root.'/tests/Fixtures/fixture-signed.png');
$stream = fopen($root.'/tests/Fixtures/fixture-signed.png', 'rb');
if ($stream === false) {
    throw new RuntimeException('cannot open the PNG fixture');
}
$extracted = (new PngManifestStoreExtractor)->extract($stream);
if ($extracted === null || strlen($extracted->bytes) !== 46025) {
    throw new RuntimeException('the PNG store is not the one measured in step 09');
}
$s = $extracted->bytes;
$COSE = 33728;
$COSE_LENGTH = 12305 - 8;
if (substr($s, $COSE, 2) !== "\xd2\x84") {
    throw new RuntimeException('the COSE_Sign1 is not where step 31 measured it');
}
$claimBytes = ManifestStore::fromTree((new JumbfParser)->parse($s))->active->claimBytes();
$storeCfg = (string) file_get_contents($root.'/tests/Fixtures/trust/store.cfg');

foreach ($probes as $probe => [$alg, $keyType, $signer]) {
    $rootName = $signer === 'ec' ? 'root-ec' : "root-{$signer}";
    $rootPem = (string) file_get_contents("{$keys}/{$rootName}.pem");
    mdRun(mdSh('openssl', 'genpkey', '-algorithm', $keyType, '-out', "{$keys}/{$probe}.key"));
    mdRun(mdSh('openssl', 'req', '-new', '-key', "{$keys}/{$probe}.key", '-subj', $subject("ML-DSA probe {$probe}"), '-config', "{$keys}/ext.cnf", '-out', "{$keys}/{$probe}.csr"));
    $digest = $signer === 'ec' ? ['-sha256'] : [];
    mdRun(mdSh('openssl', 'x509', '-req', ...[...$digest, '-in', "{$keys}/{$probe}.csr", '-CA', "{$keys}/{$rootName}.pem", '-CAkey', "{$keys}/{$rootName}.key", '-set_serial', (string) random_int(1000, 999999), '-days', '3650', '-extfile', "{$keys}/ext.cnf", '-extensions', 'leaf', '-out', "{$keys}/{$probe}.pem"]));
    $leafDer = $pemToDer((string) file_get_contents("{$keys}/{$probe}.pem"));

    // the protected header: {1: alg, 33: [leaf, root]}; −48…−50 are one-byte negative integers after 0x38
    $protected = "\xa2\x01\x38".chr(-1 - $alg)."\x18\x21\x82".mdBstr($leafDer).mdBstr($pemToDer($rootPem));
    $draft = "\xd2\x84".mdBstr($protected)."\xa1\x63pad".mdBstr('')."\xf6".mdBstr(str_repeat("\0", 64));
    file_put_contents("{$keys}/{$probe}.tbs", CoseSign1::fromBytes($draft)->sigStructure($claimBytes));
    mdRun(mdSh('openssl', 'pkeyutl', '-sign', '-rawin', '-inkey', "{$keys}/{$probe}.key", '-in', "{$keys}/{$probe}.tbs", '-out', "{$keys}/{$probe}.sig"));
    $signature = (string) file_get_contents("{$keys}/{$probe}.sig");
    $fixed = 2 + strlen(mdBstr($protected)) + 5 + 3 + 1 + strlen(mdBstr($signature));
    $padLength = $COSE_LENGTH - $fixed;
    if ($padLength < 256) {
        throw new RuntimeException("{$probe}: the pad would be {$padLength} bytes");
    }
    $cose = "\xd2\x84".mdBstr($protected)."\xa1\x63pad\x59".pack('n', $padLength).str_repeat("\0", $padLength)."\xf6".mdBstr($signature);
    if (strlen($cose) !== $COSE_LENGTH) {
        throw new RuntimeException("{$probe}: COSE is ".strlen($cose)." bytes, not {$COSE_LENGTH}");
    }
    file_put_contents("{$out}/{$probe}.png", pngWithStore($png, substr($s, 0, $COSE).$cose.substr($s, $COSE + $COSE_LENGTH)));
    $settings = ['trust' => ['trust_anchors' => $rootPem, 'trust_config' => $storeCfg], 'verify' => ['verify_trust' => true]];
    file_put_contents("{$out}/{$probe}.settings.json", json_encode($settings, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
    // OpenSSL's own answer on the signature, with the key the probe signed with
    mdRun(mdSh('openssl', 'pkey', '-in', "{$keys}/{$probe}.key", '-pubout', '-out', "{$keys}/{$probe}.pub"));
    $ossl = trim((string) shell_exec(mdSh('openssl', 'pkeyutl', '-verify', '-rawin', '-pubin', '-inkey', "{$keys}/{$probe}.pub", '-in', "{$keys}/{$probe}.tbs", '-sigfile', "{$keys}/{$probe}.sig").' 2>&1'));
    printf("%-14s alg %d, %s key, leaf signed by %s, signature %d bytes, COSE pad %d; openssl pkeyutl -verify: %s\n", $probe, $alg, $keyType, $rootName, strlen($signature), $padLength, $ossl);
}

// ---- the answers ----
$summary = static function (string $json): string {
    $j = json_decode($json, true);
    if (! is_array($j) || ! is_string($j['validation_state'] ?? null)) {
        return 'error: '.substr(trim((string) preg_replace('/\s+/', ' ', $json)), 0, 100);
    }
    $results = is_array($j['validation_results'] ?? null) ? $j['validation_results'] : [];
    $active = is_array($results['activeManifest'] ?? null) ? $results['activeManifest'] : [];
    $codes = [];
    foreach (is_array($active['failure'] ?? null) ? $active['failure'] : [] as $st) {
        $code = is_array($st) && is_string($st['code'] ?? null) ? $st['code'] : '?';
        $why = is_array($st) && is_string($st['explanation'] ?? null) ? ' ('.substr($st['explanation'], 0, 90).')' : '';
        $codes[] = $code.$why;
    }

    return $j['validation_state'].' '.implode('; ', array_unique($codes));
};
$judges = [];
foreach ($tools as $tool) {
    $judges[trim(mdRun(mdSh($tool, '--version')))] = [$tool];
}
$judges['this verifier'] = [PHP_BINARY, $root.'/bin/c2pa-verify'];
$fixtures = realpath($out);
$oracles = $fixtures !== false && dirname($fixtures) === realpath($root.'/tests/Fixtures') ? $root.'/tests/Fixtures/c2patool/'.basename($fixtures) : null;
if ($oracles !== null && ! is_dir($oracles) && ! mkdir($oracles, 0755, true)) {
    throw new RuntimeException("cannot create {$oracles}");
}
foreach (array_keys($probes) as $probe) {
    echo "\n{$probe}\n";
    foreach ($judges as $name => $judge) {
        foreach (['settings' => ['--settings', "{$out}/{$probe}.settings.json"], 'none' => []] as $mode => $extra) {
            $json = (string) shell_exec(mdSh(...$judge, ...["{$out}/{$probe}.png", ...$extra]).' 2>&1');
            printf("  %-22s %-9s %s\n", $name, $mode, $summary($json));
            if ($oracles !== null && str_starts_with($name, 'c2patool ')) {
                file_put_contents(sprintf('%s/%s--%s%s.json', $oracles, $probe, substr($name, 9), $mode === 'none' ? '--no-settings' : ''), $json);
            }
        }
    }
}
