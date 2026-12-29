<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cawg\IcaCredentialCheck;
use Provemark\C2paVerifier\Cawg\X509IdentityCheck;
use Provemark\C2paVerifier\Cbor\CborBytes;
use Provemark\C2paVerifier\Cbor\CborDecoder;
use Provemark\C2paVerifier\Cbor\CborTag;
use Provemark\C2paVerifier\Container\PngManifestStoreExtractor;
use Provemark\C2paVerifier\Jumbf\JumbfParser;
use Provemark\C2paVerifier\Manifest\Manifest;
use Provemark\C2paVerifier\Manifest\ManifestStore;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustSettings;

/*
 * SPEC-095 amendment 39, SPEC-096 amendment 15 (step 691): an identity's time stamp "will be stored in a COSE
 * unprotected header named sigTst2" (CAWG 1.4 §8.1.5.2.5; the X.509 identity is signed as a C2PA claim is, §8.2.1,
 * whose sigTst2 is an unprotected header, C2PA 2.4 §10.3.2.5). A sigTst2 in the protected header is no such header:
 * ignored, no time stamp code and no time, as the claim signature's own check and c2pa-rs read it.
 *
 * SPEC-096 amendment 20 (step 699) takes the X.509 half back: §8.2.1 says that for the X.509 identity "headers"
 * are the union of both buckets and that "a header MAY appear in either bucket". Its sigTst2 is read from either,
 * and one in both is malformed, as before step 691. A v2 token covers the signature's protected header (C2PA 2.4
 * §10.3.2.5), so one stored in that header covers itself and never matches: it is judged, and is a mismatch.
 */

function spec095ProtectedManifest(string $file): Manifest
{
    $stream = fopen(Corpus::fixtures().'/'.$file, 'rb');
    assert($stream !== false);
    $extracted = (new PngManifestStoreExtractor)->extract($stream);
    assert($extracted !== null);

    return ManifestStore::fromTree((new JumbfParser)->parse($extracted->bytes))->active;
}

/** $signature, a COSE_Sign1 whose unprotected header is {"sigTst2": …}, with that entry moved to the protected one, or copied there */
function spec095ProtectedMoved(string $signature, bool $copied = false): string
{
    $cose = (new CborDecoder)->decode($signature);
    assert($cose instanceof CborTag && is_array($cose->value));
    [$protected, , $payload, $sig] = $cose->value;
    assert($protected instanceof CborBytes && $sig instanceof CborBytes);
    $bstr = static fn (string $b): string => (strlen($b) < 24 ? chr(0x40 | strlen($b)) : (strlen($b) < 256 ? "\x58".chr(strlen($b)) : (strlen($b) < 65536 ? "\x59".pack('n', strlen($b)) : "\x5a".pack('N', strlen($b))))).$b;
    $payloadRaw = $payload instanceof CborBytes ? $bstr($payload->bytes) : "\xf6";
    $unprotectedRaw = substr($signature, 2 + strlen($bstr($protected->bytes)), -(strlen($payloadRaw) + strlen($bstr($sig->bytes))));
    assert(str_starts_with($unprotectedRaw, "\xa1\x67sigTst2"));
    $head = ord($protected->bytes[0]);
    assert($head >= 0xA0 && $head < 0xB7);

    return "\xd2\x84".$bstr(chr($head + 1).substr($protected->bytes, 1).substr($unprotectedRaw, 1)).($copied ? $unprotectedRaw : "\xa0").$payloadRaw.$bstr($sig->bytes);
}

/**
 * @param  list<ValidationStatus>  $statuses
 * @return list<string>
 */
function spec095ProtectedStampCodes(array $statuses, string $prefix): array
{
    return array_values(array_map(static fn (ValidationStatus $s): string => $s->code->value, array_filter($statuses, static fn (ValidationStatus $s): bool => str_starts_with($s->code->value, $prefix))));
}

it('amendment 39: an ICA credential\'s sigTst2 in the protected header is ignored, where the unprotected one is judged', function (): void {
    $data = spec095ProtectedManifest('ica/ica-tst.png')->assertions['cawg.identity']->data;
    assert(is_array($data) && $data['signature'] instanceof CborBytes);
    $settings = TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures().'/ica/ica-listed-tsa.settings.json'));
    $check = static fn (string $signature): array => (new IcaCredentialCheck)->check('u', 'cawg.identity', IcaCredentialCheck::credentialOf($data)[0] ?? null, $signature, (new DateTimeImmutable('2030-01-01T00:00:00Z'))->getTimestamp(), settings: $settings);

    expect(spec095ProtectedStampCodes($check($data['signature']->bytes), 'cawg.ica.time_stamp.'))->toBe(['cawg.ica.time_stamp.validated'])
        ->and(spec095ProtectedStampCodes($check(spec095ProtectedMoved($data['signature']->bytes)), 'cawg.ica.time_stamp.'))->toBe([]);
})->group('SPEC-095');

it('SPEC-096 amendment 20: an X.509 identity\'s sigTst2 is read from either bucket (§8.2.1), and one in both is malformed', function (): void {
    $assertion = spec095ProtectedManifest('x509/x509-tst.png')->assertions['cawg.identity'];
    $signature = X509IdentityCheck::signatureOf($assertion->data);
    assert($signature !== null);
    $payload = X509IdentityCheck::signerPayloadBytes($assertion->box->contentBoxes()[0]->data);
    $settings = TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures().'/x509/x509-cawg-tsa.settings.json'));
    $check = static fn (string $signature): array => (new X509IdentityCheck)->check('u', 'cawg.identity', $payload, $signature, $settings, (new DateTimeImmutable('2027-06-01T00:00:00Z'))->getTimestamp());

    expect(spec095ProtectedStampCodes($check($signature), 'cawg.x509.time_stamp.'))->toBe(['cawg.x509.time_stamp.validated', 'cawg.x509.time_stamp.trusted'])
        // read and judged, no longer ignored: moved, it covers protected bytes that now hold itself, so it cannot match
        ->and(spec095ProtectedStampCodes($check(spec095ProtectedMoved($signature)), 'cawg.x509.time_stamp.'))->toBe(['cawg.x509.time_stamp.mismatch'])
        ->and(spec095ProtectedStampCodes($check(spec095ProtectedMoved($signature, true)), 'cawg.x509.time_stamp.'))->toBe(['cawg.x509.time_stamp.malformed']);
})->group('SPEC-095', 'SPEC-096');
