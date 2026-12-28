<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cawg\IdentityEnvelopeCheck;
use Provemark\C2paVerifier\Manifest\Manifest;
use Provemark\C2paVerifier\Manifest\ManifestGraph;
use Provemark\C2paVerifier\Report\StatusCode;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\VerificationReport;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-095 AC21 (amendment 19, step 657): an identity assertion that references an assertion of a manifest reached
 * through its own manifest's ingredients (CAWG Identity Assertion 1.4 §5.1.1, §7.1; C2PA 2.4 §18.16) is no longer
 * refused; the reference must be listed so in that manifest's claim. Run-time files by bin/make-ica-variants.php:
 * the active manifest has a parentOf ingredient M, which has one, G. c2patool 0.29.1's answers under
 * tests/Fixtures/c2patool/ica/.
 */

/** Inside every certificate's validity, and a day or more after any file's making */
const SPEC095_IG_AT = '2030-01-01T00:00:00Z';

function spec095IgReport(string $file): VerificationReport
{
    $stream = fopen(Corpus::fixtures().'/ica/'.$file, 'rb');
    assert($stream !== false);

    return (new Verifier)->verify(
        $stream,
        TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures().'/ica/ica-listed.settings.json')),
        new DateTimeImmutable(SPEC095_IG_AT),
    );
}

/** @return list<string> each cawg.* code and general.error, sorted */
function spec095IgCodes(VerificationReport $report): array
{
    $codes = [];
    foreach ($report->result->statuses as $status) {
        if (str_starts_with($status->code->value, 'cawg.') || $status->code === StatusCode::GeneralError) {
            $codes[] = $status->code->value;
        }
    }
    sort($codes);

    return $codes;
}

function spec095IgOracle(string $file): string
{
    return (string) file_get_contents(Corpus::fixtures()."/c2patool/ica/{$file}--ica-listed--0.29.1.json");
}

/**
 * The envelope check of ica-ingredient.png's identity with $reachable as the manifests its ingredients reach.
 *
 * @param  list<Manifest>|null  $reachable  null: those the graph reaches
 * @return list<string>
 */
function spec095IgEnvelope(?array $reachable): array
{
    $store = Corpus::manifestStore('ica/ica-ingredient.png') ?? throw new RuntimeException('no store');
    $active = $store->active;
    $reachable ??= array_values(array_filter(array_map(static fn (string $label): ?Manifest => $store->manifests[$label] ?? null, ManifestGraph::fromStore($store)->below($active->label))));

    return array_map(static fn (ValidationStatus $s): string => $s->code->value, (new IdentityEnvelopeCheck)->check($active, 'cawg.identity', $active->assertions['cawg.identity']->data, $reachable));
}

it('AC21: a reference to the ingredient\'s assertion, and to its ingredient\'s, as their claims list them, is not refused; the file Trusted', function (string $file): void {
    $report = spec095IgReport($file);

    expect($report->result->state->value)->toBe('Trusted')
        ->and(spec095IgCodes($report))->toBe(['cawg.ica.credential_valid', 'cawg.identity.trusted']);
    // c2patool 0.29.1 looks in the identity's own claim only: assertion.mismatch, the file Valid (SPEC-095 amendment 19)
    expect(spec095IgOracle($file))->toContain('referenced assertion not in claim')->toContain('"validation_state": "Valid"');
})->with(['the ingredient M' => ['ica-ingredient.png'], 'the ingredient of M, G' => ['ica-ingredient-deep.png']])->group('SPEC-095');

it('AC21: a reference into the ingredient with another hash, or into a manifest the store does not hold, is assertion.mismatch', function (string $file): void {
    $report = spec095IgReport($file);
    $explanation = implode(' ', array_map(static fn (ValidationStatus $s): string => $s->explanation, array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => $s->code === StatusCode::CawgIdentityAssertionMismatch)));

    expect($report->result->state->value)->toBe('Invalid')
        // the envelope failed, so credential_valid is withheld (SPEC-095 amendment 1, as in every envelope failure)
        ->and(spec095IgCodes($report))->toBe(['cawg.identity.assertion.mismatch'])
        ->and($explanation)->toContain('c2pa.actions.v2');
    expect(spec095IgOracle($file))->toContain('cawg.identity.assertion.mismatch');
})->with(['another hash' => ['ica-ingredient-hash.png'], 'a manifest not in the store' => ['ica-ingredient-absent.png']])->group('SPEC-095');

it('AC21: only a manifest reached through the ingredients counts; the same store without it reached is a mismatch', function (): void {
    expect(spec095IgEnvelope(null))->toBe([])
        ->and(spec095IgEnvelope([]))->toBe(['cawg.identity.assertion.mismatch']);
})->group('SPEC-095');
