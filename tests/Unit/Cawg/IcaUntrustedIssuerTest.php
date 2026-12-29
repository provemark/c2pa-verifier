<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-095 amendment 37 (step 689): CAWG 1.4 §8.1.5.2.3, "If the issuer is not verifiably trusted, the validator
 * MUST issue" cawg.ica.untrusted_issuer. An issuer that is not a DID, or one of a method this verifier does not
 * resolve, cannot be verified at all: untrusted_issuer beside invalid_issuer or did_unsupported_method, also when
 * the caller lists it.
 */

/** @return list<string> the cawg.ica.* codes of $file under $settings */
function spec095UntrustedCodes(string $file, ?TrustSettings $settings): array
{
    $stream = fopen(Corpus::fixtures().'/cawg-identity/claim_aggregation/ica_validation/'.$file, 'rb');
    assert($stream !== false);
    $report = (new Verifier)->verify($stream, $settings, new DateTimeImmutable('2025-12-19T12:00:00Z'));

    return array_values(array_map(static fn (ValidationStatus $s): string => $s->code->value, array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => str_starts_with($s->code->value, 'cawg.ica.'))));
}

it('amendment 37: an issuer that cannot be verified is untrusted, beside why', function (string $file, string $why): void {
    expect(spec095UntrustedCodes($file, null))->toContain($why)->toContain('cawg.ica.untrusted_issuer');
})->with([
    'not a DID' => ['invalid_issuer_did.jpg', 'cawg.ica.invalid_issuer'],
    'an unsupported method' => ['unsupported_did_method.jpg', 'cawg.ica.did_unsupported_method'],
])->group('SPEC-095');
