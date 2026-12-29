<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Report\StatusCode;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\VerificationReport;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-095 amendment 23, SPEC-096 amendment 7 (step 667): whether the C2PA validation failed is judged per manifest
 * for the identities in it (CAWG 1.4 §7.1, §9.4.6). An ingredient manifest's failure that the active manifest's
 * ingredient assertion records is acknowledged (SPEC-070) and leaves the file's state as it is; the identity in that
 * manifest is still not interpreted. Files from bin/make-ica-variants.php and bin/make-x509-identity-variants.php:
 * c2patool 0.29.1 signs a file with a broken one as its parentOf ingredient and records that failure itself.
 */

const SPEC095_667_AT = '2030-01-01T00:00:00Z';

function spec095IngredientReport(string $file, ?string $settings): VerificationReport
{
    $stream = fopen(Corpus::fixtures().'/'.$file, 'rb');
    assert($stream !== false);

    return (new Verifier)->verify(
        $stream,
        $settings === null ? null : TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures().'/'.$settings)),
        new DateTimeImmutable(SPEC095_667_AT),
    );
}

/** @return list<string> the codes at the identity's URL in the manifest that is not the active one */
function spec095IngredientIdentityCodes(VerificationReport $report): array
{
    $active = $report->store?->active->label;
    $codes = [];
    foreach ($report->result->statuses as $status) {
        if (str_ends_with($status->url, '/c2pa.assertions/cawg.identity') && ! str_starts_with($status->url, "self#jumbf=/c2pa/{$active}/")) {
            $codes[] = $status->code->value;
        }
    }

    return $codes;
}

it('AC11 (amendment 23): an identity in an ingredient manifest whose failure is acknowledged is not interpreted', function (string $file, string $settings, string $fault, string $success): void {
    $report = spec095IngredientReport($file, $settings);
    $active = $report->store?->active->label;
    $acknowledged = array_values(array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => $s->acknowledged && $s->code->value === $fault && ! str_starts_with($s->url, "self#jumbf=/c2pa/{$active}/")));
    $identities = $report->identities();

    expect($acknowledged)->toHaveCount(1)
        ->and($report->result->state->value)->toBe('Trusted')
        ->and(spec095IngredientIdentityCodes($report))->not->toContain($success)
        ->and(count($identities))->toBe(1)
        ->and($identities[0]->manifest)->not->toBe($active)
        ->and($identities[0]->state->value)->toBe('Invalid');
})->with([
    'ICA, its claim signature broken' => ['ica/ica-ingredient-failed-signature.png', 'ica/ica-listed.settings.json', 'claimSignature.mismatch', 'cawg.ica.credential_valid'],
    'ICA, an assertion it references changed' => ['ica/ica-ingredient-changed-reference.png', 'ica/ica-listed.settings.json', 'assertion.hashedURI.mismatch', 'cawg.ica.credential_valid'],
    'X.509, its claim signature broken' => ['x509/x509-ingredient-failed-signature.png', 'x509/x509-cawg.settings.json', 'claimSignature.mismatch', 'cawg.identity.trusted'],
    'X.509, an assertion it references changed' => ['x509/x509-ingredient-changed-reference.png', 'x509/x509-cawg.settings.json', 'assertion.hashedURI.mismatch', 'cawg.identity.trusted'],
])->group('SPEC-095', 'SPEC-096');

it('AC11 (amendment 23): an identity in a sound ingredient manifest is interpreted, as before', function (string $file, ?string $settings, string $success, string $state): void {
    $report = spec095IngredientReport($file, $settings);
    $identities = $report->identities();

    expect(spec095IngredientIdentityCodes($report))->toContain($success)
        ->and(count($identities))->toBe(1)
        ->and($identities[0]->state->value)->toBe($state);
})->with([
    'ICA, listed' => ['ica/ica-update-ingredient.png', 'ica/ica-listed.settings.json', 'cawg.ica.credential_valid', 'Trusted'],
    'X.509, trusted' => ['x509/x509-ingredient.png', 'x509/x509-cawg.settings.json', 'cawg.identity.trusted', 'Trusted'],
    'X.509, its certificate untrusted' => ['x509/x509-ingredient.png', 'x509/x509-none.settings.json', 'cawg.identity.well-formed', 'Valid'],
])->group('SPEC-095', 'SPEC-096');

it('AC11 (amendment 23): an ingredient manifest whose signer is only untrusted has not failed', function (): void {
    $report = spec095IngredientReport('ica/ica-update-ingredient.png', null);
    $untrusted = array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => $s->code === StatusCode::SigningCredentialUntrusted);

    expect($untrusted)->not->toBe([])
        ->and(spec095IngredientIdentityCodes($report))->toBe(['cawg.ica.untrusted_issuer', 'cawg.identity.well-formed'])
        ->and($report->identities()[0]->state->value ?? null)->toBe('Valid');
})->group('SPEC-095');

it('AC11 (amendment 23): a sound ingredient\'s identity in a file that is Invalid is not interpreted', function (): void {
    $report = spec095IngredientReport('ica/ica-ingredient-pixel.png', 'ica/ica-listed.settings.json');

    expect($report->result->state->value)->toBe('Invalid')
        ->and(spec095IngredientIdentityCodes($report))->not->toContain('cawg.ica.credential_valid')
        ->and(array_map(static fn ($i): string => $i->state->value, $report->identities()))->toBe(['Invalid']);
})->group('SPEC-095');

it('AC11 (amendment 23): an acknowledged failure of another manifest leaves the active manifest\'s identity interpreted', function (): void {
    $report = spec095IngredientReport('ica/ica-active-beside-failed.png', 'ica/ica-listed.settings.json');
    $active = $report->store?->active->label;
    $acknowledged = array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => $s->acknowledged && $s->code === StatusCode::ClaimSignatureMismatch);
    $codes = array_map(static fn (ValidationStatus $s): string => $s->code->value, array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => $s->url === "self#jumbf=/c2pa/{$active}/c2pa.assertions/cawg.identity"));

    expect($acknowledged)->toHaveCount(1)
        ->and($codes)->toContain('cawg.ica.credential_valid')
        ->and(array_map(static fn ($i): string => ($i->manifest === $active ? 'active' : 'ingredient').' '.$i->state->value, $report->identities()))->toBe(['active Trusted', 'ingredient Invalid']);
})->group('SPEC-095');

it('AC11 (amendment 32): an identity that references an assertion of a manifest whose failure is acknowledged is not interpreted', function (string $settings): void {
    $report = spec095IngredientReport('ica/ica-ingredient-acknowledged.png', $settings);
    $active = $report->store?->active->label;
    $acknowledged = array_values(array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => $s->acknowledged && $s->code === StatusCode::AssertionHashedUriMismatch && ! str_starts_with($s->url, "self#jumbf=/c2pa/{$active}/")));
    $codes = array_map(static fn (ValidationStatus $s): string => $s->code->value, array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => $s->url === "self#jumbf=/c2pa/{$active}/c2pa.assertions/cawg.identity"));

    expect($acknowledged)->toHaveCount(1)
        ->and($codes)->not->toContain('cawg.ica.credential_valid')
        ->and($codes)->not->toContain('cawg.identity.trusted')
        ->and($codes)->not->toContain('cawg.identity.well-formed')
        ->and(array_map(static fn ($i): string => $i->state->value, $report->identities()))->toBe(['Invalid']);
})->with(['ica/ica-listed.settings.json', 'ica/ica-unlisted.settings.json'])->group('SPEC-095');
