<?php

declare(strict_types=1);

namespace Provemark\C2paVerifier\Cawg;

/**
 * What the store's certificate-status responses say about a certificate chain, kept for the X.509 identities of
 * one verification (SPEC-096 amendment 17). Those responses are the same for every identity of the store, and what
 * they say depends only on the chain, so each chain is read against them once, however many identities carry it.
 *
 * One memo belongs to one store: the Verifier makes an X509IdentityCheck, and so a memo, per verification.
 *
 * @internal SPEC-025: not part of the public API. It may change, move or be removed in any release; the contract is
 * the classes named in the README.
 */
final class X509RevocationMemo
{
    /** @var array<string, array{0: bool, 1: string}> by the chain's certificates and the time: trusted or not, and why */
    public array $walks = [];

    /** @var array<string, array{0: list<array{status: string, revokedAt: int|null, reason: int|null, reasonName: string, thisUpdate: int, nextUpdate: int|null, responder: string, producedAt: int, from: string|null}>, 1: list<string>}> by leaf and issuer */
    public array $readings = [];
}
