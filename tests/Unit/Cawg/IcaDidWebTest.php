<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cawg\CawgException;
use Provemark\C2paVerifier\Cawg\DidWebDocument;
use Provemark\C2paVerifier\Cawg\IcaCredentialCheck;
use Provemark\C2paVerifier\Cbor\CborBytes;
use Provemark\C2paVerifier\Cbor\CborTag;
use Provemark\C2paVerifier\Report\ValidationStatus;

/*
 * SPEC-095 AC9 and amendment 7 (step 630): the key of a did:web issuer, read from a DID document the caller gives
 * (CAWG 1.4 §8.1.4.3, §8.1.5.2.3, §8.1.5.2.4; DID Core §5.3.2). Keys are made here at run time and thrown away.
 */

const SPEC095_WEB_DID = 'did:web:example.org';
const SPEC095_WEB_URL = 'self#jumbf=/c2pa/urn:c2pa:step-630/c2pa.assertions/cawg.identity';
const SPEC095_WEB_AT = 1_766_145_600;   // 2025-12-19T12:00:00Z
const SPEC095_WEB_HASH = 'a hash of thirty-two bytes, here.';

function spec095WebB64u(string $bytes): string
{
    return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
}

/** @return array{0: array<string, string>, 1: non-empty-string} an Ed25519 public JWK and its secret key, made now */
function spec095WebEd25519(): array
{
    $pair = sodium_crypto_sign_keypair();

    return [['kty' => 'OKP', 'crv' => 'Ed25519', 'x' => spec095WebB64u(sodium_crypto_sign_publickey($pair))], sodium_crypto_sign_secretkey($pair)];
}

/** @return array<string, string> a P-256 public JWK, its private key thrown away */
function spec095WebP256(): array
{
    $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
    assert($key !== false);
    $details = openssl_pkey_get_details($key);
    assert(is_array($details) && is_array($details['ec']) && is_string($details['ec']['x']) && is_string($details['ec']['y']));

    return ['kty' => 'EC', 'crv' => 'P-256', 'x' => spec095WebB64u(str_pad($details['ec']['x'], 32, "\0", STR_PAD_LEFT)), 'y' => spec095WebB64u(str_pad($details['ec']['y'], 32, "\0", STR_PAD_LEFT))];
}

/**
 * A DID document for SPEC095_WEB_DID with one JsonWebKey2020 method `#key-1`, referenced from assertionMethod.
 * $method changes that method and $top the document; a null removes the member.
 *
 * @param  array<string, mixed>  $jwk
 * @param  array<string, mixed>  $method
 * @param  array<string, mixed>  $top
 * @return array<string, mixed>
 */
function spec095WebDocument(array $jwk, array $method = [], array $top = []): array
{
    $first = array_filter([...['id' => SPEC095_WEB_DID.'#key-1', 'type' => 'JsonWebKey2020', 'controller' => SPEC095_WEB_DID, 'publicKeyJwk' => $jwk], ...$method], static fn (mixed $v): bool => $v !== null);

    return array_filter([...[
        '@context' => ['https://www.w3.org/ns/did/v1', 'https://w3id.org/security/suites/jws-2020/v1'],
        'id' => SPEC095_WEB_DID,
        'verificationMethod' => [$first],
        'assertionMethod' => ['#key-1'],
    ], ...$top], static fn (mixed $v): bool => $v !== null);
}

/**
 * An embedded verification method of SPEC095_WEB_DID.
 *
 * @param  array<string, mixed>  $jwk
 * @return array<string, mixed>
 */
function spec095WebMethod(string $fragment, array $jwk, string $type = 'JsonWebKey2020'): array
{
    return ['id' => SPEC095_WEB_DID.$fragment, 'type' => $type, 'controller' => SPEC095_WEB_DID, 'publicKeyJwk' => $jwk];
}

/** @param  array<string, mixed>  $document */
function spec095WebJson(array $document): string
{
    return (string) json_encode($document, JSON_UNESCAPED_SLASHES);
}

/** A small CBOR encoder for the test's own COSE_Sign1. */
function spec095WebCbor(mixed $value): string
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
        $value instanceof CborTag => $head(6, $value->number).spec095WebCbor($value->value),
        is_array($value) && array_is_list($value) && $value !== [] => $head(4, count($value)).implode('', array_map(spec095WebCbor(...), $value)),
        is_array($value) => $head(5, count($value)).implode('', array_map(static fn (int|string $k, mixed $v): string => spec095WebCbor($k).spec095WebCbor($v), array_keys($value), $value)),
        default => throw new RuntimeException('cannot encode '.get_debug_type($value)),
    };
}

/** An ICA credential of SPEC095_WEB_DID, signed with Ed25519 by $secret (protected alg $alg, -8 by default). */
function spec095WebCose(string $secret, int $alg = -8): string
{
    assert($secret !== '');
    $credential = [
        '@context' => ['https://www.w3.org/ns/credentials/v2', 'https://cawg.io/identity/1.1/ica/context/'],
        'type' => ['VerifiableCredential', 'IdentityClaimsAggregationCredential'],
        'issuer' => SPEC095_WEB_DID,
        'validFrom' => '2025-01-01T00:00:00Z',
        'credentialSubject' => [
            'verifiedIdentities' => [['type' => 'cawg.web_site', 'uri' => 'https://example.org', 'verifiedAt' => '2024-12-01T10:00:00Z', 'provider' => ['name' => 'Example']]],
            'c2paAsset' => [
                'referenced_assertions' => [['url' => 'self#jumbf=c2pa.assertions/c2pa.hash.data', 'hash' => base64_encode(SPEC095_WEB_HASH)]],
                'sig_type' => 'cawg.identity_claims_aggregation',
            ],
        ],
    ];
    $protected = spec095WebCbor([1 => $alg, 3 => 'application/vc']);
    $payload = (string) json_encode($credential, JSON_UNESCAPED_SLASHES);
    $signature = sodium_crypto_sign_detached(spec095WebCbor(['Signature1', new CborBytes($protected), new CborBytes(''), new CborBytes($payload)]), $secret);

    return spec095WebCbor(new CborTag(18, [new CborBytes($protected), [], new CborBytes($payload), new CborBytes($signature)]));
}

/**
 * The check's codes for $cose with $documents given and SPEC095_WEB_DID trusted.
 *
 * @param  array<string, string>  $documents
 * @return list<ValidationStatus>
 */
function spec095WebStatuses(string $cose, array $documents): array
{
    $payload = [
        'referenced_assertions' => [['url' => 'self#jumbf=c2pa.assertions/c2pa.hash.data', 'hash' => new CborBytes(SPEC095_WEB_HASH)]],
        'sig_type' => 'cawg.identity_claims_aggregation',
    ];

    return (new IcaCredentialCheck)->check(SPEC095_WEB_URL, 'cawg.identity', $payload, $cose, SPEC095_WEB_AT, null, [SPEC095_WEB_DID], false, false, $documents);
}

/**
 * @param  array<string, string>  $documents
 * @return list<string>
 */
function spec095WebCodes(string $cose, array $documents): array
{
    return array_map(static fn (ValidationStatus $s): string => $s->code->value, spec095WebStatuses($cose, $documents));
}

function spec095WebFault(string $document): string
{
    try {
        DidWebDocument::assertionKeys(SPEC095_WEB_DID, $document);
    } catch (CawgException $e) {
        return $e->getMessage();
    }

    return 'accepted';
}

// ---------------------------------------------------------------------------
// The document, read

it('amendment 7: a document gives the key of each assertion method, referenced or embedded, either type', function (): void {
    [$ed] = spec095WebEd25519();
    $document = spec095WebDocument($ed, [], [
        'verificationMethod' => [spec095WebMethod('#key-1', $ed), ['id' => '#key-3', 'type' => 'JsonWebKey2020', 'publicKeyJwk' => spec095WebP256()]],
        'assertionMethod' => ['#key-1', spec095WebMethod('#key-2', spec095WebP256(), 'JsonWebKey'), SPEC095_WEB_DID.'#key-3'],
    ]);

    expect(DidWebDocument::assertionKeys(SPEC095_WEB_DID, spec095WebJson($document)))->toHaveCount(3);
})->group('SPEC-095');

it('amendment 7: a document that does not do is refused, with its reason', function (Closure $document, string $reason): void {
    $json = $document();
    assert(is_string($json));

    expect(spec095WebFault($json))->toContain($reason);
})->with([
    'not JSON' => [static fn (): string => '{"id": "did:web:example.org",', 'not a JSON object'],
    'a JSON list' => [static fn (): string => '[]', 'not a JSON object'],
    'over the bound' => [static fn (): string => spec095WebJson(spec095WebDocument(spec095WebEd25519()[0], [], ['padding' => str_repeat('x', DidWebDocument::MAX_DOCUMENT_BYTES)])), 'bytes'],
    'another DID' => [static fn (): string => spec095WebJson(spec095WebDocument(spec095WebEd25519()[0], [], ['id' => 'did:web:example.com'])), 'is not the issuer'],
    'no id' => [static fn (): string => spec095WebJson(spec095WebDocument(spec095WebEd25519()[0], [], ['id' => null])), 'is not the issuer'],
    'no assertionMethod' => [static fn (): string => spec095WebJson(spec095WebDocument(spec095WebEd25519()[0], [], ['assertionMethod' => null])), 'assertionMethod'],
    'an empty assertionMethod' => [static fn (): string => spec095WebJson(spec095WebDocument(spec095WebEd25519()[0], [], ['assertionMethod' => []])), 'assertionMethod'],
    'too many assertion methods' => [static fn (): string => spec095WebJson(spec095WebDocument(spec095WebEd25519()[0], [], ['assertionMethod' => array_fill(0, DidWebDocument::MAX_METHODS + 1, '#key-1')])), 'assertionMethod'],
    'a method of another DID' => [static fn (): string => spec095WebJson(spec095WebDocument(spec095WebEd25519()[0], [], ['assertionMethod' => ['did:web:example.com#key-1']])), 'outside this document'],
    'an embedded method of another DID' => [static fn (): string => spec095WebJson(spec095WebDocument(spec095WebEd25519()[0], [], ['assertionMethod' => [['id' => 'did:web:example.com#key-1', 'type' => 'JsonWebKey2020', 'publicKeyJwk' => spec095WebEd25519()[0]]]])), 'not in this document'],
    'a reference to nothing' => [static fn (): string => spec095WebJson(spec095WebDocument(spec095WebEd25519()[0], [], ['assertionMethod' => ['#key-9']])), 'does not hold'],
    'an entry that is a number' => [static fn (): string => spec095WebJson(spec095WebDocument(spec095WebEd25519()[0], [], ['assertionMethod' => [1]])), 'neither'],
    'another type' => [static fn (): string => spec095WebJson(spec095WebDocument(spec095WebEd25519()[0], ['type' => 'Ed25519VerificationKey2020'])), 'JsonWebKey2020'],
    'no publicKeyJwk' => [static fn (): string => spec095WebJson(spec095WebDocument(spec095WebEd25519()[0], ['publicKeyJwk' => null])), 'publicKeyJwk'],
    'a private member' => [static fn (): string => spec095WebJson(spec095WebDocument([...spec095WebEd25519()[0], 'd' => 'AAAA'])), 'private member'],
    'use enc' => [static fn (): string => spec095WebJson(spec095WebDocument([...spec095WebEd25519()[0], 'use' => 'enc'])), '"sig"'],
    'an Ed25519 x of 31 bytes' => [static fn (): string => spec095WebJson(spec095WebDocument([...spec095WebEd25519()[0], 'x' => spec095WebB64u(str_repeat("\1", 31))])), 'not 32'],
    'one sound, one broken' => [static fn (): string => spec095WebJson(spec095WebDocument(spec095WebEd25519()[0], [], ['assertionMethod' => ['#key-1', spec095WebMethod('#key-2', ['kty' => 'OKP', 'crv' => 'X25519', 'x' => 'AAAA'])]])), 'Ed25519'],
])->group('SPEC-095');

// ---------------------------------------------------------------------------
// The document, in the check

it('amendment 7: a did:web whose given document holds the signing key is credential_valid', function (): void {
    [$jwk, $secret] = spec095WebEd25519();

    expect(spec095WebCodes(spec095WebCose($secret), [SPEC095_WEB_DID => spec095WebJson(spec095WebDocument($jwk))]))->toBe(['cawg.ica.credential_valid', 'cawg.identity.trusted']);
})->group('SPEC-095');

it('AC5: a did:web without its document stays did_unavailable, a document of another DID does not stand in', function (): void {
    [$jwk, $secret] = spec095WebEd25519();
    $cose = spec095WebCose($secret);

    expect(spec095WebCodes($cose, []))->toBe(['cawg.ica.did_unavailable', 'cawg.identity.network_traffic_blocked', 'cawg.ica.untrusted_issuer'])   // amendments 27 and 43
        ->and(spec095WebCodes($cose, ['did:web:example.com' => spec095WebJson(spec095WebDocument($jwk))]))->toBe(['cawg.ica.did_unavailable', 'cawg.identity.network_traffic_blocked', 'cawg.ica.untrusted_issuer']);
})->group('SPEC-095');

it('amendment 7: a broken document is invalid_did_document, with no signature code; and untrusted_issuer, as it cannot be verified (amendment 43)', function (): void {
    [$jwk, $secret] = spec095WebEd25519();
    $document = spec095WebDocument($jwk, ['type' => 'Multikey']);
    $statuses = spec095WebStatuses(spec095WebCose($secret), [SPEC095_WEB_DID => spec095WebJson($document)]);

    expect(array_map(static fn (ValidationStatus $s): string => $s->code->value, $statuses))->toBe(['cawg.ica.invalid_did_document', 'cawg.ica.untrusted_issuer'])
        ->and($statuses[0]->explanation)->toContain('did:web');
})->group('SPEC-095');

it('amendment 7: another key in the document is signature_mismatch', function (): void {
    [$other] = spec095WebEd25519();
    [, $secret] = spec095WebEd25519();

    expect(spec095WebCodes(spec095WebCose($secret), [SPEC095_WEB_DID => spec095WebJson(spec095WebDocument($other))]))->toBe(['cawg.ica.signature_mismatch']);
})->group('SPEC-095');

it('amendment 7: any assertion method whose key fits the alg may have signed; the first need not', function (): void {
    [$other] = spec095WebEd25519();
    [$jwk, $secret] = spec095WebEd25519();
    // the first: P-256, which does not fit EdDSA; the second: another Ed25519 key; the third signed
    $document = spec095WebDocument(spec095WebP256(), [], ['assertionMethod' => ['#key-1', spec095WebMethod('#key-2', $other), spec095WebMethod('#key-3', $jwk)]]);

    expect(spec095WebCodes(spec095WebCose($secret), [SPEC095_WEB_DID => spec095WebJson($document)]))->toBe(['cawg.ica.credential_valid', 'cawg.identity.trusted']);
})->group('SPEC-095');

it('amendment 7: no key that fits the alg is invalid_did_document', function (): void {
    [, $secret] = spec095WebEd25519();

    expect(spec095WebCodes(spec095WebCose($secret), [SPEC095_WEB_DID => spec095WebJson(spec095WebDocument(spec095WebP256()))]))->toBe(['cawg.ica.invalid_did_document']);
})->group('SPEC-095');
