<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cawg\X509IdentityCheck;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustSettings;

/*
 * SPEC-096 amendment 18 (step 696): CAWG 1.4 §8.2.2.3 rejects an identity whose CA certificate the validator
 * determines was revoked, with or without a trust anchor. Without a "cawg" anchor, each CA of the x5chain whose
 * issuer is in the x5chain too is read against the identity's rVals and the store's certificate-status responses;
 * a verified revoked rejects it, a good proves nothing. The parts come from bin/make-x509-ca-chain.php.
 */

const SPEC096_CA_AT = 1_811_808_000;   // 2027-06-01T00:00:00Z
const SPEC096_CA_FROM = 'self#jumbf=/c2pa/urn:c2pa:x/c2pa.assertions/c2pa.certificate-status';

function spec096CaPart(string $name): string
{
    return (string) file_get_contents(Corpus::fixtures().'/x509/ca-chain/'.$name);
}

/** The identity's COSE_Sign1 with $der stapled in its unprotected rVals header. */
function spec096CaStapled(string $cose, string $der): string
{
    $bstr = static fn (string $b): string => (strlen($b) < 0x100 ? "\x58".chr(strlen($b)) : "\x59".pack('n', strlen($b))).$b;
    $at = strrpos($cose, "\xa0\xf6");
    assert($at !== false);

    return substr($cose, 0, $at)."\xa1\x65rVals\xa1\x68ocspVals\x81".$bstr($der)."\xf6".substr($cose, $at + 2);
}

function spec096CaSettings(?string $anchor): TrustSettings
{
    $settings = json_decode((string) file_get_contents(Corpus::fixtures().'/x509/x509-none.settings.json'), true, 512, JSON_THROW_ON_ERROR);
    assert(is_array($settings) && is_array($settings['trust']));
    if ($anchor !== null) {
        $settings['trust']['anchors'] = [['trust_kind' => 'cawg', 'trust_anchors' => $anchor]];
    }

    return TrustSettings::fromJson(json_encode($settings, JSON_THROW_ON_ERROR));
}

/**
 * @param  list<array{0: string, 1: string}>  $extra
 * @return list<ValidationStatus>
 */
function spec096CaCheck(string $cose, TrustSettings $settings, array $extra = []): array
{
    return (new X509IdentityCheck)->check('u', 'cawg.identity', spec096CaPart('payload.cbor'), $cose, $settings, SPEC096_CA_AT, null, false, false, $extra);
}

/** @param  list<ValidationStatus>  $statuses */
function spec096CaExplained(array $statuses, string $code): string
{
    foreach ($statuses as $status) {
        if ($status->code->value === $code) {
            return (string) $status->explanation;
        }
    }

    return '';
}

/**
 * @param  list<ValidationStatus>  $statuses
 * @return list<string>
 */
function spec096CaCodes(array $statuses): array
{
    return array_map(static fn (ValidationStatus $s): string => $s->code->value, $statuses);
}

it('amendment 18: without a "cawg" anchor, a stapled response revoking the intermediate rejects the identity', function (): void {
    $statuses = spec096CaCheck(spec096CaStapled(spec096CaPart('identity-3.cose'), spec096CaPart('ca-revoked.der')), spec096CaSettings(null));

    expect(spec096CaCodes($statuses))->toContain('cawg.identity.credential_revoked')
        ->and(spec096CaCodes($statuses))->not->toContain('cawg.identity.well-formed')
        ->and(spec096CaExplained($statuses, 'cawg.x509.credential.untrusted'))->toContain('is rejected: a CA certificate of its chain is revoked')
        ->and(spec096CaExplained($statuses, 'cawg.x509.credential.untrusted'))->toContain('Throw-away Intermediate (x509 CA chain)')
        ->and(spec096CaExplained($statuses, 'cawg.x509.credential.untrusted'))->toContain('keyCompromise')
        ->and(spec096CaExplained($statuses, 'cawg.x509.credential.untrusted'))->toContain('no "cawg" trust anchor');
})->group('SPEC-096');

it('amendment 18: and so does a store\'s certificate-status response, which the explanation names', function (): void {
    $statuses = spec096CaCheck(spec096CaPart('identity-3.cose'), spec096CaSettings(null), [[spec096CaPart('ca-revoked.der'), SPEC096_CA_FROM]]);

    expect(spec096CaCodes($statuses))->toContain('cawg.identity.credential_revoked')
        ->and(spec096CaExplained($statuses, 'cawg.x509.credential.untrusted'))->toContain('held by '.SPEC096_CA_FROM);
})->group('SPEC-096');

it('amendment 18: and so it does when a "cawg" anchor is configured that the chain does not reach', function (): void {
    $other = (string) file_get_contents(Corpus::fixtures().'/x509/x509-cawg-root.pem');
    $statuses = spec096CaCheck(spec096CaPart('identity-3.cose'), spec096CaSettings($other), [[spec096CaPart('ca-revoked.der'), SPEC096_CA_FROM]]);

    expect(spec096CaCodes($statuses))->toContain('cawg.identity.credential_revoked')
        ->and(spec096CaExplained($statuses, 'cawg.x509.credential.untrusted'))->toContain('is rejected: a CA certificate of its chain is revoked');
})->group('SPEC-096');

it('amendment 18: a good response about the intermediate proves nothing without an anchor', function (): void {
    $statuses = spec096CaCheck(spec096CaStapled(spec096CaPart('identity-3.cose'), spec096CaPart('ca-good.der')), spec096CaSettings(null));

    expect(spec096CaCodes($statuses))->toContain('cawg.identity.well-formed')
        ->and(spec096CaCodes($statuses))->not->toContain('cawg.identity.credential_revoked')
        ->and(spec096CaExplained($statuses, 'cawg.x509.credential.untrusted'))->not->toContain('rejected');
})->group('SPEC-096');

it('amendment 18: with the root left out of the x5chain the intermediate cannot be read, and the explanation says so', function (): void {
    $statuses = spec096CaCheck(spec096CaPart('identity-2.cose'), spec096CaSettings(null), [[spec096CaPart('ca-revoked.der'), SPEC096_CA_FROM]]);

    expect(spec096CaCodes($statuses))->toContain('cawg.identity.well-formed')
        ->and(spec096CaCodes($statuses))->not->toContain('cawg.identity.credential_revoked')
        ->and(spec096CaExplained($statuses, 'cawg.x509.credential.untrusted'))->toContain('the revocation of the CA certificate Throw-away Intermediate (x509 CA chain) is not established: its issuer is not in the x5chain');
})->group('SPEC-096');

it('amendment 18: with the root as the "cawg" anchor, the revoked intermediate rejects it as before', function (): void {
    $statuses = spec096CaCheck(spec096CaPart('identity-3.cose'), spec096CaSettings(spec096CaPart('root.pem')), [[spec096CaPart('ca-revoked.der'), SPEC096_CA_FROM]]);

    expect(spec096CaCodes($statuses))->toContain('cawg.identity.credential_revoked')
        ->and(spec096CaExplained($statuses, 'cawg.x509.credential.untrusted'))->toContain('is rejected: a CA certificate of its chain is revoked');
})->group('SPEC-096');

it('amendment 18: a response about the CA is named as one about another certificate, not about none in the chain', function (): void {
    $statuses = spec096CaCheck(spec096CaStapled(spec096CaPart('identity-2.cose'), spec096CaPart('ca-revoked.der')), spec096CaSettings(null));
    $skipped = spec096CaExplained($statuses, 'cawg.x509.ocsp.skipped');

    expect($skipped)->toContain('response 0 is about another certificate than Named Actor (x509 CA chain) from Throw-away Intermediate (x509 CA chain)')
        ->and($skipped)->not->toContain('no certificate in this chain');
})->group('SPEC-096');
