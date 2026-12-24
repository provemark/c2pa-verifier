<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\VerificationReport;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-095 AC1, AC2, AC3 and AC11 (amendment 6): files whose identity claims aggregation credential passes every
 * check, made at run time by bin/make-ica-variants.php (step 629) with a throw-away C2PA hierarchy and throw-away
 * did:jwk keys, none of them kept. c2patool 0.29.1's answers are under tests/Fixtures/c2patool/ica/.
 */

const SPEC095_E2E = 'ica/';

function spec095E2eReport(string $file, string $settings): VerificationReport
{
    $stream = fopen(Corpus::fixtures().'/'.SPEC095_E2E.$file, 'rb');
    assert($stream !== false);

    return (new Verifier)->verify($stream, TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures().'/'.SPEC095_E2E."ica-{$settings}.settings.json")));
}

/** @return list<string> "code url-tail" of every status, the url cut to its last segment */
function spec095E2eCodes(VerificationReport $report): array
{
    return array_map(static fn (ValidationStatus $s): string => $s->code->value.' '.substr((string) $s->url, (int) strrpos((string) $s->url, '/') + 1), $report->result->statuses);
}

/** @return list<string> the failure codes of a report */
function spec095E2eFailures(VerificationReport $report): array
{
    return array_values(array_map(static fn (ValidationStatus $s): string => $s->code->value, array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => $s->code->isFailure())));
}

/**
 * c2patool 0.29.1's codes on the active manifest, by kind.
 *
 * @return array<string, list<string>>
 */
function spec095E2eOracle(string $file, string $settings): array
{
    $oracle = json_decode((string) file_get_contents(Corpus::fixtures()."/c2patool/ica/{$file}--ica-{$settings}--0.29.1.json"), true, 64, JSON_THROW_ON_ERROR);
    assert(is_array($oracle) && is_string($oracle['validation_state'] ?? null) && is_array($oracle['validation_results'] ?? null));
    $active = $oracle['validation_results']['activeManifest'] ?? null;
    assert(is_array($active));
    $codes = ['state' => [$oracle['validation_state']]];
    foreach (['success', 'failure', 'informational'] as $kind) {
        foreach ((array) ($active[$kind] ?? []) as $entry) {
            assert(is_array($entry) && is_string($entry['code']));
            $codes[$kind][] = $entry['code'];
        }
    }

    return $codes;
}

it('AC1, AC3 (amendment 6): a sound credential from a listed issuer is credential_valid, the file Trusted', function (string $file): void {
    $report = spec095E2eReport($file, 'listed');

    expect($report->result->state->value)->toBe('Trusted')
        ->and(spec095E2eCodes($report))->toContain('cawg.ica.credential_valid cawg.identity')
        ->and(spec095E2eFailures($report))->toBe([]);
})->with(['Ed25519, PNG' => 'ica-ed25519.png', 'ES256, JPEG' => 'ica-es256.jpg'])->group('SPEC-095');

it('AC2 (amendment 6): the same credential, its issuer not listed, is untrusted_issuer and the file Valid', function (string $file): void {
    $report = spec095E2eReport($file, 'unlisted');

    expect($report->result->state->value)->toBe('Valid')
        ->and(spec095E2eFailures($report))->toBe(['cawg.ica.untrusted_issuer'])
        ->and(spec095E2eCodes($report))->not->toContain('cawg.ica.credential_valid cawg.identity');
})->with(['Ed25519, PNG' => 'ica-ed25519.png', 'ES256, JPEG' => 'ica-es256.jpg'])->group('SPEC-095');

it('AC11 (amendment 6): a manifest that failed is not interpreted: one changed pixel byte, no credential_valid (CAWG 1.4 §9.4.6)', function (): void {
    $report = spec095E2eReport('ica-ed25519-pixel.png', 'listed');
    $codes = array_map(static fn (ValidationStatus $s): string => $s->code->value, $report->result->statuses);

    expect($report->result->state->value)->toBe('Invalid')
        ->and(spec095E2eFailures($report))->toContain('assertion.dataHash.mismatch')
        ->and($codes)->not->toContain('cawg.ica.credential_valid')
        ->and(spec095E2eCodes(spec095E2eReport('ica-ed25519.png', 'listed')))->toContain('cawg.ica.credential_valid cawg.identity');   // the control
})->group('SPEC-095');

it('AC6 (amendment 6): a credential signature with one bit flipped, in a sound C2PA file, is signature_mismatch', function (): void {
    $report = spec095E2eReport('ica-ed25519-credential-signature.png', 'listed');
    $codes = array_map(static fn (ValidationStatus $s): string => $s->code->value, $report->result->statuses);

    expect($report->result->state->value)->toBe('Invalid')
        ->and(spec095E2eFailures($report))->toBe(['cawg.ica.signature_mismatch'])
        ->and($codes)->not->toContain('cawg.ica.credential_valid')
        ->and(spec095E2eOracle('ica-ed25519-credential-signature.png', 'listed')['failure'])->toBe(['cawg.ica.signature_mismatch']);
})->group('SPEC-095');

it('amendment 6: c2patool 0.29.1 on the same files, the differences by name', function (): void {
    // agrees: the Ed25519 file with its issuer listed
    $listed = spec095E2eOracle('ica-ed25519.png', 'listed');
    expect($listed['state'])->toBe(['Trusted'])
        ->and($listed['success'])->toContain('cawg.ica.credential_valid')
        ->and($listed['failure'] ?? [])->toBe([]);
    // stricter here (amendment 4): an issuer not listed is informational there, and the file Trusted
    $unlisted = spec095E2eOracle('ica-ed25519.png', 'unlisted');
    expect($unlisted['state'])->toBe(['Trusted'])
        ->and($unlisted['informational'])->toContain('cawg.ica.untrusted_issuer');
    // c2pa-rs verifies EdDSA only (amendment 3)
    expect(spec095E2eOracle('ica-es256.jpg', 'listed')['failure'])->toBe(['cawg.ica.invalid_alg']);
    // stricter here (§9.4.6): c2patool interprets the credential of a manifest whose data hash broke
    $pixel = spec095E2eOracle('ica-ed25519-pixel.png', 'listed');
    expect($pixel['state'])->toBe(['Invalid'])
        ->and($pixel['failure'])->toContain('assertion.dataHash.mismatch')
        ->and($pixel['success'])->toContain('cawg.ica.credential_valid');
})->group('SPEC-095');

it('AC14 (amendment 10): a credential whose signer_payload carries the three expected_* fields is credential_valid, the file Trusted', function (): void {
    $report = spec095E2eReport('ica-expected-fields.png', 'listed');
    $refusals = array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => $s->code->value === 'general.error');

    expect($report->result->state->value)->toBe('Trusted')
        ->and(spec095E2eCodes($report))->toContain('cawg.ica.credential_valid cawg.identity')
        ->and(spec095E2eFailures($report))->toBe([])
        ->and($refusals)->toBe([])
        ->and(spec095E2eReport('ica-expected-fields.png', 'unlisted')->result->state->value)->toBe('Valid');
})->group('SPEC-095');

it('AC15 (amendment 11): a signer_payload and c2paAsset with an empty array and an empty map are credential_valid, the file Trusted', function (): void {
    $report = spec095E2eReport('ica-empty-containers.png', 'listed');

    expect($report->result->state->value)->toBe('Trusted')
        ->and(spec095E2eCodes($report))->toContain('cawg.ica.credential_valid cawg.identity')
        ->and(spec095E2eFailures($report))->toBe([]);
})->group('SPEC-095');

it('AC7 (amendment 12): an empty role breaks §5.2: cbor.invalid and Invalid, where c2patool 0.29.1 says Trusted', function (): void {
    $report = spec095E2eReport('ica-empty-role.png', 'listed');

    expect($report->result->state->value)->toBe('Invalid')
        ->and(spec095E2eFailures($report))->toContain('cawg.identity.cbor.invalid')
        ->and(spec095E2eCodes($report))->not->toContain('cawg.ica.credential_valid cawg.identity')
        ->and(spec095E2eOracle('ica-empty-role.png', 'listed')['state'])->toBe(['Trusted']);   // the difference, measured
})->group('SPEC-095');

it('amendment 6: the fixtures hold no private key', function (): void {
    foreach (glob(Corpus::fixtures().'/'.SPEC095_E2E.'*') ?: [] as $path) {
        $bytes = (string) file_get_contents($path);
        expect(str_contains($bytes, 'PRIVATE KEY'))->toBeFalse($path)
            ->and(preg_match('/"d"\s*:/', $bytes))->toBe(0, $path);
    }
})->group('SPEC-095');
