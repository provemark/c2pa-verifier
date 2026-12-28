<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cawg\IcaCredentialCheck;
use Provemark\C2paVerifier\Cbor\CborBytes;
use Provemark\C2paVerifier\Cbor\CborTag;
use Provemark\C2paVerifier\Report\StatusCode;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\VerificationReport;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-095 AC17 (amendment 14, step 652): the credential's revocation status (CAWG Identity Assertion 1.4
 * §8.1.5.2.7). Nothing is fetched and no status list can be given yet, so a BitstringStatusListEntry for
 * revocation is cawg.ica.revocation.unavailable, and any other credentialStatus cawg.ica.revocation.unsupported:
 * both failures, the file Invalid, no credential_valid, no refusal. c2pa-rs checks no revocation ("TO DO
 * (CAI-7993)"), so c2patool 0.29.1 calls both files Trusted. Files made at run time by bin/make-ica-variants.php;
 * the direct checks make their own Ed25519 key with sodium and throw it away.
 */

/** Inside every certificate's validity, and a day or more after any file's making */
const SPEC095_REV_AT = '2030-01-01T00:00:00Z';
const SPEC095_REV_URL = 'self#jumbf=/c2pa/urn:c2pa:step-652/c2pa.assertions/cawg.identity';
const SPEC095_REV_HASH = 'a hash of thirty-two bytes, here.';

function spec095RevReport(string $file): VerificationReport
{
    $stream = fopen(Corpus::fixtures().'/ica/'.$file, 'rb');
    assert($stream !== false);

    return (new Verifier)->verify(
        $stream,
        TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures().'/ica/ica-listed.settings.json')),
        new DateTimeImmutable(SPEC095_REV_AT),
    );
}

/**
 * @param  list<ValidationStatus>  $statuses
 * @return list<string> the cawg.* codes and general.error, sorted
 */
function spec095RevCodes(array $statuses): array
{
    $codes = [];
    foreach ($statuses as $status) {
        if (str_starts_with($status->code->value, 'cawg.') || $status->code === StatusCode::GeneralError) {
            $codes[] = $status->code->value;
        }
    }
    sort($codes);

    return $codes;
}

/** @param list<ValidationStatus> $statuses */
function spec095RevExplanation(array $statuses, StatusCode $code): string
{
    foreach ($statuses as $status) {
        if ($status->code === $code) {
            return $status->explanation;
        }
    }

    return '';
}

/** A small CBOR encoder for the test's own COSE_Sign1. */
function spec095RevCbor(mixed $value): string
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
        $value instanceof CborTag => $head(6, $value->number).spec095RevCbor($value->value),
        is_array($value) && array_is_list($value) => $head(4, count($value)).implode('', array_map(spec095RevCbor(...), $value)),
        is_array($value) => $head(5, count($value)).implode('', array_map(static fn (int|string $k, mixed $v): string => spec095RevCbor($k).spec095RevCbor($v), array_keys($value), $value)),
        default => throw new RuntimeException('cannot encode '.get_debug_type($value)),
    };
}

/**
 * The codes of a credential with $status as its credentialStatus (absent when null), signed by a listed did:jwk.
 *
 * @return list<ValidationStatus>
 */
function spec095RevStatuses(mixed $status, bool $breakSignature = false, bool $absent = false): array
{
    $pair = sodium_crypto_sign_keypair();
    $jwk = (string) json_encode(['kty' => 'OKP', 'crv' => 'Ed25519', 'x' => rtrim(strtr(base64_encode(sodium_crypto_sign_publickey($pair)), '+/', '-_'), '=')]);
    $did = 'did:jwk:'.rtrim(strtr(base64_encode($jwk), '+/', '-_'), '=');
    $credential = [
        '@context' => ['https://www.w3.org/ns/credentials/v2', 'https://cawg.io/identity/1.1/ica/context/'],
        'type' => ['VerifiableCredential', 'IdentityClaimsAggregationCredential'],
        'issuer' => $did,
        'validFrom' => '2025-01-01T00:00:00Z',
        'credentialSubject' => [
            'verifiedIdentities' => [['type' => 'cawg.web_site', 'uri' => 'https://example.org', 'verifiedAt' => '2024-12-01T10:00:00Z', 'provider' => ['name' => 'Example']]],
            'c2paAsset' => [
                'referenced_assertions' => [['url' => 'self#jumbf=c2pa.assertions/c2pa.hash.data', 'hash' => base64_encode(SPEC095_REV_HASH)]],
                'sig_type' => 'cawg.identity_claims_aggregation',
            ],
        ],
    ];
    if (! $absent) {
        $credential['credentialStatus'] = $status;
    }
    $protected = spec095RevCbor([1 => -8, 3 => 'application/vc']);
    $payload = (string) json_encode($credential, JSON_UNESCAPED_SLASHES);
    $signature = sodium_crypto_sign_detached(spec095RevCbor(['Signature1', new CborBytes($protected), new CborBytes(''), new CborBytes($payload)]), sodium_crypto_sign_secretkey($pair));
    if ($breakSignature) {
        $signature[0] = chr(ord($signature[0]) ^ 1);
    }
    $cose = spec095RevCbor(new CborTag(18, [new CborBytes($protected), [], new CborBytes($payload), new CborBytes($signature)]));
    $signerPayload = [
        'referenced_assertions' => [['url' => 'self#jumbf=c2pa.assertions/c2pa.hash.data', 'hash' => new CborBytes(SPEC095_REV_HASH)]],
        'sig_type' => 'cawg.identity_claims_aggregation',
    ];

    return (new IcaCredentialCheck)->check(SPEC095_REV_URL, 'cawg.identity', $signerPayload, $cose, 1_766_145_600, null, [$did], false);
}

/** @return list<string> */
function spec095RevDirect(mixed $status, bool $breakSignature = false): array
{
    return array_map(static fn (ValidationStatus $s): string => $s->code->value, spec095RevStatuses($status, $breakSignature));
}

/** @return array<string, string> a credentialStatus entry */
function spec095RevEntry(string $type, string $purpose = 'revocation'): array
{
    return ['id' => 'https://example.org/status/1#94567', 'type' => $type, 'statusPurpose' => $purpose, 'statusListIndex' => '94567', 'statusListCredential' => 'https://example.org/status/1'];
}

it('AC17: a BitstringStatusListEntry for revocation is revocation.unavailable, a failure, the file Invalid, where c2patool says Trusted', function (): void {
    $report = spec095RevReport('ica-status.png');

    expect($report->result->state->value)->toBe('Invalid')
        ->and(spec095RevCodes($report->result->statuses))->toBe(['cawg.ica.revocation.unavailable', 'cawg.identity.network_traffic_blocked'])   // amendment 27
        ->and(StatusCode::CawgIcaRevocationUnavailable->isFailure())->toBeTrue()
        ->and(spec095RevExplanation($report->result->statuses, StatusCode::CawgIcaRevocationUnavailable))->toContain('§8.1.5.2.7')->toContain('not fetched');
    // c2pa-rs checks no revocation (CAI-7993): the credential passes there
    $oracle = (string) file_get_contents(Corpus::fixtures().'/c2patool/ica/ica-status.png--ica-listed--0.29.1.json');
    expect($oracle)->toContain('cawg.ica.credential_valid')->toContain('"validation_state": "Trusted"');
})->group('SPEC-095');

it('AC17: a revocation list of another type is revocation.unsupported, a failure, the file Invalid, where c2patool says Trusted', function (): void {
    $report = spec095RevReport('ica-status-other.png');

    expect($report->result->state->value)->toBe('Invalid')
        ->and(spec095RevCodes($report->result->statuses))->toBe(['cawg.ica.revocation.unsupported'])
        ->and(StatusCode::CawgIcaRevocationUnsupported->isFailure())->toBeTrue()
        ->and(spec095RevExplanation($report->result->statuses, StatusCode::CawgIcaRevocationUnsupported))->toContain('§8.1.5.2.7');
    $oracle = (string) file_get_contents(Corpus::fixtures().'/c2patool/ica/ica-status-other.png--ica-listed--0.29.1.json');
    expect($oracle)->toContain('cawg.ica.credential_valid')->toContain('"validation_state": "Trusted"');
})->group('SPEC-095');

it('AC17: without a credentialStatus the same credential passes, so the code comes from the status alone', function (): void {
    expect(array_map(static fn (ValidationStatus $s): string => $s->code->value, spec095RevStatuses(null, absent: true)))->toBe(['cawg.ica.credential_valid', 'cawg.identity.trusted'])
        ->and(spec095RevDirect(spec095RevEntry('BitstringStatusListEntry')))->toBe(['cawg.ica.revocation.unavailable', 'cawg.identity.network_traffic_blocked'])
        ->and(spec095RevDirect([spec095RevEntry('BitstringStatusListEntry')]))->toBe(['cawg.ica.revocation.unavailable', 'cawg.identity.network_traffic_blocked']);
})->group('SPEC-095');

it('AC17: only entries whose statusPurpose is exactly revocation count; none is unsupported', function (): void {
    expect(spec095RevDirect(spec095RevEntry('BitstringStatusListEntry', 'suspension')))->toBe(['cawg.ica.revocation.unsupported'])
        ->and(spec095RevDirect(spec095RevEntry('BitstringStatusListEntry', 'Revocation')))->toBe(['cawg.ica.revocation.unsupported'])
        ->and(spec095RevDirect(['id' => 'https://example.org/status/1', 'type' => 'BitstringStatusListEntry']))->toBe(['cawg.ica.revocation.unsupported'])
        // a suspension entry beside a revocation entry: the revocation entry decides
        ->and(spec095RevDirect([spec095RevEntry('BitstringStatusListEntry', 'suspension'), spec095RevEntry('BitstringStatusListEntry')]))->toBe(['cawg.ica.revocation.unavailable', 'cawg.identity.network_traffic_blocked'])
        // two revocation entries of which one is unsupported: both codes
        ->and(spec095RevDirect([spec095RevEntry('BitstringStatusListEntry'), spec095RevEntry('StatusList2021Entry')]))->toBe(['cawg.ica.revocation.unavailable', 'cawg.identity.network_traffic_blocked', 'cawg.ica.revocation.unsupported'])
        // the type as exactly that string: not a list, not another case
        ->and(spec095RevDirect(['type' => ['BitstringStatusListEntry'], 'statusPurpose' => 'revocation']))->toBe(['cawg.ica.revocation.unsupported'])
        ->and(spec095RevDirect(spec095RevEntry('bitstringstatuslistentry')))->toBe(['cawg.ica.revocation.unsupported']);
})->group('SPEC-095');

it('AC17: a credentialStatus that is not an object or a non-empty list of objects is unsupported', function (mixed $status): void {
    $statuses = spec095RevStatuses($status);

    expect(array_map(static fn (ValidationStatus $s): string => $s->code->value, $statuses))->toBe(['cawg.ica.revocation.unsupported'])
        ->and($statuses[0]->explanation)->toContain('not an object or a non-empty list of objects');
})->with([
    'a string' => ['https://example.org/status/1'],
    'null' => [null],
    'an empty list' => [[]],
    'a list holding a string' => [[spec095RevEntry('BitstringStatusListEntry'), 'x']],
])->group('SPEC-095');

it('AC17: validation goes on after the revocation code, so other failures are still found', function (): void {
    expect(spec095RevDirect(spec095RevEntry('BitstringStatusListEntry'), true))->toBe(['cawg.ica.signature_mismatch', 'cawg.ica.revocation.unavailable', 'cawg.identity.network_traffic_blocked']);
})->group('SPEC-095');
