<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cawg\X509IdentityCheck;
use Provemark\C2paVerifier\Cbor\CborBytes;
use Provemark\C2paVerifier\Cbor\CborDecoder;
use Provemark\C2paVerifier\Report\StatusCode;
use Provemark\C2paVerifier\Report\ValidationState;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\CertificateExtensions;
use Provemark\C2paVerifier\Trust\TrustException;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\VerificationReport;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-096 AC6 and decision 4 (step 647): the interim trust model of CAWG Identity Assertion 1.4 §8.2.4.1. Until
 * 31 December 2027 23:59:59 UTC, or for an assertion a trusted time stamp places on or before that moment, a
 * certificate with id-kp-emailProtection and one of six S/MIME certificate policies is trusted under a "cawg"
 * anchor too. Files made at run time by bin/make-x509-identity-variants.php; c2patool 0.29.1's answers under
 * tests/Fixtures/c2patool/x509/.
 */

const SPEC096_INTERIM_LAST = '2027-12-31T23:59:59Z';

function spec096InterimSettings(string $name): TrustSettings
{
    return TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures()."/x509/x509-{$name}.settings.json"));
}

function spec096InterimReport(string $file, string $settings, string $at): VerificationReport
{
    $stream = fopen(Corpus::fixtures().'/x509/'.$file, 'rb');
    assert($stream !== false);

    return (new Verifier)->verify($stream, spec096InterimSettings($settings), new DateTimeImmutable($at));
}

/** @return list<string> the identity's codes (cawg.x509.*, cawg.identity.*), sorted */
function spec096InterimCodes(VerificationReport $report): array
{
    $codes = [];
    foreach ($report->result->statuses as $status) {
        if (str_starts_with($status->code->value, 'cawg.')) {
            $codes[] = $status->code->value;
        }
    }
    sort($codes);

    return $codes;
}

function spec096InterimExplanation(VerificationReport $report, StatusCode $code): string
{
    foreach ($report->result->statuses as $status) {
        if ($status->code === $code) {
            return (string) $status->explanation;
        }
    }
    throw new RuntimeException("no {$code->value}");
}

/** The identity's COSE_Sign1 as the file holds it: the byte string after the key "signature" */
function spec096InterimSignature(string $file): string
{
    $bytes = (string) file_get_contents(Corpus::fixtures().'/x509/'.$file);
    $at = strpos($bytes, "\x69signature");
    assert($at !== false);
    [$value] = (new CborDecoder)->decodePrefix(substr($bytes, $at + 10));
    assert($value instanceof CborBytes);

    return $value->bytes;
}

/** The trust status check() gives the identity of $file at $at, the manifest's trusted time being $stamped */
function spec096InterimTrust(string $file, string $at, ?string $stamped): ValidationStatus
{
    $statuses = (new X509IdentityCheck)->check(
        'self#jumbf=/c2pa/test/c2pa.assertions/cawg.identity',
        'cawg.identity',
        null,   // the signature is not the point here: its mismatch leaves the trust check as it is
        spec096InterimSignature($file),
        spec096InterimSettings('cawg'),
        (new DateTimeImmutable($at))->getTimestamp(),
        $stamped === null ? null : (new DateTimeImmutable($stamped))->getTimestamp(),
    );
    foreach ($statuses as $status) {
        if (in_array($status->code, [StatusCode::CawgX509CredentialTrusted, StatusCode::CawgX509CredentialUntrusted], true)) {
            return $status;
        }
    }
    throw new RuntimeException('no trust status');
}

it('AC6: emailProtection with an accepted S/MIME policy is trusted under a "cawg" anchor before the cut-off, as c2patool', function (string $at): void {
    $report = spec096InterimReport('x509-smime.png', 'cawg', $at);

    expect(spec096InterimCodes($report))->toBe([
        'cawg.identity.trusted',
        'cawg.x509.credential.trusted',
        'cawg.x509.ocsp.skipped',
        'cawg.x509.signature.inside_validity',
        'cawg.x509.signature.validated',
    ])->and($report->result->state)->toBe(ValidationState::Trusted)
        ->and(spec096InterimExplanation($report, StatusCode::CawgX509CredentialTrusted))->toContain('§8.2.4.1')
        ->and(spec096InterimExplanation($report, StatusCode::CawgX509CredentialTrusted))->toContain('2.23.140.1.5.3.2');
})->with(['2027-06-01T00:00:00Z', SPEC096_INTERIM_LAST])->group('SPEC-096');

it('AC6: after 31 December 2027 23:59:59 UTC without a trusted time stamp it is untrusted, the cut-off named; the file Valid', function (): void {
    $report = spec096InterimReport('x509-smime.png', 'cawg', '2028-01-01T00:00:00Z');

    expect(spec096InterimCodes($report))->toBe([
        'cawg.identity.well-formed',
        'cawg.x509.credential.untrusted',
        'cawg.x509.ocsp.skipped',
        'cawg.x509.signature.inside_validity',
        'cawg.x509.signature.validated',
    ])->and(spec096InterimExplanation($report, StatusCode::CawgX509CredentialUntrusted))->toContain(SPEC096_INTERIM_LAST)
        ->and($report->result->state)->toBe(ValidationState::Valid);
})->group('SPEC-096');

it('AC6: a Mailbox-validated policy is not one of the six: untrusted, the policy named, as c2patool', function (): void {
    $report = spec096InterimReport('x509-smime-mailbox.png', 'cawg', '2027-06-01T00:00:00Z');

    expect(spec096InterimCodes($report))->toBe([
        'cawg.identity.well-formed',
        'cawg.x509.credential.untrusted',
        'cawg.x509.ocsp.skipped',
        'cawg.x509.signature.inside_validity',
        'cawg.x509.signature.validated',
    ])->and(spec096InterimExplanation($report, StatusCode::CawgX509CredentialUntrusted))->toContain('2.23.140.1.5.1.2')
        ->and($report->result->state)->toBe(ValidationState::Valid);
})->group('SPEC-096');

it('AC6: emailProtection without any certificate policy is untrusted, and says so', function (): void {
    $report = spec096InterimReport('x509-email.png', 'cawg', '2027-06-01T00:00:00Z');

    expect(spec096InterimCodes($report))->toContain('cawg.x509.credential.untrusted')
        ->and(spec096InterimExplanation($report, StatusCode::CawgX509CredentialUntrusted))->toContain('certificatePolicies');
})->group('SPEC-096');

it('decision 4: the interim model still needs a "cawg" anchor; a C2PA anchor gives it nothing', function (string $settings): void {
    $report = spec096InterimReport('x509-smime.png', $settings, '2027-06-01T00:00:00Z');

    expect(spec096InterimCodes($report))->toContain('cawg.x509.credential.untrusted')
        ->and($report->result->state)->toBe(ValidationState::Valid);
})->with(['none', 'crossed'])->group('SPEC-096');

it('AC6: after the cut-off, a trusted time stamp on or before it keeps the interim model; one after it does not', function (): void {
    expect(spec096InterimTrust('x509-smime.png', '2028-06-01T00:00:00Z', '2027-06-01T00:00:00Z')->code)->toBe(StatusCode::CawgX509CredentialTrusted)
        ->and(spec096InterimTrust('x509-smime.png', '2028-06-01T00:00:00Z', SPEC096_INTERIM_LAST)->code)->toBe(StatusCode::CawgX509CredentialTrusted)
        ->and(spec096InterimTrust('x509-smime.png', '2028-06-01T00:00:00Z', '2028-01-01T00:00:00Z')->code)->toBe(StatusCode::CawgX509CredentialUntrusted)
        ->and(spec096InterimTrust('x509-smime.png', '2028-06-01T00:00:00Z', null)->code)->toBe(StatusCode::CawgX509CredentialUntrusted)
        // the policy is checked whatever the time
        ->and(spec096InterimTrust('x509-smime-mailbox.png', '2028-06-01T00:00:00Z', '2027-06-01T00:00:00Z')->code)->toBe(StatusCode::CawgX509CredentialUntrusted);
})->group('SPEC-096');

it('the certificate policies are read from the certificate; an empty, duplicated or unreadable extension refuses, as c2pa-rs', function (): void {
    $policy = "\x30\x0b\x30\x09\x06\x07\x67\x81\x0c\x01\x05\x03\x02";   // { { 2.23.140.1.5.3.2 } }
    $extension = static fn (string $value): array => ['oid' => '2.5.29.32', 'critical' => false, 'value' => $value];

    expect(CertificateExtensions::policiesOf([$extension($policy)]))->toBe(['2.23.140.1.5.3.2'])
        ->and(CertificateExtensions::policiesOf([['oid' => '2.5.29.15', 'critical' => true, 'value' => "\x03\x02\x07\x80"]]))->toBeNull()
        ->and(static fn () => CertificateExtensions::policiesOf([$extension("\x30\x00")]))->toThrow(TrustException::class)
        ->and(static fn () => CertificateExtensions::policiesOf([$extension($policy), $extension($policy)]))->toThrow(TrustException::class)
        ->and(static fn () => CertificateExtensions::policiesOf([$extension("\x30\x0b\x30")]))->toThrow(TrustException::class);
})->group('SPEC-096');
