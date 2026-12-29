<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cawg\IcaCredentialCheck;
use Provemark\C2paVerifier\Cbor\CborBytes;
use Provemark\C2paVerifier\Cbor\CborMap;
use Provemark\C2paVerifier\Cbor\CborTag;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Verifier\VerificationReport;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-095 amendment 2 (step 625): the ICA credential, read strictly as CAWG 1.4 §8.1.2 and §8.1.5 say,
 * up to the key and the signature (step 626). The credentials here are built by the test: a COSE_Sign1 with
 * an attached JSON payload and a signature of zero bytes. The codes of later steps are left out here: the key
 * and the signature (amendment 3, IcaSignatureTest.php) and the issuer's trust (amendment 4, IcaTrustTest.php).
 */

const SPEC095_ICA_STEP_626 = ['cawg.ica.did_unavailable', 'cawg.ica.invalid_did_document', 'cawg.ica.signature_mismatch', 'cawg.ica.untrusted_issuer', 'cawg.ica.credential_valid', 'cawg.identity.network_traffic_blocked'];   // the last beside did_unavailable (amendment 27)

const SPEC095_ICA_URL = 'self#jumbf=/c2pa/urn:c2pa:step-625/c2pa.assertions/cawg.identity';
const SPEC095_ICA_AT = 1_766_145_600;   // 2025-12-19T12:00:00Z
const SPEC095_ICA_DIR = 'cawg-identity/claim_aggregation/ica_validation/';

/** A small CBOR encoder for the test's own credentials: ints, text, bytes, lists, maps, tags, null, bools. */
function spec095IcaCbor(mixed $value): string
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
        $value === null => "\xf6",
        $value === false => "\xf4",
        $value === true => "\xf5",
        is_int($value) => $value >= 0 ? $head(0, $value) : $head(1, -1 - $value),
        is_string($value) => $head(3, strlen($value)).$value,
        $value instanceof CborBytes => $head(2, strlen($value->bytes)).$value->bytes,
        $value instanceof CborTag => $head(6, $value->number).spec095IcaCbor($value->value),
        is_array($value) && array_is_list($value) => $head(4, count($value)).implode('', array_map(spec095IcaCbor(...), $value)),
        is_array($value) => $head(5, count($value)).implode('', array_map(static fn (int|string $k, mixed $v): string => spec095IcaCbor($k).spec095IcaCbor($v), array_keys($value), $value)),
        default => throw new RuntimeException('cannot encode '.get_debug_type($value)),
    };
}

/** @return array<string, mixed> the signer_payload as the envelope holds it */
function spec095IcaPayload(): array
{
    return [
        'referenced_assertions' => [['url' => 'self#jumbf=c2pa.assertions/c2pa.hash.data', 'hash' => new CborBytes(str_repeat("\x2a", 32))]],
        'sig_type' => 'cawg.identity_claims_aggregation',
        'role' => ['cawg.publisher'],
    ];
}

/** @return array<string, mixed> one verified identity of type cawg.web_site that meets §8.1.2.5 */
function spec095IcaIdentity(): array
{
    return [
        'type' => 'cawg.web_site',
        'name' => 'Example',
        'uri' => 'https://example.org',
        'verifiedAt' => '2024-12-01T10:00:00Z',
        'provider' => ['id' => 'https://example.org', 'name' => 'Example'],
    ];
}

/** @return array<string, mixed> a VC 2.0 credential that meets every rule of this step */
function spec095IcaCredential(): array
{
    return [
        '@context' => ['https://www.w3.org/ns/credentials/v2', 'https://cawg.io/identity/1.1/ica/context/'],
        'type' => ['VerifiableCredential', 'IdentityClaimsAggregationCredential'],
        'issuer' => 'did:jwk:eyJrdHkiOiJPS1AifQ',
        'validFrom' => '2025-01-01T00:00:00Z',
        'credentialSubject' => [
            'verifiedIdentities' => [spec095IcaIdentity()],
            'c2paAsset' => [
                'referenced_assertions' => [['url' => 'self#jumbf=c2pa.assertions/c2pa.hash.data', 'hash' => base64_encode(str_repeat("\x2a", 32))]],
                'sig_type' => 'cawg.identity_claims_aggregation',
                'role' => ['cawg.publisher'],
            ],
        ],
    ];
}

/** @param array<int|string, mixed> $protected */
function spec095IcaCose(mixed $payload, array $protected = [1 => -8, 3 => 'application/vc']): string
{
    $body = is_array($payload) ? (string) json_encode($payload, JSON_UNESCAPED_SLASHES) : (is_string($payload) ? $payload : null);

    return spec095IcaCbor(new CborTag(18, [new CborBytes(spec095IcaCbor($protected)), [], $body === null ? null : new CborBytes($body), new CborBytes('')]));
}

/**
 * @param  array<string, mixed>|null  $payload  the signer_payload; spec095IcaPayload() when null
 * @return list<string> the codes, in order
 */
function spec095IcaCodes(string $signature, ?array $payload = null, int $at = SPEC095_ICA_AT, ?int $manifestTime = null): array
{
    return array_values(array_diff(array_map(
        static fn (ValidationStatus $s): string => $s->code->value,
        (new IcaCredentialCheck)->check(SPEC095_ICA_URL, 'cawg.identity', $payload ?? spec095IcaPayload(), $signature, $at, $manifestTime),
    ), SPEC095_ICA_STEP_626));
}

/**
 * @param  array<array-key, mixed>  $credential
 * @return list<string>
 */
function spec095IcaCodesOf(array $credential, ?int $manifestTime = null): array
{
    return spec095IcaCodes(spec095IcaCose($credential), null, SPEC095_ICA_AT, $manifestTime);
}

/**
 * @param  array<array-key, mixed>  $credential
 * @return array<array-key, mixed>
 */
function spec095IcaWith(array $credential, string $path, mixed $value, bool $unset = false): array
{
    $keys = explode('.', $path);
    $node = &$credential;
    foreach (array_slice($keys, 0, -1) as $key) {
        if (! is_array($node)) {
            throw new RuntimeException("no {$path}");
        }
        $node = &$node[ctype_digit($key) ? (int) $key : $key];
    }
    $last = end($keys);
    if (! is_array($node)) {
        throw new RuntimeException("no {$path}");
    }
    if ($unset) {
        unset($node[$last]);
    } else {
        $node[ctype_digit($last) ? (int) $last : $last] = $value;
    }
    unset($node);

    return $credential;
}

function spec095IcaReport(string $name): VerificationReport
{
    $stream = fopen(Corpus::fixtures().'/'.SPEC095_ICA_DIR.$name.'.jpg', 'rb');
    if ($stream === false) {
        throw new RuntimeException("cannot open {$name}");
    }

    return (new Verifier)->verify($stream, null, new DateTimeImmutable('2026-12-19T12:00:00Z'));
}

/** @return list<string> the cawg.ica codes of a report, sorted */
function spec095IcaReportCodes(VerificationReport $report): array
{
    $codes = array_values(array_unique(array_filter(
        array_map(static fn (ValidationStatus $s): string => $s->code->value, $report->result->statuses),
        static fn (string $code): bool => str_starts_with($code, 'cawg.ica.') && ! in_array($code, SPEC095_ICA_STEP_626, true),
    )));
    sort($codes);

    return $codes;
}

it('AC6 (amendment 2): a credential that meets every rule of this step gives no code, in data model 2.0 and 1.1', function (): void {
    $v11 = spec095IcaWith(spec095IcaCredential(), '@context', ['https://www.w3.org/2018/credentials/v1', 'https://cawg.io/identity/1.1/ica/context/']);
    $v11 = spec095IcaWith($v11, 'validFrom', null, true);
    $v11 = spec095IcaWith($v11, 'issuanceDate', '2025-01-01T00:00:00Z');
    $v11 = spec095IcaWith($v11, 'expirationDate', '2030-01-01T00:00:00Z');
    $issuerObject = spec095IcaWith(spec095IcaCredential(), 'issuer', ['id' => 'did:web:example.org', 'name' => 'Example']);
    $oneSubjectList = spec095IcaWith(spec095IcaCredential(), 'credentialSubject', [spec095IcaCredential()['credentialSubject']]);
    $typeOrder = spec095IcaWith(spec095IcaCredential(), 'type', ['IdentityClaimsAggregationCredential', 'VerifiableCredential', 'Extra']);

    expect(spec095IcaCodesOf(spec095IcaCredential()))->toBe([])
        ->and(spec095IcaCodesOf($v11))->toBe([])
        ->and(spec095IcaCodesOf($issuerObject))->toBe([])
        ->and(spec095IcaCodesOf($oneSubjectList))->toBe([])
        ->and(spec095IcaCodesOf($typeOrder))->toBe([]);
})->group('SPEC-095');

it('AC6: a signature that is not a COSE_Sign1 is invalid_cose_sign1, and validation stops (§8.1.5.2.1)', function (): void {
    $untagged = substr(spec095IcaCose(spec095IcaCredential()), 1);
    $threeItems = spec095IcaCbor(new CborTag(18, [new CborBytes(''), [], new CborBytes('')]));
    $protectedNotMap = spec095IcaCbor(new CborTag(18, [new CborBytes(spec095IcaCbor([1, 2])), [], new CborBytes('{}'), new CborBytes('')]));

    foreach (['bytes' => "\x01\x02", 'untagged' => $untagged, 'three items' => $threeItems, 'protected not a map' => $protectedNotMap, 'empty' => ''] as $name => $signature) {
        expect(spec095IcaCodes($signature))->toBe(['cawg.ica.invalid_cose_sign1'], $name);
    }
})->group('SPEC-095');

it('AC6: the alg is one of the seven, else invalid_alg, and validation goes on (§8.1.5.2.1)', function (): void {
    foreach ([-7, -35, -36, -37, -38, -39, -8] as $alg) {
        expect(spec095IcaCodes(spec095IcaCose(spec095IcaCredential(), [1 => $alg, 3 => 'application/vc'])))->toBe([], (string) $alg);
    }
    foreach (['missing' => [3 => 'application/vc'], 'RS256' => [1 => -257, 3 => 'application/vc'], 'text' => [1 => 'EdDSA', 3 => 'application/vc'], 'ML-DSA' => [1 => -49, 3 => 'application/vc']] as $name => $protected) {
        expect(spec095IcaCodes(spec095IcaCose(spec095IcaCredential(), $protected)))->toBe(['cawg.ica.invalid_alg'], $name);
    }
    // it goes on: a later failure is found too
    $late = spec095IcaCose(spec095IcaWith(spec095IcaCredential(), 'issuer', 'example'), [3 => 'application/vc']);
    expect(spec095IcaCodes($late))->toBe(['cawg.ica.invalid_alg', 'cawg.ica.invalid_issuer']);
})->group('SPEC-095');

it('AC6: the content type is exactly application/vc, else invalid_content_type (§8.1.5.2.1)', function (): void {
    foreach (['missing' => [1 => -8], 'other' => [1 => -8, 3 => 'application/json'], 'case' => [1 => -8, 3 => 'Application/VC'], 'a number' => [1 => -8, 3 => 50]] as $name => $protected) {
        expect(spec095IcaCodes(spec095IcaCose(spec095IcaCredential(), $protected)))->toBe(['cawg.ica.invalid_content_type'], $name);
    }
})->group('SPEC-095');

it('AC6: a payload that is not a verifiable credential of either model is invalid_verifiable_credential, and validation stops (§8.1.5.2.2, §8.1.2.1, §8.1.2.2)', function (): void {
    $good = spec095IcaCredential();
    $cases = [
        'detached' => spec095IcaCose(null),
        'not JSON' => spec095IcaCose('{"@context":'),
        'a JSON list' => spec095IcaCose('[1,2]'),
        'no @context' => spec095IcaCose(spec095IcaWith($good, '@context', null, true)),
        'first context not a model' => spec095IcaCose(spec095IcaWith($good, '@context', ['https://cawg.io/identity/1.1/ica/context/', 'https://www.w3.org/ns/credentials/v2'])),
        'no CAWG context' => spec095IcaCose(spec095IcaWith($good, '@context', ['https://www.w3.org/ns/credentials/v2'])),
        'no VerifiableCredential' => spec095IcaCose(spec095IcaWith($good, 'type', ['IdentityClaimsAggregationCredential'])),
        'no ICA type' => spec095IcaCose(spec095IcaWith($good, 'type', ['VerifiableCredential'])),
        'type text' => spec095IcaCose(spec095IcaWith($good, 'type', 'VerifiableCredential')),
        'no credentialSubject' => spec095IcaCose(spec095IcaWith($good, 'credentialSubject', null, true)),
        'empty subject list' => spec095IcaCose(spec095IcaWith($good, 'credentialSubject', [])),
        'subject text' => spec095IcaCose(spec095IcaWith($good, 'credentialSubject', 'x')),
        'no issuer' => spec095IcaCose(spec095IcaWith($good, 'issuer', null, true)),
        'issuer a number' => spec095IcaCose(spec095IcaWith($good, 'issuer', 5)),
        'issuer object without id' => spec095IcaCose(spec095IcaWith($good, 'issuer', ['name' => 'x'])),
    ];
    foreach ($cases as $name => $signature) {
        expect(spec095IcaCodes($signature))->toBe(['cawg.ica.invalid_verifiable_credential'], $name);
    }
})->group('SPEC-095');

it('AC6: an issuer that is not a DID is invalid_issuer, an unsupported method did_unsupported_method (§8.1.5.2.3)', function (): void {
    $good = spec095IcaCredential();
    foreach (['https://example.org', 'did:', 'did:jwk', 'did:JWK:abc', 'did::abc'] as $issuer) {
        expect(spec095IcaCodesOf(spec095IcaWith($good, 'issuer', $issuer)))->toBe(['cawg.ica.invalid_issuer'], $issuer);
    }
    expect(spec095IcaCodesOf(spec095IcaWith($good, 'issuer', ['id' => 'urn:example:1'])))->toBe(['cawg.ica.invalid_issuer']);
    foreach (['did:key:z6Mkabc', 'did:ion:abc'] as $issuer) {
        expect(spec095IcaCodesOf(spec095IcaWith($good, 'issuer', $issuer)))->toBe(['cawg.ica.did_unsupported_method'], $issuer);
    }
})->group('SPEC-095');

it('AC6: the validity range against the validation time and the manifest time-stamp (§8.1.5.2.6)', function (): void {
    $good = spec095IcaCredential();
    expect(spec095IcaCodesOf(spec095IcaWith($good, 'validFrom', null, true)))->toBe(['cawg.ica.valid_from.missing'])
        ->and(spec095IcaCodesOf(spec095IcaWith($good, 'validFrom', '2026-01-01T00:00:00Z')))->toBe(['cawg.ica.valid_from.invalid'])
        ->and(spec095IcaCodesOf(spec095IcaWith($good, 'validFrom', '1 januari 2025')))->toBe(['cawg.ica.valid_from.invalid'])
        ->and(spec095IcaCodesOf(spec095IcaWith($good, 'validFrom', '2025-01-01')))->toBe(['cawg.ica.valid_from.invalid'])
        ->and(spec095IcaCodesOf(spec095IcaWith($good, 'validFrom', 20250101)))->toBe(['cawg.ica.valid_from.invalid'])
        ->and(spec095IcaCodesOf(spec095IcaWith($good, 'validUntil', '2025-06-01T00:00:00Z')))->toBe(['cawg.ica.valid_until.invalid'])
        ->and(spec095IcaCodesOf(spec095IcaWith($good, 'validUntil', '2030-06-01T00:00:00+02:00')))->toBe([])
        ->and(spec095IcaCodesOf(spec095IcaWith($good, 'validUntil', 'never')))->toBe(['cawg.ica.valid_until.invalid'])
        // the manifest's time-stamp: validFrom after it, validUntil before it
        ->and(spec095IcaCodesOf($good, strtotime('2024-12-31T00:00:00Z')))->toBe(['cawg.ica.valid_from.invalid'])
        ->and(spec095IcaCodesOf(spec095IcaWith($good, 'validUntil', '2025-03-01T00:00:00Z'), strtotime('2025-04-01T00:00:00Z')))->toBe(['cawg.ica.valid_until.invalid'])
        ->and(spec095IcaCodesOf($good, strtotime('2025-02-01T00:00:00Z')))->toBe([])
        // validUntil after the validation time but before a later manifest time-stamp: the time-stamp alone decides
        ->and(spec095IcaCodesOf(spec095IcaWith($good, 'validUntil', '2026-01-01T00:00:00Z'), strtotime('2026-06-01T00:00:00Z')))->toBe(['cawg.ica.valid_until.invalid'])
        ->and(spec095IcaCodesOf(spec095IcaWith($good, 'validUntil', '2026-01-01T00:00:00Z')))->toBe([]);

    // the 1.1 names; the 2.0 name in a 1.1 credential does not count
    $v11 = spec095IcaWith(spec095IcaWith($good, '@context', ['https://www.w3.org/2018/credentials/v1', 'https://cawg.io/identity/1.1/ica/context/']), 'validFrom', null, true);
    expect(spec095IcaCodesOf($v11))->toBe(['cawg.ica.valid_from.missing'])
        ->and(spec095IcaCodesOf(spec095IcaWith(spec095IcaWith($v11, 'issuanceDate', '2025-01-01T00:00:00Z'), 'expirationDate', '2025-02-01T00:00:00Z')))->toBe(['cawg.ica.valid_until.invalid']);
})->group('SPEC-095');

it('amendment 45: a data model 1.1 credential\'s dates without a time zone are read, at the instant least in its favour', function (): void {
    $v11 = spec095IcaWith(spec095IcaWith(spec095IcaCredential(), '@context', ['https://www.w3.org/2018/credentials/v1', 'https://cawg.io/identity/1.1/ica/context/']), 'validFrom', null, true);
    $dated = static fn (string $from, ?string $until = null): array => $until === null
        ? spec095IcaWith($v11, 'issuanceDate', $from)
        : spec095IcaWith(spec095IcaWith($v11, 'issuanceDate', $from), 'expirationDate', $until);

    // the validation time is 2025-12-19T12:00:00Z
    expect(spec095IcaCodesOf($dated('2025-01-01T00:00:00', '2030-01-01T00:00:00')))->toBe([])
        // without a zone issuanceDate may be as late as 14 hours after UTC: 2025-12-19T00:00:00 could be 14:00 UTC
        ->and(spec095IcaCodesOf($dated('2025-12-19T00:00:00')))->toBe(['cawg.ica.valid_from.invalid'])
        ->and(spec095IcaCodesOf($dated('2025-12-18T22:00:00')))->toBe([])
        // and expirationDate as early as 14 hours before: 2025-12-20T00:00:00 could be 2025-12-19T10:00 UTC
        ->and(spec095IcaCodesOf($dated('2025-01-01T00:00:00', '2025-12-20T00:00:00')))->toBe(['cawg.ica.valid_until.invalid'])
        ->and(spec095IcaCodesOf($dated('2025-01-01T00:00:00', '2025-12-20T02:00:00')))->toBe([])
        // the same values with a zone are that instant
        ->and(spec095IcaCodesOf($dated('2025-12-19T00:00:00Z', '2025-12-20T00:00:00Z')))->toBe([]);
})->group('SPEC-095');

it('amendment 46: a data model 1.1 credential that expired in the year 0050 is expired, one issued then is issued', function (): void {
    $v11 = spec095IcaWith(spec095IcaWith(spec095IcaCredential(), '@context', ['https://www.w3.org/2018/credentials/v1', 'https://cawg.io/identity/1.1/ica/context/']), 'validFrom', null, true);

    expect(spec095IcaCodesOf(spec095IcaWith(spec095IcaWith($v11, 'issuanceDate', '0001-01-01T00:00:00Z'), 'expirationDate', '0050-01-01T00:00:00Z')))->toBe(['cawg.ica.valid_until.invalid'])
        ->and(spec095IcaCodesOf(spec095IcaWith(spec095IcaWith($v11, 'issuanceDate', '0050-01-01T00:00:00Z'), 'expirationDate', '2030-01-01T00:00:00Z')))->toBe([]);
})->group('SPEC-095');

it('amendment 45: a data model 2.0 credential\'s validFrom stays a date-time with a zone', function (): void {
    expect(spec095IcaCodesOf(spec095IcaWith(spec095IcaCredential(), 'validFrom', '2025-01-01T00:00:00')))->toBe(['cawg.ica.valid_from.invalid']);
})->group('SPEC-095');

it('AC6 (amendment 2): c2paAsset equals signer_payload with byte strings as base64 text, nothing else (§8.1.2.6, §8.1.5.3)', function (): void {
    $good = spec095IcaCredential();
    $hash = str_repeat("\x2a", 32);
    $asNumbers = array_map(ord(...), str_split(base64_encode($hash)));
    $cases = [
        'hash as the base64 text\'s byte values (c2pa-rs)' => spec095IcaWith($good, 'credentialSubject.c2paAsset.referenced_assertions.0.hash', $asNumbers),
        'hash url-safe' => spec095IcaWith($good, 'credentialSubject.c2paAsset.referenced_assertions.0.hash', strtr(base64_encode(str_repeat("\xfb", 32)), '+/', '-_')),
        'another hash' => spec095IcaWith($good, 'credentialSubject.c2paAsset.referenced_assertions.0.hash', base64_encode(str_repeat("\x2b", 32))),
        'hash without padding' => spec095IcaWith($good, 'credentialSubject.c2paAsset.referenced_assertions.0.hash', rtrim(base64_encode($hash), '=')),
        'an alg the payload lacks' => spec095IcaWith($good, 'credentialSubject.c2paAsset.referenced_assertions.0.alg', 'sha256'),
        'no role' => spec095IcaWith($good, 'credentialSubject.c2paAsset.role', null, true),
        'camelCase' => spec095IcaWith(spec095IcaWith($good, 'credentialSubject.c2paAsset.sig_type', null, true), 'credentialSubject.c2paAsset.sigType', 'cawg.identity_claims_aggregation'),
        'an extra key' => spec095IcaWith($good, 'credentialSubject.c2paAsset.extra', 1),
        'missing' => spec095IcaWith($good, 'credentialSubject.c2paAsset', null, true),
    ];
    foreach ($cases as $name => $credential) {
        expect(spec095IcaCodesOf($credential))->toBe(['cawg.ica.signer_payload.mismatch'], $name);
    }

    // keys in any order; a role the payload has and the credential has alike
    $reordered = spec095IcaWith($good, 'credentialSubject.c2paAsset', ['role' => ['cawg.publisher'], 'sig_type' => 'cawg.identity_claims_aggregation', 'referenced_assertions' => [['hash' => base64_encode($hash), 'url' => 'self#jumbf=c2pa.assertions/c2pa.hash.data']]]);
    expect(spec095IcaCodesOf($reordered))->toBe([]);

    // a payload with an alg: the credential must carry it too
    $payload = spec095IcaPayload();
    $payload['referenced_assertions'] = [['url' => 'self#jumbf=c2pa.assertions/c2pa.hash.data', 'hash' => new CborBytes($hash), 'alg' => 'sha256']];
    expect(spec095IcaCodes(spec095IcaCose($good), $payload))->toBe(['cawg.ica.signer_payload.mismatch'])
        ->and(spec095IcaCodes(spec095IcaCose(spec095IcaWith($good, 'credentialSubject.c2paAsset.referenced_assertions.0.alg', 'sha256')), $payload))->toBe([]);
})->group('SPEC-095');

it('AC6 (amendment 2): verifiedIdentities missing, and each rule of §8.1.2.5 broken once (§8.1.5.4)', function (): void {
    $good = spec095IcaCredential();
    foreach (['absent' => null, 'empty' => [], 'an object' => ['type' => 'cawg.web_site'], 'text' => 'x'] as $name => $value) {
        $credential = $value === null
            ? spec095IcaWith($good, 'credentialSubject.verifiedIdentities', null, true)
            : spec095IcaWith($good, 'credentialSubject.verifiedIdentities', $value);
        expect(spec095IcaCodesOf($credential))->toBe(['cawg.ica.verified_identities.missing'], $name);
    }

    $entry = 'credentialSubject.verifiedIdentities.0';
    $broken = [
        'not an object' => spec095IcaWith($good, $entry, 'x'),
        'no type' => spec095IcaWith($good, "{$entry}.type", null, true),
        'empty type' => spec095IcaWith($good, "{$entry}.type", ''),
        'empty name' => spec095IcaWith($good, "{$entry}.name", ''),
        'empty username' => spec095IcaWith($good, "{$entry}.username", ''),
        'address a number' => spec095IcaWith($good, "{$entry}.address", 5),
        'empty method' => spec095IcaWith($good, "{$entry}.method", ''),
        'uri without scheme' => spec095IcaWith($good, "{$entry}.uri", 'example.org'),
        'uri as in the spec\'s own example (§8.1.2.5.2, open question 7)' => spec095IcaWith($good, "{$entry}.uri", 'named-actor-site.example'),
        'no verifiedAt' => spec095IcaWith($good, "{$entry}.verifiedAt", null, true),
        'verifiedAt not RFC 3339' => spec095IcaWith($good, "{$entry}.verifiedAt", '2024-12-01'),
        'no provider' => spec095IcaWith($good, "{$entry}.provider", null, true),
        'provider text' => spec095IcaWith($good, "{$entry}.provider", 'Example'),
        'provider without name' => spec095IcaWith($good, "{$entry}.provider.name", null, true),
        'provider id not a URI' => spec095IcaWith($good, "{$entry}.provider.id", 'example'),
        'web_site without uri' => spec095IcaWith($good, "{$entry}.uri", null, true),
        'document_verification without name' => spec095IcaWith(spec095IcaWith($good, "{$entry}.type", 'cawg.document_verification'), "{$entry}.name", null, true),
        'social_media without username' => spec095IcaWith($good, "{$entry}.type", 'cawg.social_media'),
        'crypto_wallet without address (as c2pa-rs\'s success.jpg)' => spec095IcaWith($good, "{$entry}.type", 'cawg.crypto_wallet'),
    ];
    foreach ($broken as $name => $credential) {
        expect(spec095IcaCodesOf($credential))->toBe(['cawg.ica.verified_identities.invalid'], $name);
    }

    // the type-bound fields present: each passes; a second bad entry still one code
    $fine = [
        spec095IcaWith(spec095IcaWith($good, "{$entry}.type", 'cawg.social_media'), "{$entry}.username", 'someone'),
        spec095IcaWith(spec095IcaWith($good, "{$entry}.type", 'cawg.crypto_wallet'), "{$entry}.address", 'fa64ef44'),
        spec095IcaWith($good, "{$entry}.type", 'com.example.other'),
        spec095IcaWith($good, "{$entry}.provider.id", null, true),
    ];
    foreach ($fine as $i => $credential) {
        expect(spec095IcaCodesOf($credential))->toBe([], (string) $i);
    }
    $two = spec095IcaWith($good, 'credentialSubject.verifiedIdentities.1', ['type' => '']);
    $two = spec095IcaWith($two, "{$entry}.type", '');
    expect(spec095IcaCodesOf($two))->toBe(['cawg.ica.verified_identities.invalid']);
})->group('SPEC-095');

it('AC10: over the size, depth or identity bound is invalid_verifiable_credential, before the rest is read', function (): void {
    $good = spec095IcaCredential();
    $big = spec095IcaWith($good, 'padding', str_repeat('a', 65_536));
    $deep = spec095IcaWith($good, 'nested', array_reduce(range(1, 32), static fn (mixed $carry): array => ['x' => $carry], 'end'));
    $identity = spec095IcaIdentity();
    $many = spec095IcaWith($good, 'credentialSubject.verifiedIdentities', array_fill(0, 65, $identity));
    $atBound = spec095IcaWith($good, 'credentialSubject.verifiedIdentities', array_fill(0, 64, $identity));

    expect(spec095IcaCodesOf($big))->toBe(['cawg.ica.invalid_verifiable_credential'])
        ->and(spec095IcaCodesOf($deep))->toBe(['cawg.ica.invalid_verifiable_credential'])
        ->and(spec095IcaCodesOf($many))->toBe(['cawg.ica.invalid_verifiable_credential'])
        ->and(spec095IcaCodesOf($atBound))->toBe([]);
})->group('SPEC-095');

it('AC6: several failures at once, each code once, in the order of §8.1.5', function (): void {
    $credential = spec095IcaWith(spec095IcaCredential(), 'issuer', 'did:key:z6Mk');
    $credential = spec095IcaWith($credential, 'validFrom', null, true);
    $credential = spec095IcaWith($credential, 'credentialSubject.c2paAsset.role', null, true);
    $credential = spec095IcaWith($credential, 'credentialSubject.verifiedIdentities.0.type', '');

    expect(spec095IcaCodes(spec095IcaCose($credential, [1 => -1, 3 => 'text/plain'])))->toBe([
        'cawg.ica.invalid_alg',
        'cawg.ica.invalid_content_type',
        'cawg.ica.did_unsupported_method',
        'cawg.ica.valid_from.missing',
        'cawg.ica.signer_payload.mismatch',
        'cawg.ica.verified_identities.invalid',
    ]);
})->group('SPEC-095');

it('AC6, AC8: the c2pa-rs images give the codes of this step, Invalid on them, the refusal lifted (amendment 5)', function (): void {
    // measured in step 625; every one also carries the hash as byte values (signer_payload.mismatch) and,
    // where it copies success.jpg's identities, a crypto wallet without an address (verified_identities.invalid)
    $expected = [
        'success' => ['cawg.ica.signer_payload.mismatch', 'cawg.ica.verified_identities.invalid'],
        'invalid_cose_sign1' => ['cawg.ica.invalid_cose_sign1'],
        'invalid_cose_sign_alg' => ['cawg.ica.invalid_alg', 'cawg.ica.signer_payload.mismatch', 'cawg.ica.verified_identities.invalid'],
        'missing_cose_sign_alg' => ['cawg.ica.invalid_alg', 'cawg.ica.signer_payload.mismatch', 'cawg.ica.verified_identities.invalid'],
        'invalid_content_type' => ['cawg.ica.invalid_content_type', 'cawg.ica.signer_payload.mismatch', 'cawg.ica.verified_identities.invalid'],
        'missing_content_type' => ['cawg.ica.invalid_content_type', 'cawg.ica.signer_payload.mismatch', 'cawg.ica.verified_identities.invalid'],
        'invalid_vc' => ['cawg.ica.invalid_verifiable_credential'],
        'missing_vc' => ['cawg.ica.invalid_verifiable_credential'],
        'valid_from_missing' => ['cawg.ica.signer_payload.mismatch', 'cawg.ica.valid_from.missing', 'cawg.ica.verified_identities.invalid'],
        'valid_from_in_future' => ['cawg.ica.signer_payload.mismatch', 'cawg.ica.valid_from.invalid', 'cawg.ica.verified_identities.invalid'],
        'valid_until_in_past' => ['cawg.ica.signer_payload.mismatch', 'cawg.ica.valid_until.invalid', 'cawg.ica.verified_identities.invalid'],
        'unsupported_did_method' => ['cawg.ica.did_unsupported_method', 'cawg.ica.signer_payload.mismatch', 'cawg.ica.verified_identities.invalid'],
    ];
    foreach ($expected as $name => $codes) {
        $report = spec095IcaReport($name);
        $general = array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => $s->code->value === 'general.error');

        expect(spec095IcaReportCodes($report))->toBe($codes, $name)
            ->and($report->result->state->value)->toBe('Invalid', $name)
            ->and($general)->toBe([], $name);
    }
})->group('SPEC-095');

it('AC14 (amendment 10): an ignored expected_* field still counts in the binding: in signer_payload alone it is signer_payload.mismatch (§8.1.5.3)', function (string $field): void {
    $payload = spec095IcaPayload();
    $payload[$field] = ['alg' => 'sha256', 'hash' => new CborBytes(str_repeat("\x07", 32))];
    $both = spec095IcaWith(spec095IcaCredential(), 'credentialSubject.c2paAsset.'.$field, ['alg' => 'sha256', 'hash' => base64_encode(str_repeat("\x07", 32))]);
    $other = spec095IcaWith(spec095IcaCredential(), 'credentialSubject.c2paAsset.'.$field, ['alg' => 'sha256', 'hash' => base64_encode(str_repeat("\x08", 32))]);

    expect(spec095IcaCodes(spec095IcaCose($both), $payload))->toBe([])
        ->and(spec095IcaCodes(spec095IcaCose(spec095IcaCredential()), $payload))->toBe(['cawg.ica.signer_payload.mismatch'])
        ->and(spec095IcaCodes(spec095IcaCose($other), $payload))->toBe(['cawg.ica.signer_payload.mismatch'])
        ->and(spec095IcaCodesOf($both))->toBe(['cawg.ica.signer_payload.mismatch']);   // in c2paAsset alone
})->with(['expected_partial_claim', 'expected_claim_generator', 'expected_countersigners'])->group('SPEC-095');

it('AC15 (amendment 11): an array matches only an array, a map only an object with text keys (§8.1.2.6, §8.1.5.3)', function (): void {
    $kept = static function (array $value): array {
        $payload = spec095IcaPayload();
        $payload['x'] = $value;

        return $payload;
    };
    $credential = static fn (mixed $value): array => spec095IcaWith(spec095IcaCredential(), 'credentialSubject.c2paAsset.x', $value);

    // the signer_payload as the verifier gives it, decoded with its maps kept
    expect(spec095IcaCodes(spec095IcaCose($credential([])), $kept([])))->toBe([])   // [] and []
        ->and(spec095IcaCodes(spec095IcaCose($credential(new stdClass)), $kept([])))->toBe(['cawg.ica.signer_payload.mismatch'])   // [] and {}
        ->and(spec095IcaCodes(spec095IcaCose($credential(new stdClass)), ['x' => new CborMap([])] + spec095IcaPayload()))->toBe([])   // {} and {}
        ->and(spec095IcaCodes(spec095IcaCose($credential([])), ['x' => new CborMap([])] + spec095IcaPayload()))->toBe(['cawg.ica.signer_payload.mismatch'])   // {} and []
        ->and(spec095IcaCodes(spec095IcaCose($credential(['a', 'b'])), ['x' => new CborMap([0 => 'a', 1 => 'b'])] + spec095IcaPayload()))->toBe(['cawg.ica.signer_payload.mismatch'])   // {0:,1:} and a list
        ->and(spec095IcaCodes(spec095IcaCose($credential(['a', 'b'])), $kept(['a', 'b'])))->toBe([]);   // a list and a list
})->group('SPEC-095');

it('AC6 (amendment 30): every verifiedIdentities entry that breaks a rule is named, in one code', function (): void {
    $good = spec095IcaCredential();
    $bad = spec095IcaWith($good, 'credentialSubject.verifiedIdentities', [spec095IcaIdentity(), ['type' => ''], spec095IcaIdentity(), ['type' => 'cawg.web_site']]);
    $statuses = (new IcaCredentialCheck)->check(SPEC095_ICA_URL, 'cawg.identity', spec095IcaPayload(), spec095IcaCose($bad), SPEC095_ICA_AT);
    $invalid = array_values(array_filter($statuses, static fn (ValidationStatus $s): bool => $s->code->value === 'cawg.ica.verified_identities.invalid'));

    expect($invalid)->toHaveCount(1)
        ->and($invalid[0]->explanation)->toContain('verifiedIdentities[1]')
        ->and($invalid[0]->explanation)->toContain('verifiedIdentities[3]')
        ->and($invalid[0]->explanation)->not->toContain('verifiedIdentities[0]')
        ->and($invalid[0]->explanation)->not->toContain('verifiedIdentities[2]');
})->group('SPEC-095');
