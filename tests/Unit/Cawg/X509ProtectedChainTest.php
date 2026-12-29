<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cawg\X509IdentityCheck;
use Provemark\C2paVerifier\Cbor\CborBytes;
use Provemark\C2paVerifier\Cbor\CborDecoder;
use Provemark\C2paVerifier\Cbor\CborTag;
use Provemark\C2paVerifier\Container\PngManifestStoreExtractor;
use Provemark\C2paVerifier\Jumbf\JumbfParser;
use Provemark\C2paVerifier\Manifest\ManifestStore;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustSettings;

/*
 * SPEC-096 amendment 14 (step 685): an X.509 identity is signed as a C2PA 2.x claim is (CAWG 1.4 §8.2.1, C2PA 2.4
 * §10.3.2.4, §13.2), its x5chain in the protected header, so that the signature covers which certificate signed.
 * An x5chain in the unprotected header is refused, as SPEC-047 refuses it for a v2 claim, before any trust is judged.
 */

/** A small CBOR encoder for this test: ints, text, bytes, lists, maps, tags, null. */
function spec096ProtectedCbor(mixed $value): string
{
    $head = static fn (int $major, int $n): string => match (true) {
        $n < 24 => pack('C', $major << 5 | $n),
        $n < 0x100 => pack('CC', $major << 5 | 24, $n),
        $n < 0x10000 => pack('Cn', $major << 5 | 25, $n),
        default => pack('CN', $major << 5 | 26, $n),
    };

    return match (true) {
        $value === null => "\xf6",
        is_int($value) => $value >= 0 ? $head(0, $value) : $head(1, -1 - $value),
        is_string($value) => $head(3, strlen($value)).$value,
        $value instanceof CborBytes => $head(2, strlen($value->bytes)).$value->bytes,
        $value instanceof CborTag => $head(6, $value->number).spec096ProtectedCbor($value->value),
        is_array($value) && array_is_list($value) => $head(4, count($value)).implode('', array_map(spec096ProtectedCbor(...), $value)),
        is_array($value) => $head(5, count($value)).implode('', array_map(static fn (int|string $k, mixed $v): string => spec096ProtectedCbor($k).spec096ProtectedCbor($v), array_keys($value), $value)),
        default => throw new RuntimeException('cannot encode '.get_debug_type($value)),
    };
}

it('amendment 14: an x5chain moved to the unprotected header is refused, and no trust is judged for it', function (string $key): void {
    $stream = fopen(Corpus::fixtures().'/x509/x509-es256.png', 'rb');
    assert($stream !== false);
    $extracted = (new PngManifestStoreExtractor)->extract($stream);
    assert($extracted !== null);
    $manifest = ManifestStore::fromTree((new JumbfParser)->parse($extracted->bytes))->active;
    $signature = X509IdentityCheck::signatureOf($manifest->assertions['cawg.identity']->data);
    assert($signature !== null);
    $payload = X509IdentityCheck::signerPayloadBytes($manifest->assertions['cawg.identity']->box->contentBoxes()[0]->data);
    $cose = (new CborDecoder)->decode($signature);
    assert($cose instanceof CborTag && is_array($cose->value));
    [$protectedBytes, $unprotected, $content, $sig] = $cose->value;
    assert($protectedBytes instanceof CborBytes && is_array($unprotected));
    $protected = (new CborDecoder)->decode($protectedBytes->bytes);
    assert(is_array($protected) && isset($protected[33]));
    $chain = $protected[33];
    unset($protected[33]);
    $moved = spec096ProtectedCbor(new CborTag(18, [new CborBytes(spec096ProtectedCbor($protected)), $unprotected + [$key === 'label 33' ? 33 : 'x5chain' => $chain], $content, $sig]));
    $settings = TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures().'/x509/x509-cawg.settings.json'));

    $statuses = (new X509IdentityCheck)->check('u', 'cawg.identity', $payload, $moved, $settings, 1_811_808_000);
    $codes = array_map(static fn ($s): string => $s->code->value, $statuses);

    expect($codes)->toBe(['cawg.x509.signature.mismatch'])
        ->and((string) $statuses[0]->explanation)->toContain('protected header');
})->with(['label 33', '"x5chain"'])->group('SPEC-096');
