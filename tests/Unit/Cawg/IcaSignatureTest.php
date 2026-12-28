<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cawg\IcaCredentialCheck;
use Provemark\C2paVerifier\Cbor\CborBytes;
use Provemark\C2paVerifier\Cbor\CborTag;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-095 amendment 3 (step 626): the issuer's key from a did:jwk, and the COSE signature over the credential
 * (CAWG 1.4 §8.1.5.2.3, §8.1.5.2.4). Every key here is made by the test and thrown away; none is stored.
 * The issuer's trust (amendment 4) is left out here and tested in IcaTrustTest.php.
 */

const SPEC095_SIG_LATER = ['cawg.ica.untrusted_issuer', 'cawg.ica.credential_valid', 'cawg.identity.trusted', 'cawg.identity.well-formed'];   // the last two: amendment 28

const SPEC095_SIG_URL = 'self#jumbf=/c2pa/urn:c2pa:step-626/c2pa.assertions/cawg.identity';
const SPEC095_SIG_AT = 1_766_145_600;   // 2025-12-19T12:00:00Z
const SPEC095_SIG_HASH = 'sha256-of-nothing-in-particular-!';

/** A small CBOR encoder for the test's own COSE_Sign1: ints, text, bytes, lists, maps, tags. */
function spec095SigCbor(mixed $value): string
{
    $head = static function (int $major, int $n): string {
        return match (true) {
            $n < 24 => pack('C', $major << 5 | $n),
            $n < 0x100 => pack('CC', $major << 5 | 24, $n),
            $n < 0x10000 => pack('Cn', $major << 5 | 25, $n),
            default => pack('CN', $major << 5 | 26, $n),
        };
    };

    return match (true) {
        is_int($value) => $value >= 0 ? $head(0, $value) : $head(1, -1 - $value),
        is_string($value) => $head(3, strlen($value)).$value,
        $value instanceof CborBytes => $head(2, strlen($value->bytes)).$value->bytes,
        $value instanceof CborTag => $head(6, $value->number).spec095SigCbor($value->value),
        is_array($value) && array_is_list($value) => $head(4, count($value)).implode('', array_map(spec095SigCbor(...), $value)),
        is_array($value) => $head(5, count($value)).implode('', array_map(static fn (int|string $k, mixed $v): string => spec095SigCbor($k).spec095SigCbor($v), array_keys($value), $value)),
        default => throw new RuntimeException('cannot encode '.get_debug_type($value)),
    };
}

function spec095SigB64u(string $bytes): string
{
    return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
}

/**
 * A key made now: [the JWK of its public half, a signer of messages].
 *
 * @return array{0: array<string, string>, 1: Closure(string): string}
 */
function spec095SigKey(string $kind, int $rsaBits = 2048, string $rsaHash = 'sha256'): array
{
    if ($kind === 'Ed25519') {
        $pair = sodium_crypto_sign_keypair();
        $secret = sodium_crypto_sign_secretkey($pair);

        return [['kty' => 'OKP', 'crv' => 'Ed25519', 'x' => spec095SigB64u(sodium_crypto_sign_publickey($pair))], static fn (string $m): string => sodium_crypto_sign_detached($m, $secret)];
    }
    if ($kind === 'RSA') {
        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => $rsaBits]);
        if ($key === false) {
            throw new RuntimeException('no RSA key');
        }
        $details = openssl_pkey_get_details($key);
        if ($details === false) {
            throw new RuntimeException('no RSA details');
        }

        return [
            ['kty' => 'RSA', 'n' => spec095SigB64u(spec095SigDetail($details, 'rsa', 'n')), 'e' => spec095SigB64u(spec095SigDetail($details, 'rsa', 'e'))],
            static fn (string $m): string => spec095SigPss($m, $key, $rsaBits, $rsaHash),
        ];
    }
    [$curve, $size] = ['P-256' => ['prime256v1', 32], 'P-384' => ['secp384r1', 48], 'P-521' => ['secp521r1', 66]][$kind];
    $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => $curve]);
    if ($key === false) {
        throw new RuntimeException('no EC key');
    }
    $details = openssl_pkey_get_details($key);
    if ($details === false) {
        throw new RuntimeException('no EC details');
    }
    $pad = static fn (string $v): string => str_pad($v, $size, "\0", STR_PAD_LEFT);
    $hash = [32 => OPENSSL_ALGO_SHA256, 48 => OPENSSL_ALGO_SHA384, 66 => OPENSSL_ALGO_SHA512][$size];

    return [
        ['kty' => 'EC', 'crv' => $kind, 'x' => spec095SigB64u($pad(spec095SigDetail($details, 'ec', 'x'))), 'y' => spec095SigB64u($pad(spec095SigDetail($details, 'ec', 'y')))],
        static function (string $m) use ($key, $hash, $size): string {
            if (! openssl_sign($m, $der, $key, $hash) || ! is_string($der)) {
                throw new RuntimeException('no ECDSA signature');
            }
            // DER SEQUENCE { INTEGER r, INTEGER s } to r || s (RFC 9053 §2.1)
            $at = ord($der[1]) & 0x80 ? 2 + (ord($der[1]) & 0x7F) : 2;
            $out = '';
            for ($i = 0; $i < 2; $i++) {
                $length = ord($der[$at + 1]);
                $out .= str_pad(ltrim(substr($der, $at + 2, $length), "\0"), $size, "\0", STR_PAD_LEFT);
                $at += 2 + $length;
            }

            return $out;
        },
    ];
}

/** RSASSA-PSS with the hash's own length as salt (RFC 8017 §8.1.1, §9.1.1; RFC 8230 §2), SHA-256 here and below by bits. */
function spec095SigPss(string $message, OpenSSLAsymmetricKey $key, int $bits, string $hash = 'sha256'): string
{
    $hLen = strlen(hash($hash, '', true));
    $emBits = $bits - 1;
    $emLen = intdiv($emBits + 7, 8);
    $salt = random_bytes($hLen);
    $h = hash($hash, str_repeat("\0", 8).hash($hash, $message, true).$salt, true);
    $db = str_repeat("\0", $emLen - 2 * $hLen - 2)."\x01".$salt;
    $mask = '';
    for ($counter = 0; strlen($mask) < $emLen - $hLen - 1; $counter++) {
        $mask .= hash($hash, $h.pack('N', $counter), true);
    }
    $masked = substr($db ^ substr($mask, 0, strlen($db)), 0);
    $masked[0] = chr(ord($masked[0]) & (0xFF >> (8 * $emLen - $emBits)));
    if (! openssl_private_encrypt($masked.$h."\xbc", $signature, $key, OPENSSL_NO_PADDING) || ! is_string($signature)) {
        throw new RuntimeException('no RSA signature');
    }

    return $signature;
}

/** @param array<array-key, mixed> $details openssl_pkey_get_details() */
function spec095SigDetail(array $details, string $group, string $field): string
{
    $value = is_array($details[$group] ?? null) ? ($details[$group][$field] ?? null) : null;
    if (! is_string($value)) {
        throw new RuntimeException("no {$group} {$field}");
    }

    return $value;
}

/** The same base64url text with the unused low bits of its last character set: it decodes to the same bytes. */
function spec095SigNonCanonical(string $text): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-_';
    $unused = [2 => 0b1111, 3 => 0b11][strlen($text) % 4] ?? throw new RuntimeException('no unused bits in a text of this length');
    $last = strpos($alphabet, $text[-1]);
    assert($last !== false);

    return substr($text, 0, -1).$alphabet[$last | $unused];
}

/** @param array<string, mixed> $jwk */
function spec095SigDid(array $jwk): string
{
    return 'did:jwk:'.spec095SigB64u((string) json_encode($jwk, JSON_UNESCAPED_SLASHES));
}

/** @return array<string, mixed> */
function spec095SigCredential(string $issuer): array
{
    return [
        '@context' => ['https://www.w3.org/ns/credentials/v2', 'https://cawg.io/identity/1.1/ica/context/'],
        'type' => ['VerifiableCredential', 'IdentityClaimsAggregationCredential'],
        'issuer' => $issuer,
        'validFrom' => '2025-01-01T00:00:00Z',
        'credentialSubject' => [
            'verifiedIdentities' => [[
                'type' => 'cawg.web_site',
                'uri' => 'https://example.org',
                'verifiedAt' => '2024-12-01T10:00:00Z',
                'provider' => ['id' => 'https://example.org', 'name' => 'Example'],
            ]],
            'c2paAsset' => [
                'referenced_assertions' => [['url' => 'self#jumbf=c2pa.assertions/c2pa.hash.data', 'hash' => base64_encode(SPEC095_SIG_HASH)]],
                'sig_type' => 'cawg.identity_claims_aggregation',
                'role' => ['cawg.publisher'],
            ],
        ],
    ];
}

/** @return array<string, mixed> */
function spec095SigPayload(): array
{
    return [
        'referenced_assertions' => [['url' => 'self#jumbf=c2pa.assertions/c2pa.hash.data', 'hash' => new CborBytes(SPEC095_SIG_HASH)]],
        'sig_type' => 'cawg.identity_claims_aggregation',
        'role' => ['cawg.publisher'],
    ];
}

/**
 * The COSE_Sign1 of a credential, signed over its Sig_structure (RFC 9052 §4.4).
 *
 * @param  array<string, mixed>  $credential
 * @param  Closure(string): string  $sign
 * @param  (Closure(string): string)|null  $tamper  changes the signature after signing
 * @param  string|null  $signedPayload  sign over this instead of the credential (the payload changed after signing)
 */
function spec095SigCose(array $credential, int $alg, Closure $sign, ?Closure $tamper = null, ?string $signedPayload = null): string
{
    $protected = spec095SigCbor([1 => $alg, 3 => 'application/vc']);
    $payload = (string) json_encode($credential, JSON_UNESCAPED_SLASHES);
    $structure = spec095SigCbor(['Signature1', new CborBytes($protected), new CborBytes(''), new CborBytes($signedPayload ?? $payload)]);
    $signature = $sign($structure);
    if ($tamper !== null) {
        $signature = $tamper($signature);
    }

    return spec095SigCbor(new CborTag(18, [new CborBytes($protected), [], new CborBytes($payload), new CborBytes($signature)]));
}

/** @return list<string> */
function spec095SigCodes(string $cose): array
{
    return array_values(array_diff(array_map(
        static fn (ValidationStatus $s): string => $s->code->value,
        (new IcaCredentialCheck)->check(SPEC095_SIG_URL, 'cawg.identity', spec095SigPayload(), $cose, SPEC095_SIG_AT),
    ), SPEC095_SIG_LATER));
}

/**
 * The codes for a credential whose issuer is a did:jwk of this JWK, signed by $sign.
 *
 * @param  array<string, mixed>  $jwk
 * @param  Closure(string): string  $sign
 * @return list<string>
 */
function spec095SigCodesFor(array $jwk, int $alg, Closure $sign): array
{
    return spec095SigCodes(spec095SigCose(spec095SigCredential(spec095SigDid($jwk)), $alg, $sign));
}

it('AC3 (amendment 3): a did:jwk key of each kind verifies its own signature, for all seven algorithms', function (): void {
    foreach ([[-8, 'Ed25519'], [-7, 'P-256'], [-35, 'P-384'], [-36, 'P-521'], [-37, 'RSA'], [-38, 'RSA'], [-39, 'RSA']] as [$alg, $kind]) {
        [$jwk, $sign] = spec095SigKey($kind, 2048, [-37 => 'sha256', -38 => 'sha384', -39 => 'sha512'][$alg] ?? 'sha256');
        expect(spec095SigCodesFor($jwk, $alg, $sign))->toBe([], "{$alg} {$kind}");
    }
    // use "sig", a kid and other members the method ignores
    [$jwk, $sign] = spec095SigKey('Ed25519');
    expect(spec095SigCodesFor($jwk + ['use' => 'sig', 'kid' => 'k1', 'alg' => 'EdDSA'], -8, $sign))->toBe([]);
})->group('SPEC-095');

it('AC6 (amendment 3): a signature that does not verify is signature_mismatch (§8.1.5.2.4)', function (): void {
    [$jwk, $sign] = spec095SigKey('Ed25519');
    [, $otherSign] = spec095SigKey('Ed25519');
    [$ecJwk, $ecSign] = spec095SigKey('P-256');
    $credential = spec095SigCredential(spec095SigDid($jwk));
    $flip = static fn (string $s): string => substr_replace($s, chr(ord($s[10]) ^ 1), 10, 1);

    $cases = [
        'one bit of the signature' => spec095SigCose($credential, -8, $sign, $flip),
        'the payload changed after signing' => spec095SigCose($credential, -8, $sign, null, (string) json_encode(spec095SigCredential('did:web:example.org'), JSON_UNESCAPED_SLASHES)),
        'another key signed' => spec095SigCose($credential, -8, $otherSign),
        'empty signature' => spec095SigCose($credential, -8, $sign, static fn (): string => ''),
        'a signature one byte short' => spec095SigCose($credential, -8, $sign, static fn (string $s): string => substr($s, 0, -1)),
        'ECDSA r || s one byte short' => spec095SigCose(spec095SigCredential(spec095SigDid($ecJwk)), -7, $ecSign, static fn (string $s): string => substr($s, 1)),
        'ECDSA as DER, not r || s' => spec095SigCose(spec095SigCredential(spec095SigDid($ecJwk)), -7, static fn (string $m): string => 'x'.$ecSign($m).'y'),
    ];
    foreach ($cases as $name => $cose) {
        expect(spec095SigCodes($cose))->toBe(['cawg.ica.signature_mismatch'], $name);
    }
})->group('SPEC-095');

it('AC9 (amendment 3): a did:jwk that is no usable signing key is invalid_did_document', function (): void {
    [$ed, $edSign] = spec095SigKey('Ed25519');
    [$p256, $p256Sign] = spec095SigKey('P-256');
    [$rsaSmall, $rsaSmallSign] = spec095SigKey('RSA', 1024);
    [$rsa, $rsaSign] = spec095SigKey('RSA');
    $x = spec095SigB64u(str_repeat("\x07", 32));

    $raw = static fn (string $identifier): string => spec095SigCose(spec095SigCredential('did:jwk:'.$identifier), -8, $edSign);
    $cases = [
        'not base64url' => $raw('a.b'),
        'base64url of no JSON' => $raw(spec095SigB64u('{"kty":')),
        'a JSON list' => $raw(spec095SigB64u('["OKP"]')),
        'one character left over' => $raw(spec095SigB64u((string) json_encode($ed)).'A'),
        'over 8,192 bytes' => $raw(spec095SigB64u((string) json_encode($ed + ['pad' => str_repeat('a', 8192)]))),
        'a private member d' => spec095SigCose(spec095SigCredential(spec095SigDid($ed + ['d' => $x])), -8, $edSign),
        'use enc' => spec095SigCose(spec095SigCredential(spec095SigDid($ed + ['use' => 'enc'])), -8, $edSign),
        'use of no meaning' => spec095SigCose(spec095SigCredential(spec095SigDid($ed + ['use' => 'other'])), -8, $edSign),
        'kty oct' => spec095SigCose(spec095SigCredential(spec095SigDid(['kty' => 'oct', 'k' => $x])), -8, $edSign),
        'no kty' => spec095SigCose(spec095SigCredential(spec095SigDid(['crv' => 'Ed25519', 'x' => $ed['x']])), -8, $edSign),
        'OKP X25519' => spec095SigCose(spec095SigCredential(spec095SigDid(['kty' => 'OKP', 'crv' => 'X25519', 'x' => $x])), -8, $edSign),
        'Ed25519 x of 31 bytes' => spec095SigCose(spec095SigCredential(spec095SigDid(['kty' => 'OKP', 'crv' => 'Ed25519', 'x' => spec095SigB64u(str_repeat("\x07", 31))])), -8, $edSign),
        'Ed25519 x a number' => spec095SigCose(spec095SigCredential(spec095SigDid(['kty' => 'OKP', 'crv' => 'Ed25519', 'x' => 7])), -8, $edSign),
        'EC point off the curve' => spec095SigCose(spec095SigCredential(spec095SigDid(['y' => spec095SigB64u(str_repeat("\x01", 32))] + $p256)), -7, $p256Sign),
        'EC x short of the curve' => spec095SigCose(spec095SigCredential(spec095SigDid(['x' => spec095SigB64u(substr((string) base64_decode(strtr($p256['x'], '-_', '+/')), 1))] + $p256)), -7, $p256Sign),
        'EC curve P-256K' => spec095SigCose(spec095SigCredential(spec095SigDid(['crv' => 'secp256k1'] + $p256)), -7, $p256Sign),
        'P-256 key with ES384' => spec095SigCose(spec095SigCredential(spec095SigDid($p256)), -35, $p256Sign),
        'Ed25519 key with ES256' => spec095SigCose(spec095SigCredential(spec095SigDid($ed)), -7, $edSign),
        'P-256 key with EdDSA' => spec095SigCose(spec095SigCredential(spec095SigDid($p256)), -8, $p256Sign),
        'RSA of 1,024 bits' => spec095SigCose(spec095SigCredential(spec095SigDid($rsaSmall)), -37, $rsaSmallSign),
        'RSA e = 1' => spec095SigCose(spec095SigCredential(spec095SigDid(['e' => spec095SigB64u("\x01")] + $rsa)), -37, $rsaSign),
        'RSA e even' => spec095SigCose(spec095SigCredential(spec095SigDid(['e' => spec095SigB64u("\x01\x00\x00")] + $rsa)), -37, $rsaSign),
        'RSA n with a leading zero octet' => spec095SigCose(spec095SigCredential(spec095SigDid(['n' => spec095SigB64u("\0".base64_decode(strtr($rsa['n'], '-_', '+/')))] + $rsa)), -37, $rsaSign),
        'not canonical: the unused bits of the last character set' => $raw(spec095SigNonCanonical(spec095SigB64u((string) json_encode($ed)))),
    ];
    foreach ($cases as $name => $cose) {
        expect(spec095SigCodes($cose))->toBe(['cawg.ica.invalid_did_document'], $name);
    }
    // the length rules speak for themselves, before OpenSSL would refuse the bytes
    $why = static fn (string $cose): string => implode(' ', array_map(static fn (ValidationStatus $s): string => $s->explanation, (new IcaCredentialCheck)->check(SPEC095_SIG_URL, 'cawg.identity', spec095SigPayload(), $cose, SPEC095_SIG_AT)));
    expect($why($cases['Ed25519 x of 31 bytes']))->toContain('not 32')
        ->and($why($cases['EC x short of the curve']))->toContain('full coordinate');

    // padding is no DID at all: '=' is not among DID Core §3.1's method-specific-id characters
    expect(spec095SigCodes($raw(base64_encode((string) json_encode($ed + ['pad' => 'x'])))))->toBe(['cawg.ica.invalid_issuer']);
})->group('SPEC-095');

it('AC5 (amendment 3): a did:web is did_unavailable, its document never fetched', function (): void {
    [, $sign] = spec095SigKey('Ed25519');
    $statuses = (new IcaCredentialCheck)->check(SPEC095_SIG_URL, 'cawg.identity', spec095SigPayload(), spec095SigCose(spec095SigCredential('did:web:example.org'), -8, $sign), SPEC095_SIG_AT);

    expect(array_values(array_diff(array_map(static fn (ValidationStatus $s): string => $s->code->value, $statuses), SPEC095_SIG_LATER)))->toBe(['cawg.ica.did_unavailable', 'cawg.identity.network_traffic_blocked'])   // amendment 27
        ->and($statuses[0]->explanation)->toContain('never fetched');
})->group('SPEC-095');

it('AC6 (amendment 3): with no algorithm or no issuer to verify with, no key or signature code', function (): void {
    [$jwk, $sign] = spec095SigKey('Ed25519');
    $bad = static fn (string $s): string => str_repeat("\0", 64);

    expect(spec095SigCodes(spec095SigCose(spec095SigCredential(spec095SigDid($jwk)), -257, $bad)))->toBe(['cawg.ica.invalid_alg'])
        ->and(spec095SigCodes(spec095SigCose(spec095SigCredential('did:key:z6Mk'), -8, $sign)))->toBe(['cawg.ica.did_unsupported_method'])
        ->and(spec095SigCodes(spec095SigCose(spec095SigCredential('example'), -8, $sign)))->toBe(['cawg.ica.invalid_issuer']);
})->group('SPEC-095');

it('AC6 (amendment 3): the key and signature codes come after the issuer\'s, before the validity range', function (): void {
    [$jwk, $sign] = spec095SigKey('Ed25519');
    $credential = spec095SigCredential(spec095SigDid($jwk));
    unset($credential['validFrom']);

    expect(spec095SigCodes(spec095SigCose($credential, -8, $sign, static fn (string $s): string => strrev($s))))
        ->toBe(['cawg.ica.signature_mismatch', 'cawg.ica.valid_from.missing']);
})->group('SPEC-095');

it('AC6 (amendment 3): the c2pa-rs images, checked with the key in their own did:jwk, against c2patool 0.29.1', function (): void {
    $dir = 'cawg-identity/claim_aggregation/ica_validation/';
    $mine = static function (string $name) use ($dir): array {
        $stream = fopen(Corpus::fixtures().'/'.$dir.$name.'.jpg', 'rb');
        assert($stream !== false);
        $report = (new Verifier)->verify($stream, null, new DateTimeImmutable('2026-12-19T12:00:00Z'));

        return array_values(array_intersect(
            ['cawg.ica.did_unavailable', 'cawg.ica.invalid_did_document', 'cawg.ica.signature_mismatch'],
            array_map(static fn (ValidationStatus $s): string => $s->code->value, $report->result->statuses),
        ));
    };

    // the one image whose signature c2patool refuses is refused here; every other did:jwk image verifies
    expect($mine('signature_mismatch'))->toBe(['cawg.ica.signature_mismatch']);
    foreach (['success', 'valid_from_missing', 'valid_from_in_future', 'valid_until_in_past', 'valid_until_in_future', 'signer_payload_mismatch', 'invalid_content_type', 'missing_content_type', 'invalid_content_type_assigned'] as $name) {
        expect($mine($name))->toBe([], $name);
    }
    // the did:web images: c2patool fetched their documents; here none is given
    foreach (['unresolvable_did', 'did_doc_without_assertion_method'] as $name) {
        expect($mine($name))->toBe(['cawg.ica.did_unavailable'], $name);
    }
})->group('SPEC-095');
