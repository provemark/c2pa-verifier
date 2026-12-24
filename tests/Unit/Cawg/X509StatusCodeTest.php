<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Report\StatusCode;

/*
 * SPEC-096 (step 644): the status codes the X.509 identity needs, each with the exact value and kind of CAWG
 * Identity Assertion 1.4: §7.2 for cawg.identity.*, §8.2.2.4 for cawg.x509.*. Not issued yet; the codes come first
 * so that every later step names them as the specification does. Left out on purpose: the cawg.x509.time_of_signing.*
 * codes (SPEC-096 scope, a MAY for later) and cawg.x509.ocsp.inaccessible (this verifier never queries a responder).
 */

dataset('spec096 codes', [
    // §7.2
    ['cawg.identity.trusted', 'success'],
    ['cawg.identity.well-formed', 'success'],
    ['cawg.identity.credential_revoked', 'failure'],
    // §8.2.2.4
    ['cawg.x509.algorithm.unsupported', 'failure'],
    ['cawg.x509.credential.trusted', 'success'],
    ['cawg.x509.credential.untrusted', 'failure'],
    ['cawg.x509.signature.validated', 'success'],
    ['cawg.x509.signature.mismatch', 'failure'],
    ['cawg.x509.signature.inside_validity', 'success'],
    ['cawg.x509.signature.outside_validity', 'failure'],
    ['cawg.x509.time_stamp.trusted', 'success'],
    ['cawg.x509.time_stamp.validated', 'success'],
    ['cawg.x509.time_stamp.malformed', 'informational'],
    ['cawg.x509.time_stamp.mismatch', 'informational'],
    ['cawg.x509.time_stamp.untrusted', 'informational'],
    ['cawg.x509.time_stamp.outside_validity', 'informational'],
    ['cawg.x509.time_stamp.credential_invalid', 'informational'],
    ['cawg.x509.ocsp.not_revoked', 'success'],
    ['cawg.x509.ocsp.skipped', 'informational'],
    ['cawg.x509.ocsp.unknown', 'informational'],
]);

it('the codes of CAWG 1.4 §7.2 and §8.2.2.4 exist with their kind', function (string $value, string $kind): void {
    $code = StatusCode::tryFrom($value);

    expect($code)->not->toBeNull();
    assert($code !== null);
    $actual = $code->isSuccess() ? 'success' : ($code->isInformational() ? 'informational' : 'failure');
    expect($actual)->toBe($kind);
})->with('spec096 codes')->group('SPEC-096');

it('decision 2: c2pa-rs\'s cawg.x509.credential.invalid, which CAWG 1.4 does not define, is no code here', function (): void {
    expect(StatusCode::tryFrom('cawg.x509.credential.invalid'))->toBeNull()
        ->and(StatusCode::tryFrom('cawg.x509.ocsp.inaccessible'))->toBeNull()
        ->and(StatusCode::tryFrom('cawg.x509.time_of_signing.inside_validity'))->toBeNull();
})->group('SPEC-096');

it('the seventeen cawg.x509 codes of this step, and no other', function (): void {
    $x509 = array_values(array_filter(array_map(static fn (StatusCode $c): string => $c->value, StatusCode::cases()), static fn (string $v): bool => str_starts_with($v, 'cawg.x509.')));

    expect($x509)->toHaveCount(17);
})->group('SPEC-096');
