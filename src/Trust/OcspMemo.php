<?php

declare(strict_types=1);

namespace Provemark\C2paVerifier\Trust;

/**
 * What the store's certificate-status responses say about one certificate, kept for the signers of one store
 * (SPEC-066 amendment 4). Those responses are the same for every manifest of the store and are now all read, so
 * each certificate and issuer is read against them once, however many manifests that certificate signed.
 *
 * One memo belongs to one store and one list of its responses: its caller makes it next to that list, and handed
 * another list, of the same length too, it starts again (SPEC-095 amendment 41).
 *
 * @internal SPEC-025: not part of the public API. It may change, move or be removed in any release; the contract is
 * the classes named in the README.
 */
final class OcspMemo
{
    /** @var array<string, array{0: int|null, 1: array<int, array{status: string, revokedAt: int|null, reason: int|null, thisUpdate: int, nextUpdate: int|null, responder: string, producedAt: int}|false>, 2: list<string>, 3: int}> */
    public array $segments = [];

    /** @var array<string, string|null> what the responses say about the CAs of a path at a time (SPEC-066 amendment 5) */
    public array $cas = [];

    /** @var list<array{0: string, 1: string}>|null the store's responses this memo holds for */
    private ?array $extra = null;

    /**
     * Holds for $extra from now on: emptied when it is another list than before.
     *
     * @param  list<array{0: string, 1: string}>  $extra
     */
    public function for(array $extra): void
    {
        if ($this->extra !== $extra) {
            [$this->extra, $this->segments, $this->cas] = [$extra, [], []];
        }
    }
}
