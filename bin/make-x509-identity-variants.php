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
 *
 * Usage: php bin/make-x509-identity-variants.php <scratch-dir> <c2patool-0.29.1>
 * The keys live in a scratch directory for the run and are deleted before it ends. Tooling, not the verification
 * path.
 *
 * Writes:
 *   tests/Fixtures/x509/<file>, x509-c2pa-root.pem, x509-cawg-root.pem, x509-none.settings.json (the C2PA root as a
 *   manifest anchor) and x509-cawg.settings.json (the same, and a "cawg" entry with the CAWG root)
 *   tests/Fixtures/c2patool/x509/<file>--<settings>--0.29.1.json
 */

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

/** A key (P-256 or Ed25519) and its certificate, self-signed or issued by $issuer; the key also as PKCS#8. */
function xiCert(string $keys, string $name, string $cn, string $section, ?string $issuer, string $serial, string $curve = 'p256'): void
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
        xiRun(xiSh('openssl', 'x509', '-req', '-in', "{$keys}/{$name}.csr", '-CA', "{$keys}/{$issuer}.pem", '-CAkey', "{$keys}/{$issuer}.key", '-set_serial', '0x'.$serial, '-days', '3650', '-extfile', "{$keys}/ext.cnf", '-extensions', $section, '-out', "{$keys}/{$name}.pem"));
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
    ."[actor]\nbasicConstraints=critical,CA:FALSE\nkeyUsage=critical,digitalSignature\nextendedKeyUsage=1.3.6.1.5.5.7.3.36\nsubjectKeyIdentifier=hash\nauthorityKeyIdentifier=keyid\n");
xiCert($keys, 'c2pa-root', 'Throw-away Root (x509 identity, C2PA)', 'root', null, '0E');
xiCert($keys, 'c2pa-int', 'Throw-away Intermediate (x509 identity, C2PA)', 'ca', 'c2pa-root', '1E');
xiCert($keys, 'signer', 'Signer (x509 identity)', 'leaf', 'c2pa-int', '2E');
xiCert($keys, 'cawg-root', 'Throw-away Root (x509 identity, CAWG)', 'root', null, '0F');
xiCert($keys, 'cawg-int', 'Throw-away Intermediate (x509 identity, CAWG)', 'ca', 'cawg-root', '1F');
xiCert($keys, 'actor-p256', 'Named Actor (x509 identity, P-256)', 'actor', 'cawg-int', '2F');
xiCert($keys, 'actor-ed25519', 'Named Actor (x509 identity, Ed25519)', 'actor', 'cawg-int', '3F', 'ed25519');
$c2paRoot = xiRead("{$keys}/c2pa-root.pem");
$cawgRoot = xiRead("{$keys}/cawg-root.pem");
file_put_contents("{$dir}/x509-c2pa-root.pem", $c2paRoot);
file_put_contents("{$dir}/x509-cawg-root.pem", $cawgRoot);

// ---- the files ----
$files = [
    'x509-es256.png' => ['fixture-unsigned.png', 'actor-p256', 'es256'],
    'x509-es256.jpg' => ['fixture-unsigned.jpg', 'actor-p256', 'es256'],
    'x509-ed25519.png' => ['fixture-unsigned.png', 'actor-ed25519', 'ed25519'],
];
foreach ($files as $name => [$source, $actor, $alg]) {
    xiSign($keys, $tool, "{$root}/tests/Fixtures/{$source}", "{$dir}/{$name}", $actor, $alg);
}

// ---- the settings ----
$none = ['verify' => ['verify_trust' => true], 'trust' => ['trust_anchors' => $c2paRoot, 'trust_config' => xiRead($root.'/tests/Fixtures/trust/store.cfg')]];
$cawg = $none;
$cawg['trust']['anchors'] = [['trust_kind' => 'cawg', 'trust_anchors' => $cawgRoot]];
foreach (['x509-none' => $none, 'x509-cawg' => $cawg] as $name => $settings) {
    file_put_contents("{$dir}/{$name}.settings.json", json_encode($settings, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
}

// ---- the oracle ----
foreach (array_keys($files) as $name) {
    foreach (['x509-none', 'x509-cawg'] as $settings) {
        $lines = [];
        exec(xiSh($tool, "{$dir}/{$name}", '--settings', "{$dir}/{$settings}.settings.json").' 2>&1', $lines);
        file_put_contents("{$oracles}/{$name}--{$settings}--0.29.1.json", implode("\n", $lines)."\n");
        $json = json_decode(implode("\n", $lines), true);
        printf("  %-18s %-10s %s\n", $name, $settings, is_array($json) && is_string($json['validation_state'] ?? null) ? $json['validation_state'] : 'error: '.substr(implode(' ', $lines), 0, 90));
    }
}
