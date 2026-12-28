<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Report\StatusCode;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\VerificationReport;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-095 amendment 24, SPEC-096 amendment 8 (step 668): an identity in an ingredient manifest is judged against
 * the trusted time stamp of its own manifest (CAWG 1.4 §8.1.5.2.6, §8.2.2.2), as one in the active manifest is.
 * The stamp is a token from the throw-away TSA over the ingredient's claim signature, held in the active manifest's
 * c2pa.time-stamp assertion (C2PA 2.4 §18.18). c2patool 0.29.1 judges both files so: valid_from.invalid for the
 * ICA one, time_stamp.trusted and credential.trusted for the X.509 one.
 */

const SPEC095_668_AT = '2030-01-01T00:00:00Z';

function spec095StampReport(string $file, string $settings): VerificationReport
{
    $stream = fopen(Corpus::fixtures().'/'.$file, 'rb');
    assert($stream !== false);

    return (new Verifier)->verify($stream, TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures().'/'.$settings)), new DateTimeImmutable(SPEC095_668_AT));
}

/** @return list<string> the codes at the identity's URL in the manifest that is not the active one */
function spec095StampCodes(VerificationReport $report): array
{
    $active = $report->store?->active->label;

    return array_values(array_map(static fn (ValidationStatus $s): string => $s->code->value, array_filter(
        $report->result->statuses,
        static fn (ValidationStatus $s): bool => str_ends_with($s->url, '/c2pa.assertions/cawg.identity') && ! str_starts_with($s->url, "self#jumbf=/c2pa/{$active}/"),
    )));
}

/** @return list<string> */
function spec095StampStates(VerificationReport $report): array
{
    return array_map(static fn ($i): string => $i->state->value, $report->identities());
}

it('AC11 (amendment 24): an ICA credential valid only after its ingredient manifest\'s time stamp is not valid', function (): void {
    $report = spec095StampReport('ica/ica-ingredient-stamped.png', 'ica/ica-listed-tsa.settings.json');

    expect(spec095StampCodes($report))->toContain('cawg.ica.valid_from.invalid')
        ->and(spec095StampCodes($report))->not->toContain('cawg.ica.credential_valid')
        ->and($report->result->state->value)->toBe('Invalid')
        ->and(spec095StampStates($report))->toBe(['Invalid']);
})->group('SPEC-095');

it('AC11 (amendment 24): the same credential valid before the stamp stays trusted (the control)', function (): void {
    $report = spec095StampReport('ica/ica-ingredient-stamped-early.png', 'ica/ica-listed-tsa.settings.json');

    expect(spec095StampCodes($report))->toContain('cawg.ica.credential_valid')
        ->and($report->result->state->value)->toBe('Trusted')
        ->and(spec095StampStates($report))->toBe(['Trusted']);
})->group('SPEC-095');

it('AC3 (SPEC-096 amendment 8): an X.509 identity whose certificate ended after its ingredient manifest\'s time stamp is inside validity', function (): void {
    $report = spec095StampReport('x509/x509-ingredient-stamped.png', 'x509/x509-cawg-tsa.settings.json');

    expect(spec095StampCodes($report))->toContain('cawg.identity.trusted')
        ->and(spec095StampCodes($report))->not->toContain('cawg.x509.signature.outside_validity')
        ->and($report->result->state->value)->toBe('Trusted')
        ->and(spec095StampStates($report))->toBe(['Trusted']);
})->group('SPEC-096');

it('AC3 (SPEC-096 amendment 8): without the stamp the same identity is outside validity (the control)', function (): void {
    $report = spec095StampReport('x509/x509-ingredient-unstamped.png', 'x509/x509-cawg-tsa.settings.json');

    expect(spec095StampCodes($report))->toContain('cawg.x509.signature.outside_validity')
        ->and($report->result->state->value)->toBe('Invalid')
        ->and(spec095StampStates($report))->toBe(['Invalid']);
})->group('SPEC-096');

it('AC3 (SPEC-096 amendment 8): a stamp from a TSA the settings do not trust gives the ingredient no time', function (): void {
    $report = spec095StampReport('x509/x509-ingredient-stamped.png', 'x509/x509-cawg.settings.json');

    $why = array_values(array_map(static fn (ValidationStatus $s): string => $s->explanation, array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => $s->code->value === 'cawg.x509.signature.outside_validity')));

    expect(spec095StampCodes($report))->toContain('cawg.x509.signature.outside_validity')
        ->and($why[0] ?? '')->toContain('(the validation time, no trusted time stamp)')
        ->and(spec095StampStates($report))->toBe(['Invalid']);
})->group('SPEC-096');

/** @return list<string> the cawg.x509.time_stamp.* codes of $report, in order */
function spec096MappedStampCodes(VerificationReport $report): array
{
    return array_values(array_filter(spec095StampCodes($report), static fn (string $code): bool => str_starts_with($code, 'cawg.x509.time_stamp.')));
}

it('AC7 (SPEC-096 amendment 12): a sound token from a time-stamp assertion gives the identity time_stamp.trusted and .validated (CAWG 1.4 §8.2.2.2.1, §8.2.2.2.2)', function (): void {
    $report = spec095StampReport('x509/x509-ingredient-stamped.png', 'x509/x509-cawg-tsa.settings.json');
    $why = array_values(array_map(static fn (ValidationStatus $s): string => (string) $s->explanation, array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => $s->code->value === 'cawg.x509.time_stamp.trusted')));

    expect(spec096MappedStampCodes($report))->toBe(['cawg.x509.time_stamp.trusted', 'cawg.x509.time_stamp.validated'])
        ->and($why[0] ?? '')->toContain('c2pa.time-stamp')
        ->and($report->result->state->value)->toBe('Trusted')
        ->and(spec095StampStates($report))->toBe(['Trusted']);
})->group('SPEC-096');

it('AC7 (SPEC-096 amendment 12): a token from a time-stamp assertion whose TSA is not trusted is time_stamp.untrusted, informational, and ignored', function (string $settings): void {
    $report = spec095StampReport('x509/x509-ingredient-stamped.png', $settings);

    expect(spec096MappedStampCodes($report))->toBe(['cawg.x509.time_stamp.untrusted'])
        ->and(StatusCode::CawgX509TimeStampUntrusted->isFailure())->toBeFalse()
        ->and(spec095StampCodes($report))->toContain('cawg.x509.signature.outside_validity')
        ->and(spec095StampStates($report))->toBe(['Invalid']);
})->with(['x509/x509-cawg.settings.json', 'x509/x509-none.settings.json'])->group('SPEC-096');

it('AC7 (SPEC-096 amendment 12): no time-stamp assertion, and no time_stamp code (the control)', function (): void {
    expect(spec096MappedStampCodes(spec095StampReport('x509/x509-ingredient-unstamped.png', 'x509/x509-cawg-tsa.settings.json')))->toBe([]);
})->group('SPEC-096');
