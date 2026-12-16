<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\FragmentedVerifier;
use Provemark\C2paVerifier\Verifier\VerificationReport;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * Step 616: one answer to "what is a hard binding", whoever asks (SPEC-022 amendment 9, SPEC-013 amendment 28).
 * The probes are bin/make-binding-kind-variants.php's; c2patool 0.29.1's answers are recorded beside them.
 */

/** @return array{0: string, 1: list<string>} the state, and the hard binding's codes */
function step616Verify(string $name): array
{
    $stream = fopen(Corpus::fixtures()."/binding-kind/{$name}.jpg", 'rb');
    assert($stream !== false);
    $report = (new Verifier)->verify($stream, TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures().'/binding-kind/probe-root.settings.json')));
    $codes = [];
    foreach ($report->result->statuses as $status) {
        if (preg_match('/^(assertion\.(data|bmff|boxes)Hash|claim\.hardBindings)\./', $status->code->value) === 1 && ! $status->code->isInformational()) {
            $codes[] = $status->code->value;
        }
    }

    return [$report->result->state->value, $codes];
}

function step616OracleState(string $name): ?string
{
    $file = "binding-kind/{$name}--0.29.1";
    if (is_file(Corpus::fixtures()."/c2patool/{$file}.error.txt")) {
        return null;
    }
    $state = spec020Oracle("{$file}.json")['validation_state'] ?? null;

    return is_string($state) ? $state : null;
}

it('an update manifest is bound by the nearest manifest with a hard binding, of any kind', function (string $name, string $state, string $code): void {
    expect(step616Verify($name))->toBe([$state, [$code]])
        ->and(step616OracleState($name))->toBe($state);
})->with([
    // P1's own binding fails, with or without an update on top; before step 616 P0's data hash answered for the updated one
    ['box-mismatch', 'Invalid', 'assertion.boxesHash.unknownBox'],
    ['box-mismatch-updated', 'Invalid', 'assertion.boxesHash.unknownBox'],
    ['bmff-mismatch', 'Invalid', 'assertion.bmffHash.mismatch'],
    ['bmff-mismatch-updated', 'Invalid', 'assertion.bmffHash.mismatch'],
    ['instance-mismatch', 'Invalid', 'assertion.dataHash.mismatch'],
    ['instance-mismatch-updated', 'Invalid', 'assertion.dataHash.mismatch'],
    // and one that holds is found: it was claim.hardBindings.missing
    ['box-match', 'Trusted', 'assertion.boxesHash.match'],
    ['box-match-updated', 'Trusted', 'assertion.boxesHash.match'],
])->group('SPEC-022');

it('a box hash the claim only gathers is no hard binding of its own', function (): void {
    expect(step616Verify('box-gathered'))->toBe(['Invalid', ['claim.hardBindings.missing']])
        ->and(step616OracleState('box-gathered'))->toBeNull();   // "claim missing hard binding", no report
})->group('SPEC-013');

it('AC8: a list that covers the one file given decides, but never for a stream, not even one given without its fragments', function (string $name): void {
    $path = Corpus::fixtures()."/binding-kind/{$name}.jpg";
    $settings = TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures().'/binding-kind/probe-root.settings.json'));
    $alone = fopen($path, 'rb');
    $init = fopen($path, 'rb');
    assert($alone !== false && $init !== false);
    $state = static fn (VerificationReport $report): array => [$report->result->state->value, in_array('multiAssetHash', $report->result->checksPerformed, true)];

    expect($state((new Verifier)->verify($alone, $settings)))->toBe(['Trusted', true])
        ->and(step616OracleState($name))->toBe('Trusted')
        ->and($state((new FragmentedVerifier)->verify($init, [], $settings)))->toBe(['Invalid', false]);
})->with(['list-one-file', 'list-fragments'])->group('SPEC-094');
