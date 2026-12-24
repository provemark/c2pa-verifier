<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cawg\X509IdentityCheck;
use Provemark\C2paVerifier\Report\StatusCode;
use Provemark\C2paVerifier\Report\ValidationState;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\VerificationReport;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-096 AC1, AC2, AC5, AC10 and decisions 1, 5, 7 (step 646): the trust of a cawg.x509.cose identity (CAWG
 * Identity Assertion 1.4 §8.2.2.1, §8.2.4), the validity of its certificates (§8.2.2), the outcome (§7.2, §9.3.1)
 * and a manifest that failed (§9.4.6). The refusal of SPEC-095 AC8 is lifted for an X.509 identity without a
 * time stamp or revocation values of its own, which are later steps. Files made at run time by
 * bin/make-x509-identity-variants.php; c2patool 0.29.1's answers under tests/Fixtures/c2patool/x509/.
 */

function spec096TrustReport(string $path, ?string $settings): VerificationReport
{
    $stream = fopen(Corpus::fixtures().'/'.$path, 'rb');
    assert($stream !== false);

    return (new Verifier)->verify($stream, $settings === null ? null : TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures()."/x509/x509-{$settings}.settings.json")));
}

/** @return list<string> the identity's codes (cawg.x509.*, cawg.identity.* and general.error), sorted */
function spec096TrustCodes(VerificationReport $report): array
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

function spec096TrustStatus(VerificationReport $report, StatusCode $code): ValidationStatus
{
    foreach ($report->result->statuses as $status) {
        if ($status->code === $code) {
            return $status;
        }
    }
    throw new RuntimeException("no {$code->value}");
}

it('AC1: a sound identity under the "cawg" anchor is trusted, and the file Trusted', function (string $file): void {
    $report = spec096TrustReport('x509/'.$file, 'cawg');

    expect(spec096TrustCodes($report))->toBe([
        'cawg.identity.trusted',
        'cawg.x509.credential.trusted',
        'cawg.x509.signature.inside_validity',
        'cawg.x509.signature.validated',
    ])->and($report->result->state)->toBe(ValidationState::Trusted)
        ->and(spec096TrustStatus($report, StatusCode::CawgX509CredentialTrusted)->url)->toEndWith('/c2pa.assertions/cawg.identity');
})->with(['x509-es256.png', 'x509-es256.jpg', 'x509-ed25519.png'])->group('SPEC-096');

it('AC2 and decision 1: without a "cawg" anchor the identity is well-formed, credential.untrusted a failure, the file Valid', function (string $file, string $settings): void {
    $report = spec096TrustReport('x509/'.$file, $settings);

    expect(spec096TrustCodes($report))->toBe([
        'cawg.identity.well-formed',
        'cawg.x509.credential.untrusted',
        'cawg.x509.signature.inside_validity',
        'cawg.x509.signature.validated',
    ])->and(spec096TrustStatus($report, StatusCode::CawgX509CredentialUntrusted)->code->isFailure())->toBeTrue()
        ->and($report->result->state)->toBe(ValidationState::Valid);
})->with([
    ['x509-es256.png', 'none'],
    // the CAWG root among the C2PA anchors: a manifest anchor never anchors an identity (§8.2.4)
    ['x509-es256.png', 'crossed'],
    ['x509-ed25519.png', 'crossed'],
])->group('SPEC-096');

it('AC2: no settings at all is no anchor either: well-formed, the file Valid as its C2PA side', function (): void {
    $report = spec096TrustReport('x509/x509-es256.png', null);

    expect(spec096TrustCodes($report))->toContain('cawg.identity.well-formed')
        ->and(spec096TrustCodes($report))->toContain('cawg.x509.credential.untrusted')
        ->and($report->result->state)->toBe(ValidationState::Valid);
})->group('SPEC-096');

it('AC5: an EKU other than documentSigning is untrusted, and a "cawg" entry\'s trust_config does not widen it, as c2patool', function (string $settings): void {
    $report = spec096TrustReport('x509/x509-email.png', $settings);

    expect(spec096TrustCodes($report))->toBe([
        'cawg.identity.well-formed',
        'cawg.x509.credential.untrusted',
        'cawg.x509.signature.inside_validity',
        'cawg.x509.signature.validated',
    ])->and(spec096TrustStatus($report, StatusCode::CawgX509CredentialUntrusted)->explanation)->toContain('1.3.6.1.5.5.7.3.36')
        ->and($report->result->state)->toBe(ValidationState::Valid);
})->with(['cawg', 'cawg-email'])->group('SPEC-096');

it('AC5 and decision 2: a certificate that breaks the C2PA profile is credential.untrusted, the rule named', function (): void {
    $report = spec096TrustReport('x509/x509-no-aki.png', 'cawg');

    expect(spec096TrustCodes($report))->toBe([
        'cawg.identity.well-formed',
        'cawg.x509.credential.untrusted',
        'cawg.x509.signature.inside_validity',
        'cawg.x509.signature.validated',
    ])->and(spec096TrustStatus($report, StatusCode::CawgX509CredentialUntrusted)->explanation)->toContain('AuthorityKeyIdentifier')
        ->and($report->result->state)->toBe(ValidationState::Valid);
})->group('SPEC-096');

it('AC5: an expired certificate is outside_validity, a failure: no outcome, the file Invalid', function (): void {
    $report = spec096TrustReport('x509/x509-expired.png', 'cawg');
    $codes = spec096TrustCodes($report);

    expect($codes)->toContain('cawg.x509.signature.outside_validity')
        ->and($codes)->toContain('cawg.x509.signature.validated')
        ->and($codes)->not->toContain('cawg.x509.signature.inside_validity')
        ->and(array_intersect($codes, ['cawg.identity.trusted', 'cawg.identity.well-formed']))->toBe([])
        ->and(spec096TrustStatus($report, StatusCode::CawgX509SignatureOutsideValidity)->explanation)->toContain('2021-01-01')
        ->and($report->result->state)->toBe(ValidationState::Invalid);
})->group('SPEC-096');

it('decision 7: a broken signature gets no outcome, whatever the trust', function (string $file): void {
    $codes = spec096TrustCodes(spec096TrustReport('x509/'.$file, 'cawg'));

    expect($codes)->toContain('cawg.x509.signature.mismatch')
        ->and(array_intersect($codes, ['cawg.identity.trusted', 'cawg.identity.well-formed']))->toBe([]);
})->with(['x509-es256-signature.png', 'x509-es256-payload.png'])->group('SPEC-096');

it('AC10 (§9.4.6): a manifest that failed is not interpreted: the credential is read, no outcome is given', function (): void {
    $report = spec096TrustReport('x509/x509-es256-pixel.png', 'cawg');
    $codes = spec096TrustCodes($report);

    expect($codes)->toContain('cawg.x509.credential.trusted')
        ->and(array_intersect($codes, ['cawg.identity.trusted', 'cawg.identity.well-formed']))->toBe([])
        ->and($report->result->state)->toBe(ValidationState::Invalid);
})->group('SPEC-096');

it('the refusal is lifted: no general.error on a sound X.509 identity, under any settings', function (?string $settings): void {
    expect(spec096TrustCodes(spec096TrustReport('x509/x509-es256.png', $settings)))->not->toContain('general.error');
})->with(['none', 'cawg', 'crossed', null])->group('SPEC-096');

it('AC9: c2pa-rs\'s images without a fault of their own are well-formed and Valid; an envelope failure gives no outcome and Invalid', function (string $image, ValidationState $state, bool $wellFormed, bool $refused): void {
    $report = spec096TrustReport('cawg-identity/validation_method/'.$image, null);

    expect($report->result->state)->toBe($state)
        ->and(in_array('cawg.identity.well-formed', spec096TrustCodes($report), true))->toBe($wellFormed)
        ->and(in_array('general.error', spec096TrustCodes($report), true))->toBe($refused);
})->with([
    ['extra_field.jpg', ValidationState::Valid, true, false],
    ['duplicate_assertion_reference.jpg', ValidationState::Invalid, false, false],
    // a reference into another manifest stays refused (SPEC-095: references and cycles are their own step)
    ['extra_assertion_claim_v1.jpg', ValidationState::Invalid, false, true],
    ['no_hard_binding.jpg', ValidationState::Invalid, false, false],
    ['pad1_invalid.jpg', ValidationState::Invalid, false, false],
    ['pad2_invalid.jpg', ValidationState::Invalid, false, false],
    ['x509_algorithm_unsupported.jpg', ValidationState::Invalid, false, false],
])->group('SPEC-096');

it('AC9: c2pa-rs\'s own example with an X.509 identity is Valid now, well-formed, as c2patool says', function (): void {
    $report = spec096TrustReport('c2pa-rs/C_with_CAWG_data.jpg', null);

    expect($report->result->state)->toBe(ValidationState::Valid)
        ->and(spec096TrustCodes($report))->toContain('cawg.identity.well-formed')
        ->and(spec096TrustCodes($report))->not->toContain('general.error');
})->group('SPEC-096');

/** A COSE_Sign1 with ES256, the public CAWG test root as its x5chain, and $unprotected (CBOR of a map) */
function spec096TrustCose(string $unprotected): string
{
    $pem = (string) file_get_contents(Corpus::fixtures().'/x509/x509-cawg-root.pem');
    $der = (string) base64_decode((string) preg_replace('/-----[^-]+-----|\s/', '', $pem));
    $protected = "\xa2\x01\x26\x18\x21\x59".pack('n', strlen($der)).$der;   // {1: -7, 33: h'…'}

    return "\xd2\x84\x59".pack('n', strlen($protected)).$protected.$unprotected."\xf6\x41\x00";
}

it('the refusal stays for an X.509 identity with a time stamp or revocation values of its own, named', function (): void {
    expect(X509IdentityCheck::unvalidated(spec096TrustCose("\xa1\x67sigTst2\xa0")))->toContain('sigTst2')
        ->and(X509IdentityCheck::unvalidated(spec096TrustCose("\xa1\x65rVals\xa0")))->toContain('rVals')
        ->and(X509IdentityCheck::unvalidated(spec096TrustCose("\xa1\x66sigTst\xa0")))->toContain('sigTst')
        ->and(X509IdentityCheck::unvalidated(spec096TrustCose("\xa0")))->toBeNull()
        // what does not read is the signature check's to report (a mismatch, a failure), not a refusal
        ->and(X509IdentityCheck::unvalidated('not cbor'))->toBeNull();
})->group('SPEC-096');
