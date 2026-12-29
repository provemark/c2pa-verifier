<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Report\StatusCode;
use Provemark\C2paVerifier\Report\ValidationState;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\VerificationReport;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-066 amendment 5 (step 705): a CA of a claim signer's path is read against the store's certificate-status
 * responses too (C2PA 2.4 §15.9: "the validator shall use those OCSP response(s)"), for the active manifest's signer
 * and an ingredient manifest's. The probes are bin/make-revocation-ca-store-variants.php's: root ← intermediate ←
 * signers P and U, a c2pa.certificate-status assertion in U's manifest about the intermediate.
 */

function caStoreReport(string $name): VerificationReport
{
    $dir = Corpus::fixtures().'/revocation-ca-store';
    $stream = fopen("{$dir}/{$name}.png", 'rb');
    assert($stream !== false);

    return (new Verifier)->verify($stream, TrustSettings::fromJson((string) file_get_contents("{$dir}/throw-away-root.settings.json")));
}

/** @return list<string> the signing credential's trust code of each manifest, in the report's order */
function caStoreTrust(VerificationReport $report): array
{
    $codes = [];
    foreach ($report->result->statuses as $status) {
        if (in_array($status->code, [StatusCode::SigningCredentialTrusted, StatusCode::SigningCredentialUntrusted], true)) {
            $codes[] = $status->code->value;
        }
    }

    return $codes;
}

it('amendment 5: an intermediate revoked in a certificate-status assertion leaves both signers under it untrusted', function (): void {
    $report = caStoreReport('ca-store-revoked');
    $untrusted = array_values(array_filter($report->result->statuses, static fn ($s): bool => $s->code === StatusCode::SigningCredentialUntrusted));

    expect($report->result->state)->toBe(ValidationState::Valid)
        ->and(caStoreTrust($report))->toBe(['signingCredential.untrusted', 'signingCredential.untrusted'])
        ->and($untrusted[0]->explanation)->toContain('Throw-away Intermediate (CA in the store) was revoked')
        ->and($untrusted[0]->explanation)->toContain('c2pa.certificate-status');
})->group('SPEC-066');

it('amendment 5: the signer\'s own assertion about its intermediate counts too', function (): void {
    $report = caStoreReport('ca-store-own');

    expect($report->result->state)->toBe(ValidationState::Valid)
        ->and(caStoreTrust($report))->toBe(['signingCredential.untrusted']);
})->group('SPEC-066');

it('amendment 5: a good response about the intermediate changes nothing', function (): void {
    $report = caStoreReport('ca-store-good');

    expect($report->result->state)->toBe(ValidationState::Trusted)
        ->and(caStoreTrust($report))->toBe(['signingCredential.trusted', 'signingCredential.trusted']);
})->group('SPEC-066');

it('amendment 5: c2patool 0.29.1 says Trusted on every probe, as it uses no certificate-status assertion by default', function (string $name): void {
    $json = json_decode((string) file_get_contents(Corpus::fixtures()."/c2patool/revocation-ca-store/{$name}--0.29.1.json"), true);

    expect(is_array($json) ? $json['validation_state'] ?? null : null)->toBe('Trusted');
})->with(['ca-store-parent', 'ca-store-revoked', 'ca-store-good', 'ca-store-own'])->group('SPEC-066');
