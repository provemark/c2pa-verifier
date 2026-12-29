<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cawg\X509IdentityCheck;
use Provemark\C2paVerifier\Cbor\CborBytes;
use Provemark\C2paVerifier\Container\PngManifestStoreExtractor;
use Provemark\C2paVerifier\Cose\CoseSign1;
use Provemark\C2paVerifier\Jumbf\JumbfParser;
use Provemark\C2paVerifier\Manifest\ManifestStore;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\Certificate;
use Provemark\C2paVerifier\Trust\OcspCheck;
use Provemark\C2paVerifier\Trust\TrustSettings;

/*
 * SPEC-066 amendment 4, SPEC-096 amendment 17 (step 695): the responses of certificate-status assertions are signed
 * with their manifests, so they can be added to a store but never taken out. A limit on how many are read turned
 * added responses into lost evidence: with more than four, a revoking one was not read (the leaf: from the fifth on;
 * a CA under an X.509 identity: none at all), and a revoked certificate was trusted. Every one is read now.
 */

const SPEC066_MANY_JUNK = "\x30\x03\x0a\x01\x06";   // an OCSPResponse of status 6, unauthorized: no answer

function spec066ManyStore(string $file): ManifestStore
{
    $stream = fopen(Corpus::fixtures().'/'.$file, 'rb');
    assert($stream !== false);
    $extracted = (new PngManifestStoreExtractor)->extract($stream);
    assert($extracted !== null);

    return ManifestStore::fromTree((new JumbfParser)->parse($extracted->bytes));
}

/**
 * @param  list<ValidationStatus>  $statuses
 * @return list<string>
 */
function spec066ManyCodes(array $statuses): array
{
    return array_map(static fn (ValidationStatus $s): string => $s->code->value, $statuses);
}

/**
 * @param  list<array{0: string, 1: string}>  $responses
 * @return list<array{0: string, 1: string}> $junk junk responses, then $responses
 */
function spec066ManyBehind(array $responses, int $junk): array
{
    $pool = [];
    for ($i = 0; $i < $junk; $i++) {
        $pool[] = [SPEC066_MANY_JUNK.str_repeat("\0", 0), 'self#jumbf=/c2pa/junk/c2pa.assertions/c2pa.certificate-status__'.$i];
    }

    return [...$pool, ...$responses];
}

it('amendment 4: a revoking certificate-status response behind four others still revokes a manifest\'s signer', function (int $junk): void {
    $store = spec066ManyStore('revocation/cs-revoked.png');
    $responses = OcspCheck::assertionResponses($store);
    assert($responses !== []);
    $codes = [];
    foreach ($store->manifests as $manifest) {
        $cose = CoseSign1::ofManifest($manifest);
        $codes[] = spec066ManyCodes((new OcspCheck)->check($cose->unprotected, Certificate::chainOf($cose), null, 'u', spec066ManyBehind($responses, $junk)));
    }

    expect(array_merge(...$codes))->toContain('signingCredential.ocsp.revoked');
})->with([0, 4, 5, 40])->group('SPEC-066');

it('SPEC-096 amendment 17: a revoked CA of an X.509 identity is found among any number of certificate-status responses', function (int $junk): void {
    $ca = spec066ManyStore('x509/x509-ocsp-ca.png')->active->assertions['cawg.identity'];
    $caSignature = X509IdentityCheck::signatureOf($ca->data);
    assert($caSignature !== null);
    $rVals = CoseSign1::fromBytes($caSignature)->unprotected['rVals'] ?? null;
    assert(is_array($rVals) && is_array($rVals['ocspVals']) && $rVals['ocspVals'][0] instanceof CborBytes);
    $revoking = [[$rVals['ocspVals'][0]->bytes, 'self#jumbf=/c2pa/x/c2pa.assertions/c2pa.certificate-status']];
    $identity = spec066ManyStore('x509/x509-ocsp-nostamp.png')->active->assertions['cawg.identity'];
    $signature = X509IdentityCheck::signatureOf($identity->data);
    assert($signature !== null);
    $payload = X509IdentityCheck::signerPayloadBytes($identity->box->contentBoxes()[0]->data);
    $settings = TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures().'/x509/x509-cawg.settings.json'));
    $codes = spec066ManyCodes((new X509IdentityCheck)->check('u', 'cawg.identity', $payload, $signature, $settings, (new DateTimeImmutable('2027-06-01T00:00:00Z'))->getTimestamp(), null, false, false, spec066ManyBehind($revoking, $junk)));

    expect($codes)->toContain('cawg.identity.credential_revoked')
        ->and($codes)->not->toContain('cawg.identity.trusted');
})->with([0, 4, 5, 40])->group('SPEC-096');

it('SPEC-096 amendment 17: a revoked leaf of an X.509 identity is found behind four other certificate-status responses', function (int $junk): void {
    $revoked = spec066ManyStore('x509/x509-ocsp-revoked.png')->active->assertions['cawg.identity'];
    $revokedSignature = X509IdentityCheck::signatureOf($revoked->data);
    assert($revokedSignature !== null);
    $rVals = CoseSign1::fromBytes($revokedSignature)->unprotected['rVals'] ?? null;
    assert(is_array($rVals) && is_array($rVals['ocspVals']) && $rVals['ocspVals'][0] instanceof CborBytes);
    $revoking = [[$rVals['ocspVals'][0]->bytes, 'self#jumbf=/c2pa/x/c2pa.assertions/c2pa.certificate-status']];
    $identity = spec066ManyStore('x509/x509-ocsp-nostamp.png')->active->assertions['cawg.identity'];
    $signature = X509IdentityCheck::signatureOf($identity->data);
    assert($signature !== null);
    $payload = X509IdentityCheck::signerPayloadBytes($identity->box->contentBoxes()[0]->data);
    $settings = TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures().'/x509/x509-cawg.settings.json'));
    $codes = spec066ManyCodes((new X509IdentityCheck)->check('u', 'cawg.identity', $payload, $signature, $settings, (new DateTimeImmutable('2027-06-01T00:00:00Z'))->getTimestamp(), null, false, false, spec066ManyBehind($revoking, $junk)));

    expect($codes)->toContain('cawg.identity.credential_revoked');
})->with([0, 4, 5, 40])->group('SPEC-096');

it('SPEC-096 amendment 19: an X.509 identity names the first 16 store responses it could not use, and how many more', function (): void {
    $identity = spec066ManyStore('x509/x509-ocsp-nostamp.png')->active->assertions['cawg.identity'];
    $signature = X509IdentityCheck::signatureOf($identity->data);
    assert($signature !== null);
    $payload = X509IdentityCheck::signerPayloadBytes($identity->box->contentBoxes()[0]->data);
    $settings = TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures().'/x509/x509-none.settings.json'));
    $statuses = (new X509IdentityCheck)->check('u', 'cawg.identity', $payload, $signature, $settings, (new DateTimeImmutable('2027-06-01T00:00:00Z'))->getTimestamp(), null, false, false, spec066ManyBehind([], 40));
    $skipped = '';
    foreach ($statuses as $status) {
        if ($status->code->value === 'cawg.x509.ocsp.skipped') {
            $skipped = (string) $status->explanation;
        }
    }

    expect(substr_count($skipped, 'is not successful'))->toBe(16)
        ->and($skipped)->toContain('and 24 more');
})->group('SPEC-096');
