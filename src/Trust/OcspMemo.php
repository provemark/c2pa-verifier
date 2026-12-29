<?php

declare(strict_types=1);

namespace Provemark\C2paVerifier\Trust;

/**
 * What the store's certificate-status responses say about one certificate, kept for the signers of one store
 * (SPEC-066 amendment 4). Those responses are the same for every manifest of the store and are now all read, so
 * each certificate and issuer is read against them once, however many manifests that certificate signed.
 *
 * One memo belongs to one store and one list of its responses: its caller makes it next to that list.
 *
 * @internal SPEC-025: not part of the public API. It may change, move or be removed in any release; the contract is
 * the classes named in the README.
 */
final class OcspMemo
{
    /** @var array<string, array{0: int|null, 1: array<int, array{status: string, revokedAt: int|null, reason: int|null, thisUpdate: int, nextUpdate: int|null, responder: string, producedAt: int}|false>, 2: list<string>, 3: int}> */
    public array $segments = [];
}
