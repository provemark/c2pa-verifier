<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cawg\X509IdentityCheck;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\VerificationReport;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-096 amendment 10 (step 677): an X.509 identity in a C2PA manifest whose validation failed (CAWG 1.4 §7.1,
 * §9.4.6; SPEC-095 amendment 23) gets no success code: not signature.validated, credential.trusted or
 * inside_validity, as an ICA there gets none. Its failures still stand, so a fault is never hidden.
 */

function spec096FailedReport(string $file): VerificationReport
{
    $stream = fopen(Corpus::fixtures().'/x509/'.$file, 'rb');
    assert($stream !== false);

    return (new Verifier)->verify($stream, TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures().'/x509/x509-cawg.settings.json')), new DateTimeImmutable('2030-01-01T00:00:00Z'));
}

/** @return list<ValidationStatus> */
function spec096FailedStatuses(VerificationReport $report): array
{
    return array_values(array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => str_starts_with($s->code->value, 'cawg.')));
}

it('AC10 (amendment 10): in a manifest that failed, an X.509 identity has no success code', function (string $file): void {
    $statuses = spec096FailedStatuses(spec096FailedReport($file));

    expect(array_filter($statuses, static fn (ValidationStatus $s): bool => $s->code->isSuccess()))->toBe([])
        ->and(array_map(static fn (ValidationStatus $s): string => $s->code->value, $statuses))->toContain('cawg.x509.ocsp.skipped');
})->with(['x509-es256-pixel.png', 'x509-ingredient-failed-signature.png', 'x509-ingredient-changed-reference.png'])->group('SPEC-096');

it('AC10 (amendment 10): in a sound manifest the same identity keeps its success codes (the control)', function (): void {
    $codes = array_map(static fn (ValidationStatus $s): string => $s->code->value, spec096FailedStatuses(spec096FailedReport('x509-ingredient.png')));

    expect($codes)->toContain('cawg.x509.signature.validated')
        ->and($codes)->toContain('cawg.x509.credential.trusted')
        ->and($codes)->toContain('cawg.identity.trusted');
})->group('SPEC-096');

it('AC10 (amendment 10): a failure of the identity itself still stands in a manifest that failed', function (): void {
    $codes = array_map(static fn (ValidationStatus $s): string => $s->code->value, (new X509IdentityCheck)->check(
        'self#jumbf=/c2pa/urn:c2pa:m/c2pa.assertions/cawg.identity', 'cawg.identity', "\xa0", "\x84\x40\xa0\xf6\x40", null, null, null, false, true,
    ));

    expect(array_filter($codes, static fn (string $c): bool => str_starts_with($c, 'cawg.')))->not->toBe([]);
})->group('SPEC-096');
