<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cbor\CborBytes;
use Provemark\C2paVerifier\Cbor\CborTag;
use Provemark\C2paVerifier\Verifier\IdentityReports;

/*
 * SPEC-097 amendment 5 (step 693): a credential of the VC data model 1.1 names its dates issuanceDate and
 * expirationDate, where 2.0 says validFrom and validUntil; the check reads each model's names (SPEC-095), and
 * identities() now shows them too.
 */

function spec097DatesCbor(mixed $value): string
{
    $head = static fn (int $major, int $n): string => match (true) {
        $n < 24 => pack('C', $major << 5 | $n),
        $n < 256 => pack('CC', $major << 5 | 24, $n),
        $n < 65536 => pack('Cn', $major << 5 | 25, $n),
        default => pack('CN', $major << 5 | 26, $n),
    };

    return match (true) {
        is_int($value) => $value >= 0 ? $head(0, $value) : $head(1, -1 - $value),
        is_string($value) => $head(3, strlen($value)).$value,
        $value instanceof CborBytes => $head(2, strlen($value->bytes)).$value->bytes,
        $value instanceof CborTag => $head(6, $value->number).spec097DatesCbor($value->value),
        is_array($value) && array_is_list($value) => $head(4, count($value)).implode('', array_map(spec097DatesCbor(...), $value)),
        is_array($value) => $head(5, count($value)).implode('', array_map(static fn (int|string $k, mixed $v): string => spec097DatesCbor($k).spec097DatesCbor($v), array_keys($value), $value)),
        default => throw new RuntimeException('cannot encode '.get_debug_type($value)),
    };
}

/**
 * @param  array<string, mixed>  $credential
 * @return array<string, mixed> an identity assertion's data carrying $credential, unsigned
 */
function spec097DatesData(array $credential): array
{
    $cose = new CborTag(18, [new CborBytes(spec097DatesCbor([1 => -8, 3 => 'application/vc'])), [], new CborBytes((string) json_encode($credential, JSON_UNESCAPED_SLASHES)), new CborBytes('')]);

    return [
        'signer_payload' => ['referenced_assertions' => [['url' => 'self#jumbf=c2pa.assertions/c2pa.hash.data', 'hash' => new CborBytes(str_repeat("\x01", 32))]], 'sig_type' => 'cawg.identity_claims_aggregation'],
        'signature' => new CborBytes(spec097DatesCbor($cose)),
        'pad1' => new CborBytes(''),
    ];
}

it('amendment 5: a data model 1.1 credential\'s issuanceDate and expirationDate are shown as its validity', function (): void {
    $base = ['type' => ['VerifiableCredential', 'IdentityClaimsAggregationCredential'], 'issuer' => 'did:web:example.org', 'credentialSubject' => ['verifiedIdentities' => []]];
    $old = IdentityReports::of('m', 'cawg.identity', spec097DatesData(['@context' => ['https://www.w3.org/2018/credentials/v1'], 'issuanceDate' => '2025-01-01T00:00:00Z', 'expirationDate' => '2026-01-01T00:00:00Z'] + $base), [], false);
    $new = IdentityReports::of('m', 'cawg.identity', spec097DatesData(['@context' => ['https://www.w3.org/ns/credentials/v2'], 'validFrom' => '2025-02-01T00:00:00Z', 'validUntil' => '2026-02-01T00:00:00Z', 'issuanceDate' => '1999-01-01T00:00:00Z'] + $base), [], false);

    expect([$old->validFrom, $old->validUntil])->toBe(['2025-01-01T00:00:00Z', '2026-01-01T00:00:00Z'])
        // each model its own names: a 2.0 credential's issuanceDate is no date of its
        ->and([$new->validFrom, $new->validUntil])->toBe(['2025-02-01T00:00:00Z', '2026-02-01T00:00:00Z'])
        ->and($old->issuer)->toBe('did:web:example.org');
})->group('SPEC-097');
