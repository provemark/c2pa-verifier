<?php

declare(strict_types=1);

/*
 * Writes tests/Fixtures/x509/ca-chain/ (SPEC-096 amendment 18, step 696): the parts of an X.509 identity whose
 * x5chain carries its whole hierarchy (named actor ← intermediate ← root), and OCSP responses from the root about
 * the intermediate, so that a revoked CA can be read without any trust anchor.
 *
 * A throw-away hierarchy is made in a scratch directory, used, and deleted with its keys: no key enters the
 * repository. Only public certificates, the identity's COSE_Sign1 (detached, over the signer_payload of
 * x509/x509-es256.png) and the responses are written:
 *
 *   payload.cbor        the signer_payload the signatures cover
 *   identity-3.cose     x5chain [actor, intermediate, root] in the protected header, nothing unprotected
 *   identity-2.cose     x5chain [actor, intermediate], the root left out
 *   ca-revoked.der      the root's responder: the intermediate revoked (keyCompromise)
 *   ca-good.der         the root's responder: the intermediate good
 *   root.pem            the root, for a test that anchors it
 *
 * The test adds the responses to the unprotected header or hands them over as the store's: that header is not
 * signed, so no key is needed for it.
 *
 * Usage: php bin/make-x509-ca-chain.php <scratch-dir outside the repository>
 * Needs the openssl command (3.x).
 */

require dirname(__DIR__).'/vendor/autoload.php';

use Provemark\C2paVerifier\Cawg\X509IdentityCheck;
use Provemark\C2paVerifier\Container\PngManifestStoreExtractor;
use Provemark\C2paVerifier\Jumbf\JumbfParser;
use Provemark\C2paVerifier\Manifest\ManifestStore;

$scratch = $argv[1] ?? null;
if ($scratch === null || ! is_dir($scratch)) {
    fwrite(STDERR, "usage: php bin/make-x509-ca-chain.php <scratch-dir outside the repository>\n");
    exit(1);
}
$keys = rtrim($scratch, '/').'/x509-ca-chain-'.bin2hex(random_bytes(4));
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

function xcRun(string ...$parts): void
{
    $command = implode(' ', array_map('escapeshellarg', $parts)).' 2>&1';
    exec($command, $output, $code);
    if ($code !== 0) {
        throw new RuntimeException("failed ({$code}): {$command}\n".implode("\n", $output));
    }
}

function xcRead(string $path): string
{
    $bytes = file_get_contents($path);
    if ($bytes === false) {
        throw new RuntimeException("cannot read {$path}");
    }

    return $bytes;
}

function xcDer(string $pemPath): string
{
    if (preg_match('/-----BEGIN CERTIFICATE-----(.*?)-----END CERTIFICATE-----/s', xcRead($pemPath), $m) !== 1) {
        throw new RuntimeException("no certificate in {$pemPath}");
    }

    return (string) base64_decode(preg_replace('/\s+/', '', $m[1]) ?? '', true);
}

/** CBOR heads for the few types written here: text, bytes, lists, maps of small ints, negative ints. */
function xcHead(int $major, int $n): string
{
    return match (true) {
        $n < 24 => pack('C', $major << 5 | $n),
        $n < 0x100 => pack('CC', $major << 5 | 24, $n),
        $n < 0x10000 => pack('Cn', $major << 5 | 25, $n),
        default => pack('CN', $major << 5 | 26, $n),
    };
}

function xcBstr(string $b): string
{
    return xcHead(2, strlen($b)).$b;
}

/** An ECDSA DER signature as R||S, 32 bytes each. */
function xcRs(string $der): string
{
    $at = 2;
    $out = '';
    for ($k = 0; $k < 2; $k++) {
        $len = ord($der[$at + 1]);
        $int = ltrim(substr($der, $at + 2, $len), "\0");
        $out .= str_pad($int, 32, "\0", STR_PAD_LEFT);
        $at += 2 + $len;
    }

    return $out;
}

function xcCert(string $keys, string $name, string $cn, string $section, ?string $issuer, string $serial): void
{
    xcRun('openssl', 'ecparam', '-genkey', '-name', 'prime256v1', '-noout', '-out', "{$keys}/{$name}.key");
    $subject = "/O=C2PA Verifier throw-away hierarchy/OU=FOR TESTING ONLY/CN={$cn}";
    if ($issuer === null) {
        xcRun('openssl', 'req', '-x509', '-new', '-key', "{$keys}/{$name}.key", '-subj', $subject, '-days', '3650', '-set_serial', '0x'.$serial, '-config', "{$keys}/ext.cnf", '-extensions', $section, '-out', "{$keys}/{$name}.pem");

        return;
    }
    xcRun('openssl', 'req', '-new', '-key', "{$keys}/{$name}.key", '-subj', $subject, '-config', "{$keys}/ext.cnf", '-out', "{$keys}/{$name}.csr");
    xcRun('openssl', 'x509', '-req', '-in', "{$keys}/{$name}.csr", '-CA', "{$keys}/{$issuer}.pem", '-CAkey', "{$keys}/{$issuer}.key", '-set_serial', '0x'.$serial, '-days', '3650', '-extfile', "{$keys}/ext.cnf", '-extensions', $section, '-out', "{$keys}/{$name}.pem");
}

function xcOcsp(string $keys, string $cert, string $issuer, string $index): string
{
    file_put_contents("{$keys}/index.txt", $index);
    xcRun('openssl', 'ocsp', '-issuer', "{$keys}/{$issuer}.pem", '-cert', "{$keys}/{$cert}.pem", '-reqout', "{$keys}/req.der", '-no_nonce');
    xcRun('openssl', 'ocsp', '-index', "{$keys}/index.txt", '-CA', "{$keys}/{$issuer}.pem", '-rsigner', "{$keys}/{$issuer}.pem", '-rkey', "{$keys}/{$issuer}.key", '-reqin', "{$keys}/req.der", '-respout', "{$keys}/resp.der", '-ndays', '3650', '-resp_no_certs');

    return xcRead("{$keys}/resp.der");
}

$root = dirname(__DIR__);
$dir = $root.'/tests/Fixtures/x509/ca-chain';
if (! is_dir($dir) && ! mkdir($dir, 0755, true)) {
    throw new RuntimeException("cannot create {$dir}");
}

file_put_contents("{$keys}/ext.cnf", "[req]\ndistinguished_name=dn\n[dn]\n"
    ."[root]\nbasicConstraints=critical,CA:TRUE\nkeyUsage=critical,keyCertSign,cRLSign\nsubjectKeyIdentifier=hash\n"
    ."[ca]\nbasicConstraints=critical,CA:TRUE\nkeyUsage=critical,keyCertSign,cRLSign\nsubjectKeyIdentifier=hash\nauthorityKeyIdentifier=keyid\n"
    ."[actor]\nbasicConstraints=critical,CA:FALSE\nkeyUsage=critical,digitalSignature\nextendedKeyUsage=1.3.6.1.5.5.7.3.36\nsubjectKeyIdentifier=hash\nauthorityKeyIdentifier=keyid\n");
xcCert($keys, 'root', 'Throw-away Root (x509 CA chain)', 'root', null, '0C');
xcCert($keys, 'int', 'Throw-away Intermediate (x509 CA chain)', 'ca', 'root', '1C');
xcCert($keys, 'actor', 'Named Actor (x509 CA chain)', 'actor', 'int', '2C');

// the signer_payload of an honest c2patool identity: what the signatures here cover
$stream = fopen($root.'/tests/Fixtures/x509/x509-es256.png', 'rb');
assert($stream !== false);
$extracted = (new PngManifestStoreExtractor)->extract($stream);
assert($extracted !== null);
$manifest = ManifestStore::fromTree((new JumbfParser)->parse($extracted->bytes))->active;
$payload = X509IdentityCheck::signerPayloadBytes($manifest->assertions['cawg.identity']->box->contentBoxes()[0]->data);
assert(is_string($payload));
file_put_contents("{$dir}/payload.cbor", $payload);

$key = openssl_pkey_get_private(xcRead("{$keys}/actor.key"));
assert($key !== false);
$certs = ['actor' => xcDer("{$keys}/actor.pem"), 'int' => xcDer("{$keys}/int.pem"), 'root' => xcDer("{$keys}/root.pem")];
foreach (['identity-3.cose' => ['actor', 'int', 'root'], 'identity-2.cose' => ['actor', 'int']] as $file => $names) {
    // {1: -7 (ES256), 33: [certificates]}
    $protected = "\xa2\x01\x26\x18\x21".xcHead(4, count($names)).implode('', array_map(static fn (string $n): string => xcBstr($certs[$n]), $names));
    $toBeSigned = "\x84\x6aSignature1".xcBstr($protected)."\x40".xcBstr($payload);
    if (! openssl_sign($toBeSigned, $der, $key, OPENSSL_ALGO_SHA256) || ! is_string($der)) {
        throw new RuntimeException('cannot sign');
    }
    file_put_contents("{$dir}/{$file}", "\xd2\x84".xcBstr($protected)."\xa0\xf6".xcBstr(xcRs($der)));
}

$expiry = gmdate('ymdHis\Z', time() + 3650 * 86400);
$revokedAt = gmdate('ymdHis\Z', time() - 60);
file_put_contents("{$dir}/ca-revoked.der", xcOcsp($keys, 'int', 'root', "R\t{$expiry}\t{$revokedAt},keyCompromise\t1C\tunknown\t/CN=x\n"));
file_put_contents("{$dir}/ca-good.der", xcOcsp($keys, 'int', 'root', "V\t{$expiry}\t\t1C\tunknown\t/CN=x\n"));
file_put_contents("{$dir}/root.pem", xcRead("{$keys}/root.pem"));

foreach (glob("{$dir}/*") ?: [] as $written) {
    printf("%s  %s\n", hash_file('sha256', $written), basename($written));
}
