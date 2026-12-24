<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cawg\X509IdentityCheck;
use Provemark\C2paVerifier\Report\StatusCode;
use Provemark\C2paVerifier\Report\ValidationState;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\VerificationReport;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-096 AC7 (step 648): the identity's own time stamp (CAWG Identity Assertion 1.4 §8.2.2.2). One token in a
 * sigTst2 header, over the identity's signature, from a trusted TSA: cawg.x509.time_stamp.trusted and .validated,
 * and its time is the one the certificates are judged at. Anything else is informational and the time stamp is
 * ignored: two tokens or a v1 sigTst (.malformed), another imprint (.mismatch), a TSA without trust (.untrusted).
 * Files made at run time by bin/make-x509-identity-variants.php (the token put in afterwards: c2patool 0.29.1
 * writes none); c2patool 0.29.1's answers under tests/Fixtures/c2patool/x509/.
 */

/** A validation time inside every certificate's validity but the short-lived actor's, which ended at generation */
const SPEC096_TST_AT = '2027-06-01T00:00:00Z';

function spec096TstReport(string $file, ?string $settings): VerificationReport
{
    $stream = fopen(Corpus::fixtures().'/x509/'.$file, 'rb');
    assert($stream !== false);

    return (new Verifier)->verify(
        $stream,
        $settings === null ? null : TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures()."/x509/x509-{$settings}.settings.json")),
        new DateTimeImmutable(SPEC096_TST_AT),
    );
}

/** @return list<string> the identity's codes (cawg.*, general.error), sorted */
function spec096TstCodes(VerificationReport $report): array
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

function spec096TstExplanation(VerificationReport $report, StatusCode $code): string
{
    foreach ($report->result->statuses as $status) {
        if ($status->code === $code) {
            return (string) $status->explanation;
        }
    }
    throw new RuntimeException("no {$code->value}");
}

it('AC7: a sound sigTst2 from a trusted TSA is trusted and validated; the certificates are judged at its time, as c2patool', function (): void {
    $report = spec096TstReport('x509-tst.png', 'cawg-tsa');

    expect(spec096TstCodes($report))->toBe([
        'cawg.identity.trusted',
        'cawg.x509.credential.trusted',
        'cawg.x509.signature.validated',
        'cawg.x509.time_stamp.trusted',
        'cawg.x509.time_stamp.validated',
    ])->and($report->result->state)->toBe(ValidationState::Trusted)
        ->and(spec096TstStatusUrl($report, StatusCode::CawgX509TimeStampTrusted))->toEndWith('/c2pa.assertions/cawg.identity');
})->group('SPEC-096');

it('AC7: the time stamp keeps a certificate that has since ended valid; without trust in the TSA it does not', function (): void {
    $stamped = spec096TstReport('x509-tst-short.png', 'cawg-tsa');
    $ignored = spec096TstReport('x509-tst-short.png', 'cawg');

    expect(spec096TstCodes($stamped))->toBe([
        'cawg.identity.trusted',
        'cawg.x509.credential.trusted',
        'cawg.x509.signature.validated',
        'cawg.x509.time_stamp.trusted',
        'cawg.x509.time_stamp.validated',
    ])->and($stamped->result->state)->toBe(ValidationState::Trusted)
        ->and(spec096TstCodes($ignored))->toContain('cawg.x509.time_stamp.untrusted')
        ->and(spec096TstCodes($ignored))->toContain('cawg.x509.signature.outside_validity')
        ->and(array_intersect(spec096TstCodes($ignored), ['cawg.identity.trusted', 'cawg.identity.well-formed']))->toBe([])
        ->and($ignored->result->state)->toBe(ValidationState::Invalid);
})->group('SPEC-096');

it('AC7: a TSA without trust is cawg.x509.time_stamp.untrusted, informational: the time stamp ignored, the file as before', function (?string $settings, ValidationState $state): void {
    $report = spec096TstReport('x509-tst.png', $settings);
    $codes = spec096TstCodes($report);

    expect($codes)->toContain('cawg.x509.time_stamp.untrusted')
        ->and($codes)->not->toContain('cawg.x509.time_stamp.trusted')
        // validated only beside trusted, for a time stamp that counts (§8.2.2.2.2); c2patool gives untrusted alone
        ->and($codes)->not->toContain('cawg.x509.time_stamp.validated')
        ->and($codes)->toContain('cawg.x509.signature.inside_validity')
        ->and(StatusCode::CawgX509TimeStampUntrusted->isFailure())->toBeFalse()
        ->and($report->result->state)->toBe($state);
})->with([
    ['cawg', ValidationState::Trusted],
    ['none', ValidationState::Valid],
    [null, ValidationState::Valid],
])->group('SPEC-096');

it('AC7: with verify_trust off no TSA is trusted: the time stamp is untrusted and ignored, never silent', function (): void {
    $json = json_decode((string) file_get_contents(Corpus::fixtures().'/x509/x509-cawg-tsa.settings.json'), true);
    assert(is_array($json));
    $json['verify'] = ['verify_trust' => false];
    $stream = fopen(Corpus::fixtures().'/x509/x509-tst.png', 'rb');
    assert($stream !== false);
    $report = (new Verifier)->verify($stream, TrustSettings::fromJson((string) json_encode($json)), new DateTimeImmutable(SPEC096_TST_AT));

    expect(spec096TstCodes($report))->toContain('cawg.x509.time_stamp.untrusted')
        ->and(spec096TstCodes($report))->toContain('cawg.x509.signature.inside_validity')
        ->and(spec096TstExplanation($report, StatusCode::CawgX509TimeStampUntrusted))->toContain('not verified');
})->group('SPEC-096');

it('AC7: two tokens, a v1 sigTst and another imprint are informational, each named; the time stamp ignored, as c2patool', function (string $file, StatusCode $code, string $named): void {
    $report = spec096TstReport($file, 'cawg-tsa');

    expect(spec096TstCodes($report))->toBe([
        'cawg.identity.trusted',
        'cawg.x509.credential.trusted',
        'cawg.x509.signature.inside_validity',
        'cawg.x509.signature.validated',
        $code->value,
    ])->and(spec096TstExplanation($report, $code))->toContain($named)
        ->and($report->result->state)->toBe(ValidationState::Trusted);
})->with([
    ['x509-tst-two.png', StatusCode::CawgX509TimeStampMalformed, '2 tokens'],
    ['x509-tst-v1.png', StatusCode::CawgX509TimeStampMalformed, 'sigTst'],
    ['x509-tst-imprint.png', StatusCode::CawgX509TimeStampMismatch, 'imprint'],
])->group('SPEC-096');

it('the refusal is lifted for an identity with its own time stamp; it stays for revocation values (rVals), a later step', function (): void {
    foreach (['x509-tst.png', 'x509-tst-two.png', 'x509-tst-v1.png', 'x509-tst-imprint.png'] as $file) {
        expect(spec096TstCodes(spec096TstReport($file, 'cawg-tsa')))->not->toContain('general.error');
    }
    $pem = (string) file_get_contents(Corpus::fixtures().'/x509/x509-cawg-root.pem');
    $der = (string) base64_decode((string) preg_replace('/-----[^-]+-----|\s/', '', $pem));
    $protected = "\xa2\x01\x26\x18\x21\x59".pack('n', strlen($der)).$der;
    $cose = static fn (string $unprotected): string => "\xd2\x84\x59".pack('n', strlen($protected)).$protected.$unprotected."\xf6\x41\x00";

    expect(X509IdentityCheck::unvalidated($cose("\xa1\x67sigTst2\xa0")))->toBeNull()
        ->and(X509IdentityCheck::unvalidated($cose("\xa1\x66sigTst\xa0")))->toBeNull()
        ->and(X509IdentityCheck::unvalidated($cose("\xa1\x65rVals\xa0")))->toContain('rVals');
})->group('SPEC-096');

function spec096TstStatusUrl(VerificationReport $report, StatusCode $code): string
{
    foreach ($report->result->statuses as $status) {
        if ($status->code === $code) {
            return $status->url;
        }
    }
    throw new RuntimeException("no {$code->value}");
}
