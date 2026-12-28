<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Report\StatusCode;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\VerificationReport;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-095 AC22 (amendment 20, step 658): an identity assertion must reference the specific hard binding of
 * C2PA 2.4 §15.12, applied to its own manifest, and no other (CAWG Identity Assertion 1.4 §5.1.1, §7.1). Run-time
 * files by bin/make-ica-variants.php; c2patool 0.29.1's answers under tests/Fixtures/c2patool/ica/.
 */

/** Inside every certificate's validity, and a day or more after any file's making */
const SPEC095_HB_AT = '2030-01-01T00:00:00Z';

function spec095HbReport(string $file): VerificationReport
{
    $stream = fopen(Corpus::fixtures().'/ica/'.$file, 'rb');
    assert($stream !== false);

    return (new Verifier)->verify(
        $stream,
        TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures().'/ica/ica-listed.settings.json')),
        new DateTimeImmutable(SPEC095_HB_AT),
    );
}

/** @return list<string> each cawg.* code and general.error, sorted */
function spec095HbCodes(VerificationReport $report): array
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

function spec095HbOracle(string $file): string
{
    return (string) file_get_contents(Corpus::fixtures()."/c2patool/ica/{$file}--ica-listed--0.29.1.json");
}

it('AC22: an update manifest\'s identity referencing its parent\'s hard binding is bound to the asset; the file Trusted', function (): void {
    $report = spec095HbReport('ica-update.png');

    expect(spec095HbCodes($report))->toBe(['cawg.ica.credential_valid', 'cawg.identity.trusted'])
        ->and($report->result->state->value)->toBe('Trusted');
    // c2patool 0.29.1 looks in the identity's own claim only: assertion.mismatch (amendment 19), never hard_binding_*
    expect(spec095HbOracle('ica-update.png'))->toContain('referenced assertion not in claim')
        ->and(str_contains(spec095HbOracle('ica-update.png'), 'hard_binding'))->toBeFalse();
})->group('SPEC-095');

it('AC22: the ingredient\'s hard binding alone, or beside the manifest\'s own, is hard_binding_incorrect; the file Invalid', function (string $file): void {
    $report = spec095HbReport($file);
    $incorrect = array_values(array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => $s->code === StatusCode::CawgIdentityHardBindingIncorrect));

    expect(spec095HbCodes($report))->toBe(['cawg.identity.hard_binding_incorrect'])
        ->and($report->result->state->value)->toBe('Invalid')
        ->and($incorrect[0]->url)->toEndWith('/c2pa.assertions/cawg.identity')
        ->and($incorrect[0]->explanation)->toContain('c2pa.hash.data');
    // c2pa-rs never names it (SPEC-095 amendment 20)
    expect(str_contains(spec095HbOracle($file), 'hard_binding_incorrect'))->toBeFalse()
        ->and(spec095HbOracle($file))->toContain('"validation_state": "Valid"');
})->with(['only the ingredient\'s' => ['ica-binding-ingredient.png'], 'its own and the ingredient\'s' => ['ica-binding-both.png']])->group('SPEC-095');

it('AC22: an update manifest\'s identity referencing no hard binding is hard_binding_missing, as in c2patool', function (): void {
    $report = spec095HbReport('ica-update-none.png');

    expect(spec095HbCodes($report))->toBe(['cawg.identity.hard_binding_missing'])
        ->and($report->result->state->value)->toBe('Invalid')
        ->and(spec095HbOracle('ica-update-none.png'))->toContain('cawg.identity.hard_binding_missing');
})->group('SPEC-095');

it('AC22: an identity in an ingredient\'s update manifest has its hard binding found from that manifest, not from the active one', function (): void {
    $report = spec095HbReport('ica-update-ingredient.png');
    $store = Corpus::manifestStore('ica/ica-update-ingredient.png') ?? throw new RuntimeException('no store');
    $identity = array_values(array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => str_starts_with($s->code->value, 'cawg.')));

    expect(spec095HbCodes($report))->toBe(['cawg.ica.credential_valid', 'cawg.identity.trusted'])
        ->and($identity[0]->url)->not->toContain($store->active->label)
        ->and($report->result->state->value)->toBe('Trusted');
    expect(spec095HbOracle('ica-update-ingredient.png'))->toContain('referenced assertion not in claim');
})->group('SPEC-095');
