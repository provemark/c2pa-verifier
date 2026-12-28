<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cawg\IdentityEnvelopeCheck;
use Provemark\C2paVerifier\Cbor\CborBytes;
use Provemark\C2paVerifier\Manifest\Manifest;
use Provemark\C2paVerifier\Report\StatusCode;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Verifier\VerificationReport;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-095 AC8 and AC23 (amendments 5 and 21; SPEC-013 amendment 29): the general.error refusal of a CAWG identity
 * assertion was lifted step by step where this verifier validates the credential in full, and is gone since step
 * 659: an unknown sig_type is cawg.identity.sig_type.unknown, an assertion that is not the map of §5.2
 * cawg.identity.cbor.invalid (CAWG 1.4 §7.1). The files are c2pa-rs's (tests/Fixtures/cawg-identity/, step 620);
 * the variations are made here, in memory.
 */

const SPEC095_REFUSAL_ICA = 'cawg-identity/claim_aggregation/ica_validation/';

const SPEC095_REFUSAL_VM = 'cawg-identity/validation_method/';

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

/** @return list<string> the cawg.identity.* codes of a report, sorted */
function spec095RefusalIdentityCodes(VerificationReport $report): array
{
    $codes = [];
    foreach ($report->result->statuses as $status) {
        if (str_starts_with($status->code->value, 'cawg.identity.')) {
            $codes[] = $status->code->value;
        }
    }
    sort($codes);

    return $codes;
}

function spec095RefusalManifest(): Manifest
{
    $store = Corpus::manifestStore(SPEC095_REFUSAL_ICA.'success.jpg') ?? throw new RuntimeException('no store in success.jpg');

    return $store->active;
}

/**
 * success.jpg's identity assertion, as decoded, with $fields replacing those of its signer_payload.
 *
 * @param  array<string, mixed>  $fields
 * @return array<int|string, mixed>
 */
function spec095RefusalData(array $fields = []): array
{
    $data = spec095RefusalManifest()->assertions['cawg.identity']->data;
    assert(is_array($data));
    $payload = $data['signer_payload'] ?? null;
    assert(is_array($payload));
    $data['signer_payload'] = [...$payload, ...$fields];

    return $data;
}

/**
 * @param  array<int|string, mixed>  $data
 * @return list<string>
 */
function spec095RefusalEnvelope(array $data): array
{
    $codes = array_map(static fn (ValidationStatus $s): string => $s->code->value, (new IdentityEnvelopeCheck)->check(spec095RefusalManifest(), 'cawg.identity', $data));
    sort($codes);

    return $codes;
}

// ---------------------------------------------------------------------------
// Lifted (amendment 5): the verdict is what the checks find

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

// ---------------------------------------------------------------------------
// Nothing refused any more (amendment 21): CAWG's own codes

it('AC23: an unknown sig_type is cawg.identity.sig_type.unknown, not refused; Invalid, where c2patool names it and keeps Valid', function (): void {
    $report = spec095RefusalReport(SPEC095_REFUSAL_VM.'invalid_sig_type.jpg');
    $unknown = array_values(array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => $s->code === StatusCode::CawgIdentitySigTypeUnknown));
    $oracle = (string) file_get_contents(Corpus::fixtures().'/c2patool/'.SPEC095_REFUSAL_VM.'invalid_sig_type--0.29.1.json');

    expect(spec095RefusalGeneral($report))->toBe([])
        ->and(spec095RefusalIdentityCodes($report))->toBe(['cawg.identity.sig_type.unknown'])
        ->and($unknown[0]->url)->toEndWith('/c2pa.assertions/cawg.identity')
        ->and($unknown[0]->explanation)->toContain('INVALID.identity.naive_credential')
        ->and($report->result->state->value)->toBe('Invalid');
    expect($oracle)->toContain('"code": "cawg.identity.sig_type.unknown"')->toContain('"validation_state": "Valid"');
})->group('SPEC-095');

it('AC23: an assertion that is not the map of §5.2 is cbor.invalid alone, not refused beside it', function (): void {
    $report = spec095RefusalReport(SPEC095_REFUSAL_VM.'malformed_cbor.jpg');

    expect(spec095RefusalGeneral($report))->toBe([])
        ->and(spec095RefusalIdentityCodes($report))->toBe(['cawg.identity.cbor.invalid'])
        ->and($report->result->state->value)->toBe('Invalid');
})->group('SPEC-095');

it('AC23: beside an unknown sig_type the rest of the envelope is still judged', function (): void {
    $data = spec095RefusalData(['sig_type' => "cawg.made-up\x07"]);
    $data['pad1'] = new CborBytes("\0\1");

    expect(spec095RefusalEnvelope($data))->toBe(['cawg.identity.pad.invalid', 'cawg.identity.sig_type.unknown']);
})->group('SPEC-095');

it('AC23: the two sig_types this verifier validates are not unknown', function (string $sigType): void {
    expect(spec095RefusalEnvelope(spec095RefusalData(['sig_type' => $sigType])))->toBe([]);
})->with(['cawg.identity_claims_aggregation', 'cawg.x509.cose'])->group('SPEC-095');

it('AC23: the unknown sig_type is named printable in the explanation', function (): void {
    $statuses = (new IdentityEnvelopeCheck)->check(spec095RefusalManifest(), 'cawg.identity', spec095RefusalData(['sig_type' => "cawg.made-up\x07\u{202E}"]));

    expect($statuses[0]->code)->toBe(StatusCode::CawgIdentitySigTypeUnknown)
        ->and($statuses[0]->explanation)->toContain('cawg.made-up??')
        ->and(str_contains($statuses[0]->explanation, "\x07") || str_contains($statuses[0]->explanation, "\u{202E}"))->toBeFalse();
})->group('SPEC-095');
