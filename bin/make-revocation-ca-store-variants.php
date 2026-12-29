<?php

declare(strict_types=1);

/*
 * SPEC-066 amendment 5 (step 705): probes for a CA of the claim signer's path named in a certificate-status
 * assertion (C2PA 2.4 §15.9: "the validator shall use those OCSP response(s)"). A throw-away hierarchy root ←
 * intermediate ← signers P and U (P-256), and OCSP responses from `openssl ocsp`, each signed by the issuer of the
 * certificate it is about, without certificates (`-resp_no_certs`), built as bin/make-revocation-variants.php builds
 * its cs-* probes: the assertion is written by c2patool with placeholders, which are then made byte strings with
 * the responses, the claim re-hashed and signed again.
 *
 *   ca-store-parent.png   fixture-unsigned.png signed by P
 *   ca-store-revoked.png  signed by U, ca-store-parent.png its parent, the intermediate revoked (from the root)
 *   ca-store-good.png     the same, the intermediate good (the control)
 *   ca-store-own.png      signed by U without a parent, its own assertion: the intermediate revoked
 *
 * c2patool 0.29.1 judges each file under throw-away-root.settings.json.
 *
 * Usage: php bin/make-revocation-ca-store-variants.php <scratch-dir> <c2patool-0.29.1>
 * Keys live in a scratch directory for the run and are deleted before it ends. Tooling, not the
 * verification path.
 */

require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/variant-helpers.php';

use Provemark\C2paVerifier\Container\PngManifestStoreExtractor;

/** @var list<string> $argv */
$argv = $_SERVER['argv'];
[$scratch, $tool] = [$argv[1] ?? null, $argv[2] ?? ''];
exec(escapeshellarg($tool).' --version 2>&1', $versionLines);
if (! is_string($scratch) || ! is_dir($scratch) || ($versionLines[0] ?? '') !== 'c2patool 0.29.1') {
    fwrite(STDERR, "usage: php bin/make-revocation-ca-store-variants.php <scratch-dir outside the repository> <c2patool-0.29.1>\n");
    exit(1);
}
$keys = rtrim($scratch, '/').'/revocation-ca-store-keys-'.bin2hex(random_bytes(4));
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

function rcaRun(string $command): void
{
    $lines = [];
    $code = 0;
    exec($command.' 2>&1', $lines, $code);
    if ($code !== 0) {
        throw new RuntimeException("command failed ({$code}): {$command}\n".implode("\n", $lines));
    }
}

function rcaSh(string ...$parts): string
{
    return implode(' ', array_map('escapeshellarg', $parts));
}

/** A CBOR head of major type $major for the length $n. */
function rcaHead(int $major, int $n): string
{
    return match (true) {
        $n < 24 => pack('C', ($major << 5) | $n),
        $n < 256 => pack('CC', ($major << 5) | 24, $n),
        default => pack('Cn', ($major << 5) | 25, $n),
    };
}

/** @return array{0: string, 1: int} the caBX store and the chunk's offset */
function rcaStore(string $png): array
{
    $stream = fopen('php://memory', 'w+b');
    if ($stream === false) {
        throw new RuntimeException('no memory stream');
    }
    fwrite($stream, $png);
    rewind($stream);
    $store = (new PngManifestStoreExtractor)->extract($stream);
    if ($store === null) {
        throw new RuntimeException('no store');
    }

    return [$store->bytes, $store->ranges[0]['start']];
}

/** The caBX chunk at $chunk replaced by one holding $s, its length and CRC set. */
function rcaChunk(string $png, int $chunk, string $s): string
{
    return substr($png, 0, $chunk).pack('N', strlen($s)).'caBX'.$s.pack('N', crc32('caBX'.$s)).substr($png, $chunk + 12 + bU32($png, $chunk));
}

/** The content of the cbor box of the last superbox labelled $label: the active manifest's. */
function rcaCbor(string $s, string $label): string
{
    $at = strrpos($s, $label."\0");
    $cbor = $at === false ? false : strpos($s, 'cbor', $at);
    if ($cbor === false) {
        throw new RuntimeException("no cbor box after {$label}");
    }

    return substr($s, $cbor + 4, bU32($s, $cbor - 4) - 8);
}

/**
 * $from replaced by $to (the same length) inside the last assertion box labelled $label, the claim's hashed URI
 * for it re-hashed (SHA-256), and the claim signed again (ES256) with $key; the Sig_structure built here.
 */
function rcaEdit(string $s, string $label, string $from, string $to, string $key): string
{
    if (strlen($from) !== strlen($to)) {
        throw new RuntimeException('an edit keeps its length');
    }
    $at = strrpos($s, $label."\0");
    $box = $at === false ? -1 : (int) strrpos(substr($s, 0, $at), 'jumb') - 4;
    if ($box < 0) {
        throw new RuntimeException("no {$label} box");
    }
    $length = bU32($s, $box);
    $p = strpos($s, $from, $at);
    if ($p === false || $p >= $box + $length) {
        throw new RuntimeException("the bytes to change are not in {$label}");
    }
    $claim = rcaCbor($s, 'c2pa.claim.v2');
    $q = strpos($claim, hash('sha256', substr($s, $box + 8, $length - 8), true));
    if ($q === false) {
        throw new RuntimeException("the claim holds no hash of {$label}");
    }
    $signature = rcaCbor($s, 'c2pa.signature');
    $claimAt = (int) strrpos($s, $claim);
    $s = substr_replace($s, $to, $p, strlen($to));
    $newClaim = substr_replace($claim, hash('sha256', substr($s, $box + 8, $length - 8), true), $q, 32);
    $s = substr_replace($s, $newClaim, $claimAt, strlen($newClaim));
    $head = ord($signature[2]);
    [$plen, $pat] = $head === 0x58 ? [ord($signature[3]), 4] : ($head === 0x59 ? [bU32("\0\0".substr($signature, 3, 2), 0), 5] : [$head - 0x40, 3]);
    file_put_contents(dirname($key).'/tbs', "\x84\x6aSignature1".rcaHead(2, $plen).substr($signature, $pat, $plen)."\x40".rcaHead(2, strlen($newClaim)).$newClaim);
    rcaRun(rcaSh('openssl', 'dgst', '-sha256', '-sign', $key, '-out', dirname($key).'/sig', dirname($key).'/tbs'));
    $der = (string) file_get_contents(dirname($key).'/sig');
    $rs = '';
    for ($i = 0, $o = 2; $i < 2; $i++) {
        $l = ord($der[$o + 1]);
        $rs .= str_pad(ltrim(substr($der, $o + 2, $l), "\0"), 32, "\0", STR_PAD_LEFT);
        $o += 2 + $l;
    }
    $coseAt = (int) strrpos($s, $signature);
    if (substr($signature, -66, 2) !== "\x58\x40") {
        throw new RuntimeException('the COSE_Sign1 does not end in a 64-byte signature');
    }

    return substr_replace($s, $rs, $coseAt + strlen($signature) - 64, 64);
}

/**
 * A throw-away P-256 certificate: self-signed when $issuer is null.
 */
function rcaCert(string $keys, string $name, string $cn, string $section, ?string $issuer, string $serial): void
{
    rcaRun(rcaSh('openssl', 'ecparam', '-genkey', '-name', 'prime256v1', '-noout', '-out', "{$keys}/{$name}.key"));
    $subject = "/O=C2PA Verifier throw-away hierarchy/OU=FOR TESTING ONLY/CN={$cn}";
    if ($issuer === null) {
        rcaRun(rcaSh('openssl', 'req', '-x509', '-new', '-key', "{$keys}/{$name}.key", '-subj', $subject, '-days', '3650', '-set_serial', '0x'.$serial, '-config', "{$keys}/ext.cnf", '-extensions', $section, '-out', "{$keys}/{$name}.pem"));

        return;
    }
    rcaRun(rcaSh('openssl', 'req', '-new', '-key', "{$keys}/{$name}.key", '-subj', $subject, '-config', "{$keys}/ext.cnf", '-out', "{$keys}/{$name}.csr"));
    rcaRun(rcaSh('openssl', 'x509', '-req', '-in', "{$keys}/{$name}.csr", '-CA', "{$keys}/{$issuer}.pem", '-CAkey', "{$keys}/{$issuer}.key", '-set_serial', '0x'.$serial, '-days', '3650', '-extfile', "{$keys}/ext.cnf", '-extensions', $section, '-out', "{$keys}/{$name}.pem"));
}

/** An OCSP response about $cert, signed by $issuer itself, the certificate's status given by $status. */
function rcaResponse(string $keys, string $cert, string $issuer, string $serial, string $status): string
{
    $expires = gmdate('ymdHis\Z', time() + 3650 * 86400);
    $revokedAt = gmdate('ymdHis\Z', time() - 30 * 86400);
    $subject = '/O=C2PA Verifier throw-away hierarchy';
    file_put_contents("{$keys}/index.txt", match ($status) {
        'good' => "V\t{$expires}\t\t{$serial}\tunknown\t{$subject}\n",
        'revoked' => "R\t{$expires}\t{$revokedAt},keyCompromise\t{$serial}\tunknown\t{$subject}\n",
        'removed' => "R\t{$expires}\t{$revokedAt},removeFromCRL\t{$serial}\tunknown\t{$subject}\n",
        default => throw new RuntimeException("unknown status {$status}"),
    });
    rcaRun(rcaSh('openssl', 'ocsp', '-issuer', "{$keys}/{$issuer}.pem", '-cert', "{$keys}/{$cert}.pem", '-reqout', "{$keys}/req.der", '-no_nonce'));
    rcaRun(rcaSh('openssl', 'ocsp', '-index', "{$keys}/index.txt", '-CA', "{$keys}/{$issuer}.pem", '-rsigner', "{$keys}/{$issuer}.pem", '-rkey', "{$keys}/{$issuer}.key", '-reqin', "{$keys}/req.der", '-respout', "{$keys}/resp.der", '-ndays', '3650', '-resp_no_certs'));

    return (string) file_get_contents("{$keys}/resp.der");
}

/**
 * fixture-unsigned.png signed by $leaf (its chain with the intermediate), with $extra assertions and $parent.
 *
 * @param  list<array<string, mixed>>  $extra
 */
function rcaSign(string $keys, string $tool, string $root, string $leaf, array $extra, ?string $parent, string $out): string
{
    file_put_contents("{$keys}/m.json", (string) json_encode([
        'alg' => 'es256', 'private_key' => "{$keys}/{$leaf}.pk8", 'sign_cert' => "{$keys}/{$leaf}-chain.pem",
        'claim_generator_info' => [['name' => 'c2pa-verifier revocation probes', 'version' => '1']],
        'assertions' => [
            ['label' => 'c2pa.actions.v2', 'data' => ['actions' => [['action' => 'c2pa.created', 'digitalSourceType' => 'http://cv.iptc.org/newscodes/digitalsourcetype/digitalCapture']]]],
            ...$extra,
        ],
    ], JSON_UNESCAPED_SLASHES));
    rcaRun(rcaSh(...array_merge([$tool, $root.'/tests/Fixtures/fixture-unsigned.png', '-m', "{$keys}/m.json"], $parent === null ? [] : ['-p', $parent], ['-o', $out, '-f'])));

    return (string) file_get_contents($out);
}

$root = dirname(__DIR__);
$dir = $root.'/tests/Fixtures/revocation-ca-store';
$oracles = $root.'/tests/Fixtures/c2patool/revocation-ca-store';
foreach ([$dir, $oracles] as $d) {
    if (! is_dir($d) && ! mkdir($d, 0755, true)) {
        throw new RuntimeException("cannot create {$d}");
    }
}

// ---- the hierarchy ----
file_put_contents("{$keys}/ext.cnf", "[req]\ndistinguished_name=dn\n[dn]\n"
    ."[ca]\nbasicConstraints=critical,CA:TRUE\nkeyUsage=critical,keyCertSign,cRLSign\nsubjectKeyIdentifier=hash\nauthorityKeyIdentifier=keyid\n"
    ."[root]\nbasicConstraints=critical,CA:TRUE\nkeyUsage=critical,keyCertSign,cRLSign\nsubjectKeyIdentifier=hash\n"
    ."[leaf]\nbasicConstraints=critical,CA:FALSE\nkeyUsage=critical,digitalSignature\nextendedKeyUsage=emailProtection\nsubjectKeyIdentifier=hash\nauthorityKeyIdentifier=keyid\n");
rcaCert($keys, 'root', 'Throw-away Root (CA in the store)', 'root', null, '0B');
rcaCert($keys, 'int', 'Throw-away Intermediate (CA in the store)', 'ca', 'root', '1B');
rcaCert($keys, 'p', 'Signer P (CA in the store)', 'leaf', 'int', '3A');
rcaCert($keys, 'u', 'Signer U (CA in the store)', 'leaf', 'int', '3B');
foreach (['p', 'u'] as $leaf) {
    rcaRun(rcaSh('openssl', 'pkcs8', '-topk8', '-nocrypt', '-in', "{$keys}/{$leaf}.key", '-out', "{$keys}/{$leaf}.pk8"));
    file_put_contents("{$keys}/{$leaf}-chain.pem", (string) file_get_contents("{$keys}/{$leaf}.pem").(string) file_get_contents("{$keys}/int.pem"));
}
$rootPem = (string) file_get_contents("{$keys}/root.pem");
file_put_contents("{$dir}/throw-away-root.pem", $rootPem);
file_put_contents("{$dir}/throw-away-root.settings.json", json_encode(['verify' => ['verify_trust' => true], 'trust' => ['trust_anchors' => $rootPem, 'trust_config' => (string) file_get_contents($root.'/tests/Fixtures/trust/store.cfg')]], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");

// ---- the probes: a certificate-status assertion about the intermediate ----
rcaSign($keys, $tool, $root, 'p', [], null, "{$dir}/ca-store-parent.png");
foreach ([
    'ca-store-revoked' => ['revoked', "{$dir}/ca-store-parent.png"],
    'ca-store-good' => ['good', "{$dir}/ca-store-parent.png"],
    'ca-store-own' => ['revoked', null],
] as $name => [$status, $parent]) {
    $response = rcaResponse($keys, 'int', 'root', '1B', $status);
    $placeholder = str_repeat('A', strlen($response));
    $png = rcaSign($keys, $tool, $root, 'u', [['label' => 'c2pa.certificate-status', 'data' => ['ocspVals' => [$placeholder]]]], $parent, "{$keys}/child.png");
    [$cs, $chunk] = rcaStore($png);
    $cs = rcaEdit($cs, 'c2pa.certificate-status', rcaHead(3, strlen($response)).$placeholder, rcaHead(2, strlen($response)).$response, "{$keys}/u.key");
    file_put_contents("{$dir}/{$name}.png", rcaChunk($png, $chunk, $cs));
}

// ---- the oracle ----
foreach (['ca-store-parent', 'ca-store-revoked', 'ca-store-good', 'ca-store-own'] as $name) {
    $lines = [];
    exec(rcaSh($tool, "{$dir}/{$name}.png", '--settings', "{$dir}/throw-away-root.settings.json").' 2>&1', $lines);
    file_put_contents("{$oracles}/{$name}--0.29.1.json", implode("\n", $lines)."\n");
    /** @var array{validation_state?: string}|null $json */
    $json = json_decode(implode("\n", $lines), true);
    printf("  %-18s %s\n", $name, $json['validation_state'] ?? 'error: '.substr(implode(' ', $lines), 0, 90));
}
