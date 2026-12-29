<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cawg\IcaCredentialCheck;
use Provemark\C2paVerifier\Cbor\CborBytes;
use Provemark\C2paVerifier\Cbor\CborTag;
use Provemark\C2paVerifier\Report\StatusCode;
use Provemark\C2paVerifier\Report\ValidationResult;
use Provemark\C2paVerifier\Report\ValidationState;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustException;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-095 amendment 4 (step 627): the issuer's trust (CAWG 1.4 §8.1.5.1, §8.1.5.2.3), the success code of
 * §8.1.5.5, and what an untrusted issuer means for the state (C2PA 2.5 §13.3). Keys are made by the test with
 * sodium and thrown away.
 */

const SPEC095_TRUST_URL = 'self#jumbf=/c2pa/urn:c2pa:step-627/c2pa.assertions/cawg.identity';
const SPEC095_TRUST_AT = 1_766_145_600;   // 2025-12-19T12:00:00Z
const SPEC095_TRUST_HASH = 'a hash of thirty-two bytes, here.';

/** A small CBOR encoder for the test's own COSE_Sign1. */
function spec095TrustCbor(mixed $value): string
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
        $value instanceof CborTag => $head(6, $value->number).spec095TrustCbor($value->value),
        is_array($value) && array_is_list($value) => $head(4, count($value)).implode('', array_map(spec095TrustCbor(...), $value)),
        is_array($value) => $head(5, count($value)).implode('', array_map(static fn (int|string $k, mixed $v): string => spec095TrustCbor($k).spec095TrustCbor($v), array_keys($value), $value)),
        default => throw new RuntimeException('cannot encode '.get_debug_type($value)),
    };
}

/** @return array{0: string, 1: non-empty-string} an Ed25519 did:jwk and its secret key, made now */
function spec095TrustIssuer(): array
{
    $pair = sodium_crypto_sign_keypair();
    $jwk = (string) json_encode(['kty' => 'OKP', 'crv' => 'Ed25519', 'x' => rtrim(strtr(base64_encode(sodium_crypto_sign_publickey($pair)), '+/', '-_'), '=')]);

    return ['did:jwk:'.rtrim(strtr(base64_encode($jwk), '+/', '-_'), '='), sodium_crypto_sign_secretkey($pair)];
}

/** @return array<string, mixed> */
function spec095TrustCredential(mixed $issuer): array
{
    return [
        '@context' => ['https://www.w3.org/ns/credentials/v2', 'https://cawg.io/identity/1.1/ica/context/'],
        'type' => ['VerifiableCredential', 'IdentityClaimsAggregationCredential'],
        'issuer' => $issuer,
        'validFrom' => '2025-01-01T00:00:00Z',
        'credentialSubject' => [
            'verifiedIdentities' => [['type' => 'cawg.web_site', 'uri' => 'https://example.org', 'verifiedAt' => '2024-12-01T10:00:00Z', 'provider' => ['name' => 'Example']]],
            'c2paAsset' => [
                'referenced_assertions' => [['url' => 'self#jumbf=c2pa.assertions/c2pa.hash.data', 'hash' => base64_encode(SPEC095_TRUST_HASH)]],
                'sig_type' => 'cawg.identity_claims_aggregation',
            ],
        ],
    ];
}

/**
 * @param  array<string, mixed>  $credential
 * @param  non-empty-string  $secret
 * @param  array<int|string, mixed>  $unprotected
 */
function spec095TrustCose(array $credential, string $secret, array $unprotected = [], bool $breakSignature = false): string
{
    $protected = spec095TrustCbor([1 => -8, 3 => 'application/vc']);
    $payload = (string) json_encode($credential, JSON_UNESCAPED_SLASHES);
    $signature = sodium_crypto_sign_detached(spec095TrustCbor(['Signature1', new CborBytes($protected), new CborBytes(''), new CborBytes($payload)]), $secret);
    if ($breakSignature) {
        $signature[0] = chr(ord($signature[0]) ^ 1);
    }

    return spec095TrustCbor(new CborTag(18, [new CborBytes($protected), $unprotected, new CborBytes($payload), new CborBytes($signature)]));
}

/**
 * @param  list<string>  $trusted
 * @return list<ValidationStatus>
 */
function spec095TrustStatuses(string $cose, array $trusted, bool $envelopeFailed = false): array
{
    $payload = [
        'referenced_assertions' => [['url' => 'self#jumbf=c2pa.assertions/c2pa.hash.data', 'hash' => new CborBytes(SPEC095_TRUST_HASH)]],
        'sig_type' => 'cawg.identity_claims_aggregation',
    ];

    return (new IcaCredentialCheck)->check(SPEC095_TRUST_URL, 'cawg.identity', $payload, $cose, SPEC095_TRUST_AT, null, $trusted, $envelopeFailed);
}

/**
 * @param  list<string>  $trusted
 * @return list<string>
 */
function spec095TrustCodes(string $cose, array $trusted, bool $envelopeFailed = false): array
{
    return array_map(static fn (ValidationStatus $s): string => $s->code->value, spec095TrustStatuses($cose, $trusted, $envelopeFailed));
}

it('AC1 (amendment 4): a listed issuer with a sound credential gives credential_valid, a success (§8.1.5.5)', function (): void {
    [$did, $secret] = spec095TrustIssuer();
    $statuses = spec095TrustStatuses(spec095TrustCose(spec095TrustCredential($did), $secret), ['did:web:other.example', $did]);

    expect(array_map(static fn (ValidationStatus $s): string => $s->code->value, $statuses))->toBe(['cawg.ica.credential_valid', 'cawg.identity.trusted'])
        ->and($statuses[0]->code->isSuccess())->toBeTrue()
        ->and($statuses[0]->url)->toBe(SPEC095_TRUST_URL);
    // the issuer as an object with its id counts the same
    expect(spec095TrustCodes(spec095TrustCose(spec095TrustCredential(['id' => $did, 'name' => 'Example']), $secret), [$did]))->toBe(['cawg.ica.credential_valid', 'cawg.identity.trusted']);
})->group('SPEC-095');

it('AC2 (amendment 4): an issuer not listed is untrusted_issuer, a failure, and no credential_valid (§8.1.5.2.3)', function (): void {
    [$did, $secret] = spec095TrustIssuer();
    $cose = spec095TrustCose(spec095TrustCredential($did), $secret);
    $statuses = spec095TrustStatuses($cose, []);

    expect(array_map(static fn (ValidationStatus $s): string => $s->code->value, $statuses))->toBe(['cawg.ica.untrusted_issuer', 'cawg.identity.well-formed'])
        ->and($statuses[0]->code->isFailure())->toBeTrue()
        // the exact string: not another case, not a prefix, not with a fragment
        ->and(spec095TrustCodes($cose, [strtoupper($did)]))->toBe(['cawg.ica.untrusted_issuer', 'cawg.identity.well-formed'])
        ->and(spec095TrustCodes($cose, [substr($did, 0, -1)]))->toBe(['cawg.ica.untrusted_issuer', 'cawg.identity.well-formed'])
        ->and(spec095TrustCodes($cose, [$did.'#0']))->toBe(['cawg.ica.untrusted_issuer', 'cawg.identity.well-formed']);
})->group('SPEC-095');

it('AC6 (amendment 4): the trust check comes after the key, before the signature; any failure withholds credential_valid', function (): void {
    [$did, $secret] = spec095TrustIssuer();

    expect(spec095TrustCodes(spec095TrustCose(spec095TrustCredential($did), $secret, [], true), []))->toBe(['cawg.ica.untrusted_issuer', 'cawg.ica.signature_mismatch'])
        ->and(spec095TrustCodes(spec095TrustCose(spec095TrustCredential($did), $secret, [], true), [$did]))->toBe(['cawg.ica.signature_mismatch'])
        // a did:web without its document: unavailable, and untrusted listed or not, as it cannot be verified (amendment 43)
        ->and(spec095TrustCodes(spec095TrustCose(spec095TrustCredential('did:web:example.org'), $secret), []))->toBe(['cawg.ica.did_unavailable', 'cawg.identity.network_traffic_blocked', 'cawg.ica.untrusted_issuer'])
        ->and(spec095TrustCodes(spec095TrustCose(spec095TrustCredential('did:web:example.org'), $secret), ['did:web:example.org']))->toBe(['cawg.ica.did_unavailable', 'cawg.identity.network_traffic_blocked', 'cawg.ica.untrusted_issuer'])
        // no DID, or one of a method not supported: not verifiably trusted, even when listed (amendment 37)
        ->and(spec095TrustCodes(spec095TrustCose(spec095TrustCredential('example'), $secret), ['example']))->toBe(['cawg.ica.invalid_issuer', 'cawg.ica.untrusted_issuer'])
        ->and(spec095TrustCodes(spec095TrustCose(spec095TrustCredential('did:key:z6Mk'), $secret), ['did:key:z6Mk']))->toBe(['cawg.ica.did_unsupported_method', 'cawg.ica.untrusted_issuer'])
        // a failure on the assertion's envelope withholds the success too
        ->and(spec095TrustCodes(spec095TrustCose(spec095TrustCredential($did), $secret), [$did], true))->toBe([]);
})->group('SPEC-095');

it('AC8 (amendments 4, 13 and 14): a credentialStatus with no revocation entry is unsupported, a failure; a sigTst2 that does not validate is a failure', function (): void {
    [$did, $secret] = spec095TrustIssuer();
    $status = spec095TrustCredential($did) + ['credentialStatus' => ['id' => 'https://example.org/status/1', 'type' => 'BitstringStatusListEntry']];

    expect(spec095TrustCodes(spec095TrustCose(spec095TrustCredential($did), $secret, ['sigTst2' => ['tstTokens' => []]]), [$did]))->toBe(['cawg.ica.time_stamp.invalid'])
        ->and(spec095TrustCodes(spec095TrustCose($status, $secret), [$did]))->toBe(['cawg.ica.revocation.unsupported'])
        // a sigTst is ignored, as §8.1.5.2.5 says a validator should
        ->and(spec095TrustCodes(spec095TrustCose(spec095TrustCredential($did), $secret, ['sigTst' => ['tstTokens' => []]]), [$did]))->toBe(['cawg.ica.credential_valid', 'cawg.identity.trusted']);
})->group('SPEC-095');

it('AC2 (amendment 4): an untrusted issuer keeps the state at Valid, never Trusted, never Invalid (C2PA 2.5 §13.3)', function (): void {
    $url = 'self#jumbf=/c2pa/urn:c2pa:x';
    $state = static fn (StatusCode ...$codes): ValidationState => ValidationResult::fromStatuses(
        array_map(static fn (StatusCode $c): ValidationStatus => new ValidationStatus($c, $url, 'x'), array_values($codes)),
        [],
    )->state;

    expect($state(StatusCode::ClaimSignatureValidated, StatusCode::SigningCredentialTrusted, StatusCode::CawgIcaUntrustedIssuer))->toBe(ValidationState::Valid)
        ->and($state(StatusCode::ClaimSignatureValidated, StatusCode::SigningCredentialTrusted, StatusCode::CawgIcaCredentialValid))->toBe(ValidationState::Trusted)
        ->and($state(StatusCode::ClaimSignatureValidated, StatusCode::SigningCredentialUntrusted, StatusCode::CawgIcaUntrustedIssuer))->toBe(ValidationState::Valid)
        ->and($state(StatusCode::ClaimSignatureValidated, StatusCode::SigningCredentialTrusted, StatusCode::CawgIcaUntrustedIssuer, StatusCode::CawgIcaSignatureMismatch))->toBe(ValidationState::Invalid)
        // an untrusted issuer alone is no success
        ->and($state(StatusCode::CawgIcaUntrustedIssuer))->toBe(ValidationState::Invalid);
})->group('SPEC-095');

it('amendment 4: the trusted issuers are a "cawg" entry\'s trusted_ica_issuers; on another kind they refuse the settings', function (): void {
    $settings = static fn (string $kind, array $issuers): TrustSettings => TrustSettings::fromJson((string) json_encode(['trust' => ['anchors' => [['trust_kind' => $kind, 'trust_anchors' => '', 'trusted_ica_issuers' => $issuers]]]]));

    expect($settings('cawg', ['did:jwk:a', 'did:web:b'])->anchorSets[0]->icaIssuers)->toBe(['did:jwk:a', 'did:web:b'])
        ->and($settings('cawg', [])->anchorSets[0]->icaIssuers)->toBe([])
        ->and($settings('manifest', [])->anchorSets[0]->icaIssuers)->toBe([]);
    expect(fn () => $settings('manifest', ['did:jwk:a']))->toThrow(TrustException::class, 'trusted_ica_issuers')
        ->and(fn () => $settings('tsa', ['did:jwk:a']))->toThrow(TrustException::class, 'trusted_ica_issuers');
})->group('SPEC-095');

it('AC2 (amendment 4): the verifier passes its settings\' issuers on, and names the issuer to list', function (): void {
    $statuses = static function (?TrustSettings $settings): array {
        $stream = fopen(Corpus::fixtures().'/cawg-identity/claim_aggregation/ica_validation/success.jpg', 'rb');
        assert($stream !== false);

        return (new Verifier)->verify($stream, $settings, new DateTimeImmutable('2026-12-19T12:00:00Z'))->result->statuses;
    };
    $codes = static fn (array $list): array => array_map(static fn (mixed $s): string => $s instanceof ValidationStatus ? $s->code->value : '', $list);
    $listing = static fn (string ...$dids): TrustSettings => TrustSettings::fromJson((string) json_encode(['trust' => ['anchors' => [['trust_kind' => 'cawg', 'trust_anchors' => '', 'trusted_ica_issuers' => array_values($dids)]]]]));

    $untrusted = array_values(array_filter($statuses(null), static fn (ValidationStatus $s): bool => $s->code === StatusCode::CawgIcaUntrustedIssuer));
    expect($untrusted)->toHaveCount(1);
    expect(preg_match('/the issuer (did:jwk:[A-Za-z0-9_-]+) is not among/', $untrusted[0]->explanation, $m))->toBe(1);
    $did = $m[1] ?? '';

    // c2pa-rs's issuer listed: no longer untrusted (its credential fails the binding all the same, amendment 2)
    expect($codes($statuses($listing('did:web:other.example', $did))))->not->toContain('cawg.ica.untrusted_issuer')
        ->toContain('cawg.ica.signer_payload.mismatch')
        ->and($codes($statuses($listing('did:web:other.example'))))->toContain('cawg.ica.untrusted_issuer');
})->group('SPEC-095');
