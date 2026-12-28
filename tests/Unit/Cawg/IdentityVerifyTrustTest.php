<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\VerificationReport;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-095 amendment 25 (step 669): verify_trust false (SPEC-014 amendment 1) turns off the judging of trust for an
 * ICA credential's issuer too, as it already did for an X.509 identity (SPEC-096 build 3): the issuer is then not
 * on any list, cawg.ica.untrusted_issuer, and nothing is Trusted. c2patool 0.29.1 applies both CAWG lists whatever
 * verify_trust says (measured: cawg.ica.credential_valid, cawg.x509.credential.trusted); a deliberate difference.
 */

function spec095NoTrustReport(string $file, string $settings, bool $verify): VerificationReport
{
    $json = json_decode((string) file_get_contents(Corpus::fixtures().'/'.$settings), true);
    assert(is_array($json));
    $json['verify'] = ['verify_trust' => $verify];
    $stream = fopen(Corpus::fixtures().'/'.$file, 'rb');
    assert($stream !== false);

    return (new Verifier)->verify($stream, TrustSettings::fromJson((string) json_encode($json)), new DateTimeImmutable('2030-01-01T00:00:00Z'));
}

/** @return list<string> */
function spec095NoTrustCodes(VerificationReport $report): array
{
    return array_values(array_map(static fn (ValidationStatus $s): string => $s->code->value, array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => str_starts_with($s->code->value, 'cawg.'))));
}

it('AC2 (amendment 25): with verify_trust false a listed ICA issuer is not trusted', function (): void {
    $report = spec095NoTrustReport('ica/ica-ed25519.png', 'ica/ica-listed.settings.json', false);

    expect(spec095NoTrustCodes($report))->toContain('cawg.ica.untrusted_issuer')
        ->and(spec095NoTrustCodes($report))->not->toContain('cawg.ica.credential_valid')
        ->and(array_map(static fn ($i): string => $i->state->value, $report->identities()))->toBe(['Valid']);
})->group('SPEC-095');

it('AC2 (amendment 25): with verify_trust true the same issuer is trusted (the control)', function (): void {
    $report = spec095NoTrustReport('ica/ica-ed25519.png', 'ica/ica-listed.settings.json', true);

    expect(spec095NoTrustCodes($report))->toContain('cawg.ica.credential_valid')
        ->and(array_map(static fn ($i): string => $i->state->value, $report->identities()))->toBe(['Trusted']);
})->group('SPEC-095');

it('AC2 (amendment 25): an X.509 identity with verify_trust false stays untrusted, as before', function (): void {
    $report = spec095NoTrustReport('x509/x509-es256.png', 'x509/x509-cawg.settings.json', false);

    expect(spec095NoTrustCodes($report))->toContain('cawg.x509.credential.untrusted')
        ->and(array_map(static fn ($i): string => $i->state->value, $report->identities()))->toBe(['Valid']);
})->group('SPEC-095');
