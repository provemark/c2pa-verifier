<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cawg\X509IdentityCheck;
use Provemark\C2paVerifier\Cbor\CborDecoder;
use Provemark\C2paVerifier\Container\PngManifestStoreExtractor;
use Provemark\C2paVerifier\Jumbf\JumbfParser;
use Provemark\C2paVerifier\Manifest\ManifestStore;
use Provemark\C2paVerifier\Report\StatusCode;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustSettings;

/*
 * SPEC-096 AC11 (step 650): the identity's COSE_Sign1 is held to the bounds of the claim's (SPEC-008's COSE_Sign1,
 * SPEC-047's x5chain), and its rVals to SPEC-030's. Past a bound nothing more is parsed: the COSE_Sign1 is a
 * cawg.x509.signature.mismatch naming the bound (a failure: no outcome, the file Invalid); an rVals over a bound
 * is read as none, cawg.x509.ocsp.skipped naming it, as SPEC-030 AC10 reads a claim's (amendment 1).
 */

/** A CBOR head: major type and argument, in preferred serialization */
function spec096BoundHead(int $major, int $argument): string
{
    return match (true) {
        $argument < 24 => pack('C', $major << 5 | $argument),
        $argument < 0x100 => pack('CC', $major << 5 | 24, $argument),
        $argument < 0x10000 => pack('Cn', $major << 5 | 25, $argument),
        default => pack('CN', $major << 5 | 26, $argument),
    };
}

function spec096BoundBytes(string $bytes): string
{
    return spec096BoundHead(2, strlen($bytes)).$bytes;
}

/** COSE_Sign1_Tagged with the given protected-header bytes and an empty unprotected header */
function spec096BoundCose(string $protected): string
{
    return "\xd2\x84".spec096BoundBytes($protected)."\xa0\xf6".spec096BoundBytes(str_repeat("\x00", 64));
}

/**
 * A protected header {1: -7, 33: [certificates]}
 *
 * @param  list<string>  $certificates
 */
function spec096BoundChain(array $certificates): string
{
    $chain = spec096BoundHead(4, count($certificates));
    foreach ($certificates as $der) {
        $chain .= spec096BoundBytes($der);
    }

    return "\xa2\x01\x26\x18\x21".$chain;
}

function spec096BoundRoot(): string
{
    $pem = (string) file_get_contents(Corpus::fixtures().'/x509/x509-cawg-root.pem');

    return (string) base64_decode((string) preg_replace('/-----[^-]+-----|\s/', '', $pem), true);
}

/**
 * @param  list<ValidationStatus>  $statuses
 * @return list<string> the codes
 */
function spec096BoundCodes(array $statuses): array
{
    $codes = [];
    foreach ($statuses as $status) {
        $codes[] = $status->code->value;
    }

    return $codes;
}

/**
 * x509-ocsp-good.png's identity: its signer_payload bytes, its COSE_Sign1 with the unprotected header replaced
 *
 * @return array{0: ?string, 1: string, 2: string}
 */
function spec096BoundIdentity(?string $rVals): array
{
    $stream = fopen(Corpus::fixtures().'/x509/x509-ocsp-good.png', 'rb');
    assert($stream !== false);
    $extracted = (new PngManifestStoreExtractor)->extract($stream);
    assert($extracted !== null);
    $manifest = ManifestStore::fromTree((new JumbfParser)->parse($extracted->bytes))->active;
    $signature = X509IdentityCheck::signatureOf($manifest->assertions['cawg.identity']->data);
    assert($signature !== null && str_starts_with($signature, "\xd2\x84"));
    $decoder = new CborDecoder;
    $offset = 2;
    [, $length] = $decoder->decodePrefix(substr($signature, $offset));
    $protected = substr($signature, $offset, $length);
    $offset += $length;
    // the unprotected map, entry by entry: sigTst2 kept as it is, rVals replaced
    assert(ord($signature[$offset]) === 0xA2);
    $offset++;
    $kept = '';
    for ($i = 0; $i < 2; $i++) {
        [$key, $keyLength] = $decoder->decodePrefix(substr($signature, $offset));
        [, $valueLength] = $decoder->decodePrefix(substr($signature, $offset + $keyLength));
        if ($key === 'sigTst2') {
            $kept = substr($signature, $offset, $keyLength + $valueLength);
        }
        $offset += $keyLength + $valueLength;
    }
    assert($kept !== '');
    $unprotected = $rVals === null ? "\xa1".$kept : "\xa2".$kept."\x65rVals".$rVals;

    return [
        X509IdentityCheck::signerPayloadBytes($manifest->assertions['cawg.identity']->box->contentBoxes()[0]->data),
        "\xd2\x84".$protected.$unprotected.substr($signature, $offset),
        sprintf('self#jumbf=/c2pa/%s/c2pa.assertions/cawg.identity', $manifest->label),
    ];
}

/**
 * {ocspVals: [responses]}
 *
 * @param  list<string>  $responses
 */
function spec096BoundOcspVals(array $responses): string
{
    $list = spec096BoundHead(4, count($responses));
    foreach ($responses as $der) {
        $list .= spec096BoundBytes($der);
    }

    return "\xa1\x68ocspVals".$list;
}

/** @return list<ValidationStatus> */
function spec096BoundCheck(?string $rVals): array
{
    [$payload, $signature, $url] = spec096BoundIdentity($rVals);

    return (new X509IdentityCheck)->check(
        $url,
        'cawg.identity',
        $payload,
        $signature,
        TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures().'/x509/x509-cawg-tsa.settings.json')),
        (new DateTimeImmutable('2027-06-01T00:00:00Z'))->getTimestamp(),
    );
}

/** @param list<ValidationStatus> $statuses */
function spec096BoundExplanation(array $statuses, StatusCode $code): string
{
    foreach ($statuses as $status) {
        if ($status->code === $code) {
            return $status->explanation;
        }
    }

    return '';
}

it('AC11: an x5chain one certificate over SPEC-047\'s limit is a mismatch naming it, and nothing further is checked', function (): void {
    $statuses = (new X509IdentityCheck)->check('u', 'cawg.identity', "\xa0", spec096BoundCose(spec096BoundChain(array_fill(0, 17, spec096BoundRoot()))));

    expect(spec096BoundCodes($statuses))->toBe(['cawg.x509.signature.mismatch'])
        ->and($statuses[0]->explanation)->toContain('chain of 17 certificates exceeds the limit of 16');
})->group('SPEC-096');

it('AC11: at the limit the chain is read: sixteen certificates reach the signature check', function (): void {
    $statuses = (new X509IdentityCheck)->check('u', 'cawg.identity', "\xa0", spec096BoundCose(spec096BoundChain(array_fill(0, 16, spec096BoundRoot()))));

    expect($statuses[0]->explanation)->not->toContain('exceeds the limit')
        ->and(spec096BoundCodes($statuses))->toContain('cawg.x509.signature.mismatch');
})->group('SPEC-096');

it('AC11: a certificate over SPEC-047\'s byte limit is a mismatch naming it', function (): void {
    $statuses = (new X509IdentityCheck)->check('u', 'cawg.identity', "\xa0", spec096BoundCose(spec096BoundChain([str_repeat("\x30", 16385)])));

    expect(spec096BoundCodes($statuses))->toBe(['cawg.x509.signature.mismatch'])
        ->and($statuses[0]->explanation)->toContain('certificate of 16385 bytes exceeds the limit of 16384');
})->group('SPEC-096');

it('AC11: a protected header over SPEC-008\'s limit is a mismatch naming it', function (): void {
    // {1: -7, 33: root, 99: 65,600 bytes}
    $protected = "\xa3\x01\x26\x18\x21".spec096BoundBytes(spec096BoundRoot())."\x18\x63".spec096BoundBytes(str_repeat("\x00", 65600));
    $statuses = (new X509IdentityCheck)->check('u', 'cawg.identity', "\xa0", spec096BoundCose($protected));

    expect(spec096BoundCodes($statuses))->toBe(['cawg.x509.signature.mismatch'])
        ->and($statuses[0]->explanation)->toContain('exceeds the limit of 65536');
})->group('SPEC-096');

it('AC11: the replaced header changes nothing else: one good response is not_revoked', function (): void {
    $good = (string) file_get_contents(Corpus::fixtures().'/x509/x509-ocsp-good.der');
    $statuses = spec096BoundCheck(spec096BoundOcspVals([$good]));

    expect(spec096BoundCodes($statuses))->toContain('cawg.x509.signature.validated')
        ->and(spec096BoundCodes($statuses))->toContain('cawg.x509.ocsp.not_revoked')
        ->and(spec096BoundCodes($statuses))->toContain('cawg.identity.trusted');
})->group('SPEC-096');

it('AC11 (amendment 1): more stapled responses than SPEC-030\'s limit are read as none, skipped naming the limit', function (): void {
    $good = (string) file_get_contents(Corpus::fixtures().'/x509/x509-ocsp-good.der');
    $statuses = spec096BoundCheck(spec096BoundOcspVals(array_fill(0, 5, $good)));

    expect(spec096BoundCodes($statuses))->toContain('cawg.x509.ocsp.skipped')
        ->and(spec096BoundCodes($statuses))->not->toContain('cawg.x509.ocsp.not_revoked')
        ->and(spec096BoundExplanation($statuses, StatusCode::CawgX509OcspSkipped))->toContain('5 stapled responses exceed the limit of 4');
})->group('SPEC-096');

it('AC11 (amendment 1): a stapled response over SPEC-030\'s byte limit is not read, skipped naming the limit', function (): void {
    $statuses = spec096BoundCheck(spec096BoundOcspVals([str_repeat("\x30", 65537)]));

    expect(spec096BoundCodes($statuses))->toContain('cawg.x509.ocsp.skipped')
        ->and(spec096BoundExplanation($statuses, StatusCode::CawgX509OcspSkipped))->toContain('ocspVals[0] is 65537 bytes, over the limit of 65536');
})->group('SPEC-096');
