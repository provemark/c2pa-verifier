<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Report\StatusCode;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\VerificationReport;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-095 AC20 (amendment 17, step 655): an identity assertion that references another identity assertion of
 * its manifest (CAWG Identity Assertion 1.4 §5.1.1) is no longer refused; the reference is judged as any other,
 * against the claim. Two identity assertions, cawg.identity (A) and cawg.identity__1 (B), made at run time by
 * bin/make-ica-variants.php: B references A soundly, with another hash, or in a cycle with A. c2patool 0.29.1's
 * answers under tests/Fixtures/c2patool/ica/.
 */

/** Inside every certificate's validity, and a day or more after any file's making */
const SPEC095_IR_AT = '2030-01-01T00:00:00Z';

function spec095IrReport(string $file): VerificationReport
{
    $stream = fopen(Corpus::fixtures().'/ica/'.$file, 'rb');
    assert($stream !== false);

    return (new Verifier)->verify(
        $stream,
        TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures().'/ica/ica-listed.settings.json')),
        new DateTimeImmutable(SPEC095_IR_AT),
    );
}

/**
 * @return list<string> each cawg.* code and general.error as "code label", the label the last segment of its url,
 *                      sorted
 */
function spec095IrCodes(VerificationReport $report): array
{
    $codes = [];
    foreach ($report->result->statuses as $status) {
        if (str_starts_with($status->code->value, 'cawg.') || $status->code === StatusCode::GeneralError) {
            $url = (string) $status->url;
            $codes[] = $status->code->value.' '.substr($url, (int) strrpos($url, '/') + 1);
        }
    }
    sort($codes);

    return $codes;
}

function spec095IrOracle(string $file): string
{
    return (string) file_get_contents(Corpus::fixtures()."/c2patool/ica/{$file}--ica-listed--0.29.1.json");
}

it('AC20: B referencing A as the claim lists it is not refused; both are validated, the file Trusted, as in c2patool', function (): void {
    $report = spec095IrReport('ica-two.png');

    expect($report->result->state->value)->toBe('Trusted')
        ->and(spec095IrCodes($report))->toBe(['cawg.ica.credential_valid cawg.identity', 'cawg.ica.credential_valid cawg.identity__1', 'cawg.identity.trusted cawg.identity', 'cawg.identity.trusted cawg.identity__1']);
    // c2patool 0.29.1: Trusted, a credential_valid for each (both under the url of cawg.identity)
    expect(spec095IrOracle('ica-two.png'))->toContain('"validation_state": "Trusted"')
        ->and(substr_count(spec095IrOracle('ica-two.png'), '"code": "cawg.ica.credential_valid"'))->toBeGreaterThanOrEqual(2);
})->group('SPEC-095');

it('AC20: B referencing A with another hash is assertion.mismatch on B, the file Invalid; A is still valid', function (): void {
    $report = spec095IrReport('ica-two-hash.png');
    $explanation = implode(' ', array_map(static fn (ValidationStatus $s): string => $s->explanation, array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => $s->code === StatusCode::CawgIdentityAssertionMismatch)));

    expect($report->result->state->value)->toBe('Invalid')
        ->and(spec095IrCodes($report))->toBe(['cawg.ica.credential_valid cawg.identity', 'cawg.identity.assertion.mismatch cawg.identity__1', 'cawg.identity.trusted cawg.identity'])
        ->and($explanation)->toContain('cawg.identity');
    // c2patool 0.29.1 names the same failure (under the url of cawg.identity) and keeps the file Valid (SPEC-095 AC6)
    expect(spec095IrOracle('ica-two-hash.png'))->toContain('cawg.identity.assertion.mismatch')->toContain('"validation_state": "Valid"');
})->group('SPEC-095');

it('AC20 (the falsification): in a cycle A ↔ B at least one reference does not match the claim, so it cannot pass', function (): void {
    $report = spec095IrReport('ica-two-cycle.png');

    expect($report->result->state->value)->toBe('Invalid')
        ->and(spec095IrCodes($report))->toBe(['cawg.ica.credential_valid cawg.identity', 'cawg.identity.assertion.mismatch cawg.identity__1', 'cawg.identity.trusted cawg.identity'])
        ->and(spec095IrOracle('ica-two-cycle.png'))->toContain('cawg.identity.assertion.mismatch');
})->group('SPEC-095');
