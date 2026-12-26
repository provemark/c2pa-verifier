<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cawg\X509IdentityCheck;
use Provemark\C2paVerifier\Report\StatusCode;
use Provemark\C2paVerifier\Report\ValidationState;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\VerificationReport;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-096 AC3 and AC4 (step 645): the COSE signature of a cawg.x509.cose identity assertion (CAWG Identity
 * Assertion 1.4 §8.2.2.1). The algorithm must be on C2PA §13.2's list, else cawg.x509.algorithm.unsupported; the
 * signature is checked under the leaf of its x5chain over the bytes of signer_payload as the assertion holds them
 * (decision 6): cawg.x509.signature.validated or cawg.x509.signature.mismatch. The refusal of SPEC-095 AC8 stays
 * until trust is built, so every file here is still Invalid.
 */

const SPEC096_SIG_CODES = ['cawg.x509.signature.validated', 'cawg.x509.signature.mismatch', 'cawg.x509.algorithm.unsupported'];

function spec096SigReport(string $path, ?string $settings = null): VerificationReport
{
    $stream = fopen(Corpus::fixtures().'/'.$path, 'rb');
    assert($stream !== false);

    return (new Verifier)->verify($stream, $settings === null ? null : TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures()."/x509/x509-{$settings}.settings.json")));
}

/** @return list<string> "code url-tail" of the signature codes, in order */
function spec096SigCodes(VerificationReport $report): array
{
    $codes = [];
    foreach ($report->result->statuses as $status) {
        if (in_array($status->code->value, SPEC096_SIG_CODES, true)) {
            $codes[] = $status->code->value.' '.substr((string) $status->url, (int) strrpos((string) $status->url, '/') + 1);
        }
    }

    return $codes;
}

/** @return list<string> c2patool 0.29.1's signature codes on the active manifest of a c2pa-rs image */
function spec096SigOracle(string $path): array
{
    $oracle = json_decode((string) file_get_contents(Corpus::fixtures()."/c2patool/{$path}"), true, 64, JSON_THROW_ON_ERROR);
    assert(is_array($oracle) && is_array($oracle['validation_results'] ?? null) && is_array($oracle['validation_results']['activeManifest'] ?? null));
    $codes = [];
    foreach (['success', 'failure', 'informational'] as $kind) {
        foreach ((array) ($oracle['validation_results']['activeManifest'][$kind] ?? []) as $entry) {
            assert(is_array($entry) && is_string($entry['code']));
            if (in_array($entry['code'], SPEC096_SIG_CODES, true)) {
                $codes[] = $entry['code'].' cawg.identity';
            }
        }
    }

    return $codes;
}

it('AC3: a sound identity signature is validated, at the identity assertion, under both settings', function (string $file): void {
    foreach (['none', 'cawg'] as $settings) {
        expect(spec096SigCodes(spec096SigReport('x509/'.$file, $settings)))->toBe(['cawg.x509.signature.validated cawg.identity']);
    }
})->with(['x509-es256.png', 'x509-es256.jpg', 'x509-ed25519.png'])->group('SPEC-096');

it('AC3: a flipped bit in the signature, or signer_payload changed after signing, is a mismatch, a failure: Invalid', function (string $file): void {
    $report = spec096SigReport('x509/'.$file, 'cawg');
    $mismatch = array_values(array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => $s->code === StatusCode::CawgX509SignatureMismatch));

    expect(spec096SigCodes($report))->toBe(['cawg.x509.signature.mismatch cawg.identity'])
        ->and($mismatch[0]->code->isFailure())->toBeTrue()
        ->and($mismatch[0]->explanation)->toContain('signer_payload')
        ->and($report->result->state)->toBe(ValidationState::Invalid);
})->with(['x509-es256-signature.png', 'x509-es256-payload.png'])->group('SPEC-096');

it('AC3: the damaged files differ from the sound one only in the identity: the C2PA claim signature still validates', function (string $file): void {
    $codes = array_map(static fn (ValidationStatus $s): string => $s->code->value, spec096SigReport('x509/'.$file, 'cawg')->result->statuses);

    expect($codes)->toContain('claimSignature.validated')
        ->and($codes)->toContain('assertion.dataHash.match')
        ->and(array_values(array_filter($codes, static fn (string $c): bool => str_starts_with($c, 'assertion.') && str_contains($c, 'mismatch'))))->toBe([]);
})->with(['x509-es256-signature.png', 'x509-es256-payload.png'])->group('SPEC-096');

it('AC4: an algorithm outside C2PA §13.2 (RS256, -257) is algorithm.unsupported, and the signature is not checked', function (): void {
    $report = spec096SigReport('cawg-identity/validation_method/x509_algorithm_unsupported.jpg');

    expect(spec096SigCodes($report))->toBe(['cawg.x509.algorithm.unsupported cawg.identity'])
        ->and($report->result->state)->toBe(ValidationState::Invalid);
})->group('SPEC-096');

it('AC9: on c2pa-rs\'s images the signature codes are c2patool 0.29.1\'s', function (string $path, string $oracle): void {
    expect(spec096SigCodes(spec096SigReport($path)))->toBe(spec096SigOracle($oracle));
})->with([
    ['cawg-identity/validation_method/duplicate_assertion_reference.jpg', 'cawg-identity/validation_method/duplicate_assertion_reference--0.29.1.json'],
    ['cawg-identity/validation_method/extra_assertion_claim_v1.jpg', 'cawg-identity/validation_method/extra_assertion_claim_v1--0.29.1.json'],
    ['cawg-identity/validation_method/extra_field.jpg', 'cawg-identity/validation_method/extra_field--0.29.1.json'],
    ['cawg-identity/validation_method/no_hard_binding.jpg', 'cawg-identity/validation_method/no_hard_binding--0.29.1.json'],
    ['cawg-identity/validation_method/pad1_invalid.jpg', 'cawg-identity/validation_method/pad1_invalid--0.29.1.json'],
    ['cawg-identity/validation_method/pad2_invalid.jpg', 'cawg-identity/validation_method/pad2_invalid--0.29.1.json'],
    ['cawg-identity/validation_method/x509_algorithm_unsupported.jpg', 'cawg-identity/validation_method/x509_algorithm_unsupported--0.29.1.json'],
    ['cawg-identity/validation_method/invalid_sig_type.jpg', 'cawg-identity/validation_method/invalid_sig_type--0.29.1.json'],
])->group('SPEC-096');

it('AC3: what is not a COSE_Sign1 is a mismatch that says why; bytes that do not verify are a mismatch', function (): void {
    $check = new X509IdentityCheck;
    $url = 'self#jumbf=/c2pa/urn:c2pa:x/c2pa.assertions/cawg.identity';

    $garbage = $check->check($url, 'cawg.identity', "\xa0", 'not cbor');
    expect(array_map(static fn (ValidationStatus $s): string => $s->code->value, $garbage))->toBe(['cawg.x509.signature.mismatch'])
        ->and($garbage[0]->url)->toBe($url)
        ->and($garbage[0]->explanation)->toContain('COSE_Sign1');

    $none = $check->check($url, 'cawg.identity', null, 'not cbor');
    expect(array_map(static fn (ValidationStatus $s): string => $s->code->value, $none))->toBe(['cawg.x509.signature.mismatch']);
})->group('SPEC-096');

it('decision 6: signer_payload\'s bytes are taken as the assertion holds them, from a definite map, once', function (): void {
    // {"signer_payload": {"a": 1}, "signature": h''}
    $cbor = "\xa2\x6esigner_payload\xa1\x61a\x01\x69signature\x40";
    expect(X509IdentityCheck::signerPayloadBytes($cbor))->toBe("\xa1\x61a\x01")
        // not core deterministic (a one with an extra length byte) is still read as held and not refused (amendment 1)
        ->and(X509IdentityCheck::signerPayloadBytes("\xa1\x6esigner_payload\xa1\x61a\x18\x01"))->toBe("\xa1\x61a\x18\x01")
        // the key twice, no key, not a map, an indefinite map, trailing bytes: nothing
        ->and(X509IdentityCheck::signerPayloadBytes("\xa2\x6esigner_payload\x01\x6esigner_payload\x02"))->toBeNull()
        ->and(X509IdentityCheck::signerPayloadBytes("\xa1\x69signature\x40"))->toBeNull()
        ->and(X509IdentityCheck::signerPayloadBytes("\x80"))->toBeNull()
        ->and(X509IdentityCheck::signerPayloadBytes("\xbf\x6esigner_payload\x01\xff"))->toBeNull()
        ->and(X509IdentityCheck::signerPayloadBytes("\xa1\x6esigner_payload\x01\x00"))->toBeNull()
        ->and(X509IdentityCheck::signerPayloadBytes(null))->toBeNull()
        ->and(X509IdentityCheck::signerPayloadBytes(''))->toBeNull();
})->group('SPEC-096');

it('decision 6 (amendment 1): signer_payload not in core deterministic encoding, as c2pa-rs writes it, is read as held and not refused', function (): void {
    $report = spec096SigReport('c2pa-rs/C_with_CAWG_data.jpg');
    $manifest = $report->store?->active;
    assert($manifest !== null);
    $held = X509IdentityCheck::signerPayloadBytes($manifest->assertions['cawg.identity']->box->contentBoxes()[0]->data);

    // RFC 8949 §4.2.1 sorts the keys by their encoded bytes, so "sig_type" (0x68…) comes before
    // "referenced_assertions" (0x75…); c2pa-rs writes them the other way round, and so does every file made with it
    expect($held)->toStartWith("\xa2\x75referenced_assertions")
        ->and(spec096SigCodes($report))->toBe(['cawg.x509.signature.validated cawg.identity'])
        ->and(array_map(static fn (ValidationStatus $s): string => $s->code->value, $report->result->statuses))->not->toContain('cawg.identity.cbor.invalid');
})->group('SPEC-096');
