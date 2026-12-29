<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cawg\X509IdentityCheck;
use Provemark\C2paVerifier\Cbor\CborBytes;
use Provemark\C2paVerifier\Container\PngManifestStoreExtractor;
use Provemark\C2paVerifier\Cose\CoseSign1;
use Provemark\C2paVerifier\Jumbf\JumbfParser;
use Provemark\C2paVerifier\Manifest\ManifestStore;
use Provemark\C2paVerifier\Report\StatusCode;
use Provemark\C2paVerifier\Report\ValidationState;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\VerificationReport;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-096 AC8 (step 649): the revocation of the named actor's certificate (CAWG Identity Assertion 1.4 §8.2.2.3),
 * from OCSP responses stapled in the identity's rVals header or held by certificate-status assertions, never from
 * a responder (decision 3). With the identity's trusted time stamp: good is cawg.x509.ocsp.not_revoked, revoked
 * before it cawg.identity.credential_revoked (a failure: Invalid), unknown cawg.x509.ocsp.unknown; nothing that
 * establishes either is cawg.x509.ocsp.skipped. A CA revoked is cawg.x509.credential.untrusted, and the assertion
 * rejected. Files made at run time by bin/make-x509-identity-variants.php; c2patool 0.29.1 checks none of it.
 */

/** As X509TimeStampTest's: inside every certificate's validity and every response's */
const SPEC096_OCSP_AT = '2027-06-01T00:00:00Z';

function spec096OcspReport(string $file, string $settings): VerificationReport
{
    $stream = fopen(Corpus::fixtures().'/x509/'.$file, 'rb');
    assert($stream !== false);

    return (new Verifier)->verify(
        $stream,
        TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures()."/x509/x509-{$settings}.settings.json")),
        new DateTimeImmutable(SPEC096_OCSP_AT),
    );
}

/**
 * @param  list<ValidationStatus>  $statuses
 * @return list<string> the cawg.* codes and general.error, sorted
 */
function spec096OcspCodes(array $statuses): array
{
    $codes = [];
    foreach ($statuses as $status) {
        if (str_starts_with($status->code->value, 'cawg.') || $status->code === StatusCode::GeneralError) {
            $codes[] = $status->code->value;
        }
    }
    sort($codes);

    return $codes;
}

/** @param list<ValidationStatus> $statuses */
function spec096OcspExplanation(array $statuses, StatusCode $code): string
{
    foreach ($statuses as $status) {
        if ($status->code === $code) {
            return (string) $status->explanation;
        }
    }
    throw new RuntimeException("no {$code->value}");
}

it('gives not_revoked for a stapled good response under the identity\'s trusted time stamp', function (): void {
    $report = spec096OcspReport('x509-ocsp-good.png', 'cawg-tsa');

    expect(spec096OcspCodes($report->result->statuses))->toBe(['cawg.identity.trusted', 'cawg.x509.credential.trusted', 'cawg.x509.ocsp.not_revoked', 'cawg.x509.signature.validated', 'cawg.x509.time_stamp.trusted', 'cawg.x509.time_stamp.validated'])
        ->and($report->result->state)->toBe(ValidationState::Trusted)
        ->and(spec096OcspExplanation($report->result->statuses, StatusCode::CawgX509OcspNotRevoked))->toContain('good')->toContain('§8.2.2.3.1');
})->group('SPEC-096');

it('rejects the identity with credential_revoked for a stapled response revoked before the time stamp', function (): void {
    $report = spec096OcspReport('x509-ocsp-revoked.png', 'cawg-tsa');

    expect(spec096OcspCodes($report->result->statuses))->toBe(['cawg.identity.credential_revoked', 'cawg.x509.credential.trusted', 'cawg.x509.signature.validated', 'cawg.x509.time_stamp.trusted', 'cawg.x509.time_stamp.validated'])
        ->and($report->result->state)->toBe(ValidationState::Invalid)
        ->and(spec096OcspExplanation($report->result->statuses, StatusCode::CawgIdentityCredentialRevoked))->toContain('keyCompromise');
})->group('SPEC-096');

it('gives unknown, and skipped for the responder it does not ask, for a stapled unknown response', function (): void {
    $report = spec096OcspReport('x509-ocsp-unknown.png', 'cawg-tsa');

    expect(spec096OcspCodes($report->result->statuses))->toBe(['cawg.identity.trusted', 'cawg.x509.credential.trusted', 'cawg.x509.ocsp.skipped', 'cawg.x509.ocsp.unknown', 'cawg.x509.signature.validated', 'cawg.x509.time_stamp.trusted', 'cawg.x509.time_stamp.validated'])
        ->and($report->result->state)->toBe(ValidationState::Trusted);
})->group('SPEC-096');

it('gives skipped when nothing is stapled, saying no responder is asked', function (): void {
    $report = spec096OcspReport('x509-tst.png', 'cawg-tsa');

    expect(spec096OcspCodes($report->result->statuses))->toBe(['cawg.identity.trusted', 'cawg.x509.credential.trusted', 'cawg.x509.ocsp.skipped', 'cawg.x509.signature.validated', 'cawg.x509.time_stamp.trusted', 'cawg.x509.time_stamp.validated'])
        ->and(spec096OcspExplanation($report->result->statuses, StatusCode::CawgX509OcspSkipped))->toContain('responder');
})->group('SPEC-096');

it('does not take a good response as not_revoked without a time stamp (§8.2.2.3.1)', function (): void {
    $statuses = spec096OcspReport('x509-ocsp-nostamp.png', 'cawg')->result->statuses;

    expect(spec096OcspCodes($statuses))->toContain('cawg.x509.ocsp.skipped')->toContain('cawg.identity.trusted')->and(spec096OcspCodes($statuses))->not->toContain('cawg.x509.ocsp.not_revoked')
        ->and(spec096OcspExplanation($statuses, StatusCode::CawgX509OcspSkipped))->toContain('only under a trusted time stamp');
})->group('SPEC-096');

it('takes a revoked response without a time stamp as revoked at the validation time, failing closed', function (): void {
    $report = spec096OcspReport('x509-ocsp-revoked-nostamp.png', 'cawg');

    expect(spec096OcspCodes($report->result->statuses))->toContain('cawg.identity.credential_revoked')->and(spec096OcspCodes($report->result->statuses))->not->toContain('cawg.identity.trusted')->and(spec096OcspCodes($report->result->statuses))->not->toContain('cawg.identity.well-formed')
        ->and($report->result->state)->toBe(ValidationState::Invalid);
})->group('SPEC-096');

it('rejects the identity when a stapled response revokes a CA of its chain: revoked, and Invalid as for a revoked leaf (amendment 11)', function (): void {
    $report = spec096OcspReport('x509-ocsp-ca.png', 'cawg');
    $statuses = $report->result->statuses;

    expect(spec096OcspCodes($statuses))->toBe(['cawg.identity.credential_revoked', 'cawg.x509.credential.untrusted', 'cawg.x509.ocsp.skipped', 'cawg.x509.signature.inside_validity', 'cawg.x509.signature.validated'])
        ->and(spec096OcspExplanation($statuses, StatusCode::CawgX509CredentialUntrusted))->toContain('revoked')
        ->and(spec096OcspExplanation($statuses, StatusCode::CawgIdentityCredentialRevoked))->toContain('Throw-away Intermediate')
        ->and($report->result->state)->toBe(ValidationState::Invalid)
        ->and(array_map(static fn ($i): string => $i->state->value, $report->identities()))->toBe(['Invalid']);
})->group('SPEC-096');

it('reads a response from a certificate-status assertion as a stapled one', function (): void {
    $stream = fopen(Corpus::fixtures().'/x509/x509-tst.png', 'rb');
    assert($stream !== false);
    $extracted = (new PngManifestStoreExtractor)->extract($stream);
    assert($extracted !== null);
    $manifest = ManifestStore::fromTree((new JumbfParser)->parse($extracted->bytes))->active;
    $boxes = $manifest->assertions['cawg.identity']->box->contentBoxes();
    $url = sprintf('self#jumbf=/c2pa/%s/c2pa.assertions/cawg.identity', $manifest->label);
    $signature = X509IdentityCheck::signatureOf($manifest->assertions['cawg.identity']->data);
    assert($signature !== null);
    $at = (new DateTimeImmutable(SPEC096_OCSP_AT))->getTimestamp();
    $settings = TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures().'/x509/x509-cawg-tsa.settings.json'));
    $good = (string) file_get_contents(Corpus::fixtures().'/x509/x509-ocsp-good.der');

    $statuses = (new X509IdentityCheck)->check($url, 'cawg.identity', X509IdentityCheck::signerPayloadBytes($boxes[0]->data), $signature, $settings, $at, null, false, false, [[$good, 'self#jumbf=/c2pa/x/c2pa.assertions/c2pa.certificate-status']]);

    expect(spec096OcspCodes($statuses))->toContain('cawg.x509.ocsp.not_revoked')->and(spec096OcspCodes($statuses))->not->toContain('cawg.x509.ocsp.skipped')
        ->and(spec096OcspExplanation($statuses, StatusCode::CawgX509OcspNotRevoked))->toContain('c2pa.certificate-status');
})->group('SPEC-096');

it('no longer refuses an identity whose signature carries rVals', function (): void {
    $statuses = spec096OcspReport('x509-ocsp-good.png', 'cawg-tsa')->result->statuses;

    expect(spec096OcspCodes($statuses))->not->toContain(StatusCode::GeneralError->value)
        ->and(spec096OcspCodes(spec096OcspReport('x509-ocsp-good.png', 'none')->result->statuses))->toContain('cawg.identity.well-formed');
})->group('SPEC-096');

it('does not take a revocation after the time stamp as one at signing, but does without the time stamp', function (): void {
    $stamped = spec096OcspReport('x509-ocsp-later.png', 'cawg-tsa');
    $unstamped = spec096OcspReport('x509-ocsp-later.png', 'cawg');

    expect(spec096OcspCodes($stamped->result->statuses))->toContain('cawg.x509.ocsp.skipped')->toContain('cawg.identity.trusted')->and(spec096OcspCodes($stamped->result->statuses))->not->toContain('cawg.identity.credential_revoked')
        ->and(spec096OcspExplanation($stamped->result->statuses, StatusCode::CawgX509OcspSkipped))->toContain('after the trusted time stamp')
        ->and(spec096OcspCodes($unstamped->result->statuses))->toContain('cawg.identity.credential_revoked')
        ->and($stamped->result->state)->toBe(ValidationState::Trusted)
        ->and($unstamped->result->state)->toBe(ValidationState::Invalid);
})->group('SPEC-096');

it('takes removeFromCRL as a reinstatement, not a revocation', function (): void {
    $statuses = spec096OcspReport('x509-ocsp-removed.png', 'cawg-tsa')->result->statuses;

    expect(spec096OcspCodes($statuses))->toContain('cawg.x509.ocsp.not_revoked')->toContain('cawg.identity.trusted')
        ->and(spec096OcspExplanation($statuses, StatusCode::CawgX509OcspNotRevoked))->toContain('removeFromCRL');
})->group('SPEC-096');

it('does not take a good response as not_revoked at a validation time before its thisUpdate', function (): void {
    $stream = fopen(Corpus::fixtures().'/x509/x509-ocsp-good.png', 'rb');
    assert($stream !== false);
    $report = (new Verifier)->verify($stream, TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures().'/x509/x509-cawg-tsa.settings.json')), new DateTimeImmutable('2026-01-01T00:00:00Z'));

    expect(spec096OcspCodes($report->result->statuses))->toContain('cawg.x509.ocsp.skipped')->and(spec096OcspCodes($report->result->statuses))->not->toContain('cawg.x509.ocsp.not_revoked')
        ->and(spec096OcspExplanation($report->result->statuses, StatusCode::CawgX509OcspSkipped))->toContain('not current');
})->group('SPEC-096');

it('rejects the identity when a certificate-status assertion holds the response revoking a CA of its chain (amendment 13, CAWG 1.4 §8.2.2.3)', function (): void {
    $read = static function (string $file): array {
        $stream = fopen(Corpus::fixtures().'/x509/'.$file, 'rb');
        assert($stream !== false);
        $extracted = (new PngManifestStoreExtractor)->extract($stream);
        assert($extracted !== null);
        $manifest = ManifestStore::fromTree((new JumbfParser)->parse($extracted->bytes))->active;
        $signature = X509IdentityCheck::signatureOf($manifest->assertions['cawg.identity']->data);
        assert($signature !== null);

        return [$signature, X509IdentityCheck::signerPayloadBytes($manifest->assertions['cawg.identity']->box->contentBoxes()[0]->data)];
    };
    [$caSignature] = $read('x509-ocsp-ca.png');
    $rVals = CoseSign1::fromBytes($caSignature)->unprotected['rVals'];
    assert(is_array($rVals) && is_array($rVals['ocspVals']) && $rVals['ocspVals'][0] instanceof CborBytes);
    $caRevoked = $rVals['ocspVals'][0]->bytes;
    [$signature, $payload] = $read('x509-ocsp-nostamp.png');
    $settings = TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures().'/x509/x509-cawg.settings.json'));
    $at = (new DateTimeImmutable(SPEC096_OCSP_AT))->getTimestamp();

    $without = (new X509IdentityCheck)->check('u', 'cawg.identity', $payload, $signature, $settings, $at);
    $with = (new X509IdentityCheck)->check('u', 'cawg.identity', $payload, $signature, $settings, $at, null, false, false, [[$caRevoked, 'self#jumbf=/c2pa/x/c2pa.assertions/c2pa.certificate-status']]);

    expect(spec096OcspCodes($without))->toContain('cawg.identity.trusted')
        ->and(spec096OcspCodes($with))->toContain('cawg.identity.credential_revoked')
        ->and(spec096OcspCodes($with))->toContain('cawg.x509.credential.untrusted')
        ->and(spec096OcspCodes($with))->not->toContain('cawg.identity.trusted')
        ->and(spec096OcspExplanation($with, StatusCode::CawgIdentityCredentialRevoked))->toContain('c2pa.certificate-status');
})->group('SPEC-096');
