<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cawg\X509IdentityCheck;
use Provemark\C2paVerifier\Cbor\CborDecoder;

/*
 * SPEC-096 amendment 9 (step 671): the bytes of signer_payload are found by walking the assertion's map in place.
 * A copy of the rest of the content for each pair made this quadratic: 8,000 pairs before an 8 MB value took
 * about 7 s (measured before the fix), within every bound an assertion has.
 */

/** A map of $pairs small entries, then signer_payload (an empty map), then a byte string of $big bytes. */
function spec096WalkCbor(int $pairs, int $big): string
{
    $cbor = "\xb9".pack('n', $pairs + 2);
    for ($i = 0; $i < $pairs; $i++) {
        $key = "k{$i}";
        $cbor .= pack('C', 0x60 + strlen($key)).$key."\x01";   // a key of at most 5 characters
    }

    return $cbor."\x6esigner_payload\xa0"."\x63pad\x5a".pack('N', $big).str_repeat("\0", $big);
}

it('AC11 (amendment 9): signer_payload is found after many pairs and before a large value in linear time', function (): void {
    $cbor = spec096WalkCbor(8000, 8_000_000);
    $start = hrtime(true);
    $bytes = X509IdentityCheck::signerPayloadBytes($cbor);
    $seconds = (hrtime(true) - $start) / 1e9;

    expect($bytes)->toBe("\xa0")
        ->and($seconds)->toBeLessThan(1.0);
})->group('SPEC-096');

it('AC11 (amendment 9): decodePrefix at an offset ends where it ends on the rest alone', function (): void {
    $cbor = "\x82\x63abc\x19\x01\x00\xa1\x61k\x42xy";
    $decoder = new CborDecoder;

    foreach ([1, 5, 8] as $at) {
        [$value, $end] = $decoder->decodePrefix($cbor, null, $at);
        [$alone, $length] = $decoder->decodePrefix(substr($cbor, $at));

        expect($value)->toEqual($alone)->and($end)->toBe($at + $length);
    }
})->group('SPEC-096');
