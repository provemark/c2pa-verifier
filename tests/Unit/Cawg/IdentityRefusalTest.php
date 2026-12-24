<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cawg\IdentityRefusal;
use Provemark\C2paVerifier\Cbor\CborBytes;
use Provemark\C2paVerifier\Cbor\CborTag;
use Provemark\C2paVerifier\Manifest\Manifest;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Verifier\VerificationReport;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-095 AC8 and amendment 5 (SPEC-013 amendment 29): the general.error refusal of a CAWG identity assertion is
 * lifted where this verifier validates the credential in full, and kept, with its reason named, where it does not.
 * The files are c2pa-rs's (tests/Fixtures/cawg-identity/, step 620); the variations are made here, in memory.
 */

const SPEC095_REFUSAL_ICA = 'cawg-identity/claim_aggregation/ica_validation/';

function spec095RefusalReport(string $relative): VerificationReport
{
    $stream = fopen(Corpus::fixtures().'/'.$relative, 'rb');
    assert($stream !== false);

    return (new Verifier)->verify($stream);
}

/** @return list<ValidationStatus> the general.error statuses of a report */
function spec095RefusalGeneral(VerificationReport $report): array
{
    return array_values(array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => $s->code->value === 'general.error'));
}

function spec095RefusalManifest(): Manifest
{
    $store = Corpus::manifestStore(SPEC095_REFUSAL_ICA.'success.jpg') ?? throw new RuntimeException('no store in success.jpg');

    return $store->active;
}

/**
 * success.jpg's identity assertion, as decoded, with $fields added to its signer_payload and $references to its
 * referenced_assertions.
 *
 * @param  array<string, mixed>  $fields
 * @param  list<array<string, mixed>>  $references
 * @return array<int|string, mixed>
 */
function spec095RefusalData(array $fields = [], array $references = []): array
{
    $data = spec095RefusalManifest()->assertions['cawg.identity']->data;
    assert(is_array($data));
    $payload = $data['signer_payload'] ?? null;
    assert(is_array($payload));
    $existing = $payload['referenced_assertions'] ?? null;
    assert(is_array($existing));
    $payload['referenced_assertions'] = [...$existing, ...$references];
    $data['signer_payload'] = [...$payload, ...$fields];

    return $data;
}

/** A small CBOR encoder for the test's own COSE_Sign1. */
function spec095RefusalCbor(mixed $value): string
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
        $value instanceof CborTag => $head(6, $value->number).spec095RefusalCbor($value->value),
        is_array($value) && array_is_list($value) && $value !== [] => $head(4, count($value)).implode('', array_map(spec095RefusalCbor(...), $value)),
        is_array($value) => $head(5, count($value)).implode('', array_map(static fn (int|string $k, mixed $v): string => spec095RefusalCbor($k).spec095RefusalCbor($v), array_keys($value), $value)),
        default => throw new RuntimeException('cannot encode '.get_debug_type($value)),
    };
}

/**
 * A COSE_Sign1 around an ICA credential, its signature not a real one (the refusal does not verify it).
 *
 * @param  array<string, mixed>  $extra  members added to the credential
 * @param  array<int|string, mixed>  $unprotected
 */
function spec095RefusalCose(array $extra = [], array $unprotected = []): CborBytes
{
    $credential = [
        '@context' => ['https://www.w3.org/ns/credentials/v2', 'https://cawg.io/identity/1.1/ica/context/'],
        'type' => ['VerifiableCredential', 'IdentityClaimsAggregationCredential'],
        'issuer' => 'did:web:example.org',
        'validFrom' => '2025-01-01T00:00:00Z',
        'credentialSubject' => ['verifiedIdentities' => [], 'c2paAsset' => []],
        ...$extra,
    ];
    $protected = spec095RefusalCbor([1 => -8, 3 => 'application/vc']);
    $payload = (string) json_encode($credential, JSON_UNESCAPED_SLASHES);

    return new CborBytes(spec095RefusalCbor(new CborTag(18, [new CborBytes($protected), $unprotected, new CborBytes($payload), new CborBytes(str_repeat("\0", 64))])));
}

// ---------------------------------------------------------------------------
// Lifted: the verdict is what the checks find

it('AC8 (amendment 5): an ICA credential validated in full is not refused; its own failures make it Invalid', function (string $name): void {
    $report = spec095RefusalReport(SPEC095_REFUSAL_ICA.$name.'.jpg');
    $ica = array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => str_starts_with($s->code->value, 'cawg.ica.') && $s->code->isFailure() && $s->code->value !== 'cawg.ica.untrusted_issuer');

    expect(spec095RefusalGeneral($report))->toBe([])
        ->and($ica)->not->toBe([])
        ->and($report->result->state->value)->toBe('Invalid');
})->with([
    'success', 'valid_until_in_future', 'invalid_cose_sign1', 'invalid_cose_sign_alg', 'missing_cose_sign_alg',
    'invalid_content_type', 'invalid_content_type_assigned', 'missing_content_type', 'invalid_vc', 'missing_vc',
    'invalid_issuer_did', 'unsupported_did_method', 'unresolvable_did', 'did_doc_without_assertion_method',
    'signature_mismatch', 'signer_payload_mismatch', 'valid_from_missing', 'valid_from_in_future', 'valid_until_in_past',
])->group('SPEC-095');

it('AC8 (amendment 5): an assertion validated in full has no refusal reason', function (): void {
    expect(IdentityRefusal::reason(spec095RefusalManifest(), spec095RefusalData()))->toBeNull();
})->group('SPEC-095');

// ---------------------------------------------------------------------------
// Kept: what is not validated here, each by name

it('AC8 (amendment 5): what is not validated here keeps the refusal, its reason named', function (string $relative, string $named): void {
    $report = spec095RefusalReport($relative);
    $general = spec095RefusalGeneral($report);

    expect($general)->toHaveCount(1)
        ->and($general[0]->url)->toEndWith('/c2pa.assertions/cawg.identity')
        ->and($general[0]->explanation)->toContain($named)
        ->and($report->result->state->value)->toBe('Invalid');
})->with([
    // cawg.x509.cose was here until SPEC-096 validated it (step 646); one with sigTst2 or rVals stays refused (X509TrustTest)
    'an unknown sig_type' => ['cawg-identity/validation_method/invalid_sig_type.jpg', 'sig_type'],
    'a sigTst2 (valid)' => [SPEC095_REFUSAL_ICA.'valid_time_stamp.jpg', 'sigTst2'],
    'a sigTst2 (invalid)' => [SPEC095_REFUSAL_ICA.'invalid_time_stamp.jpg', 'sigTst2'],
    'a sigTst2 (after validFrom)' => [SPEC095_REFUSAL_ICA.'valid_from_after_time_stamp.jpg', 'sigTst2'],
    'an envelope that does not parse' => ['cawg-identity/validation_method/malformed_cbor.jpg', 'does not parse'],
])->group('SPEC-095');

it('AC14 (amendment 10): an expected_* field is ignored, whatever it holds, not refused (CAWG 1.4 §5.2)', function (string $field, mixed $value): void {
    expect(IdentityRefusal::reason(spec095RefusalManifest(), spec095RefusalData()))->toBeNull()
        ->and(IdentityRefusal::reason(spec095RefusalManifest(), spec095RefusalData([$field => $value])))->toBeNull();
})->with(['expected_partial_claim', 'expected_claim_generator', 'expected_countersigners'])->with(['a hash map' => [['alg' => 'sha256', 'hash' => new CborBytes(str_repeat("\1", 32))]], 'text' => ['anything'], 'null' => [null]])->group('SPEC-095');

it('AC8 (amendment 5): a reference to another identity assertion keeps the refusal (CAWG 1.4 §5.1.1)', function (string $url): void {
    $data = spec095RefusalData([], [['url' => $url, 'hash' => new CborBytes(str_repeat("\1", 32))]]);

    expect(IdentityRefusal::reason(spec095RefusalManifest(), $data))->toContain('another identity assertion');
})->with(['self#jumbf=c2pa.assertions/cawg.identity__1', 'self#jumbf=c2pa.assertions/cawg.identity'])->group('SPEC-095');

it('AC8 (amendment 5): a reference into another manifest keeps the refusal (CAWG 1.4 §5.1.1)', function (): void {
    $data = spec095RefusalData([], [['url' => 'self#jumbf=/c2pa/urn:c2pa:an-ingredient/c2pa.assertions/c2pa.actions.v2', 'hash' => new CborBytes(str_repeat("\1", 32))]]);

    expect(IdentityRefusal::reason(spec095RefusalManifest(), $data))->toContain('another manifest');
})->group('SPEC-095');

it('AC8 (amendment 5): a sigTst2 or a credentialStatus keeps the refusal; without them there is none', function (): void {
    $manifest = spec095RefusalManifest();
    $with = static function (CborBytes $signature): array {
        $data = spec095RefusalData();
        $data['signature'] = $signature;

        return $data;
    };

    expect(IdentityRefusal::reason($manifest, $with(spec095RefusalCose())))->toBeNull()
        ->and(IdentityRefusal::reason($manifest, $with(spec095RefusalCose([], ['sigTst2' => ['tstTokens' => []]]))))->toContain('sigTst2')
        ->and(IdentityRefusal::reason($manifest, $with(spec095RefusalCose(['credentialStatus' => ['type' => 'BitstringStatusListEntry']]))))->toContain('credentialStatus');
})->group('SPEC-095');

it('AC8 (amendment 5): a credential that does not parse is no refusal reason; the check stops on it', function (): void {
    $data = spec095RefusalData();
    $data['signature'] = new CborBytes('not CBOR at all');

    expect(IdentityRefusal::reason(spec095RefusalManifest(), $data))->toBeNull();
})->group('SPEC-095');
