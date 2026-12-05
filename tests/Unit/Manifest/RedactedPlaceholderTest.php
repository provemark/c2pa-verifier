<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Verifier\VerificationReport;

/*
 * SPEC-035 amendment 8: a redacted assertion kept as a placeholder, one UUID
 * content box holding the C2PA Redaction UUID and only zeros (C2PA 2.5
 * §14.10.3). Probes from bin/make-redaction-uuid-variants.php under
 * tests/Fixtures/redaction-uuid/, planted in redactions/redacted-with-action.png
 * without re-signing, verified with that fixture's throwaway root. c2patool
 * 0.29.0's answers under tests/Fixtures/c2patool/redaction-uuid/.
 */

const SPEC035A8_SETTINGS = 'redactions/probe-root.settings.json';

/** @return list<string> "code url [ingredient]", every status, sorted */
function spec035a8Statuses(VerificationReport $report): array
{
    $all = array_map(static fn (ValidationStatus $s): string => $s->code->value.' '.$s->url.' '.($s->ingredientUri ?? '-'), $report->result->statuses);
    sort($all);

    return $all;
}

/** An assertion URI of the parent: the fixture's first manifest (the store's manifests are keyed by label). */
function spec035a8ParentUri(string $assertion): string
{
    $store = Corpus::manifestStore('redactions/redacted-with-action.png');
    assert($store !== null);
    $parent = array_values($store->manifests)[0];

    return sprintf('self#jumbf=/c2pa/%s/c2pa.assertions/%s', $parent->label, $assertion);
}

/** @return list<string> the codes reported on one URL */
function spec035a8CodesOn(VerificationReport $report, string $url): array
{
    return array_values(array_map(
        static fn (ValidationStatus $s): string => $s->code->value,
        array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => $s->url === $url),
    ));
}

it('AC13: a redacted placeholder is a redaction', function (): void {
    $report = spec020Verify('redaction-uuid/zeroed.png', SPEC035A8_SETTINGS);
    $removed = spec020Verify('redactions/redacted-with-action.png', SPEC035A8_SETTINGS);
    expect(spec020Oracle('redaction-uuid/zeroed--0.29.0.json')['validation_state'])->toBe('Trusted')
        ->and($report->result->state->value)->toBe('Trusted')
        ->and(spec035a8Statuses($report))->toBe(spec035a8Statuses($removed));
})->group('SPEC-035');

it('AC14: anything else at a redacted URI stays refused', function (string $probe, string $oracleState): void {
    $report = spec020Verify("redaction-uuid/{$probe}.png", SPEC035A8_SETTINGS);
    expect(spec020Oracle("redaction-uuid/{$probe}--0.29.0.json")['validation_state'])->toBe($oracleState)
        ->and($report->result->state->value)->toBe('Invalid')
        ->and(spec035a8CodesOn($report, spec035a8ParentUri('com.example.secret')))->toContain('assertion.notRedacted');
})->with([
    'one data byte not zero' => ['non-zero', 'Invalid'],
    'another UUID, only zeros (open question 5: the 2.5 letter, stricter than c2patool)' => ['other-uuid', 'Trusted'],
])->group('SPEC-035');

it('AC15: a placeholder where nothing is redacted is an ordinary box', function (): void {
    $report = spec020Verify('redaction-uuid/not-redacted.png', SPEC035A8_SETTINGS);
    $thumbnail = spec035a8ParentUri('c2pa.thumbnail.claim');
    expect(is_file(Corpus::fixtures().'/c2patool/redaction-uuid/not-redacted--0.29.0.error.txt'))->toBeTrue()
        ->and($report->result->state->value)->toBe('Invalid')
        ->and(spec035a8CodesOn($report, $thumbnail))->toContain('assertion.hashedURI.mismatch');
})->group('SPEC-035');
