<?php

declare(strict_types=1);

namespace Provemark\C2paVerifier\Cawg;

use Provemark\C2paVerifier\Trust\TrustSettings;

/**
 * What the store's certificate-status responses say about a certificate chain, kept for the X.509 identities of
 * one verification (SPEC-096 amendment 17). Those responses are the same for every identity of the store, and what
 * they say depends only on the chain, so each chain is read against them once, however many identities carry it.
 *
 * One memo belongs to one list of the store's responses and one settings object (SPEC-095 amendment 41): handed
 * another, of the same length too, it starts again. The Verifier makes an X509IdentityCheck, and so a memo, per
 * verification.
 *
 * @internal SPEC-025: not part of the public API. It may change, move or be removed in any release; the contract is
 * the classes named in the README.
 */
final class X509RevocationMemo
{
    /** @var list<array{0: string, 1: string}>|null the store's responses this memo holds for */
    private ?array $extra = null;

    private ?TrustSettings $settings = null;

    /** @var array<string, array{0: bool, 1: string}> by the chain's certificates and the time: trusted or not, and why */
    public array $walks = [];

    /** @var array<string, array{0: list<array{status: string, revokedAt: int|null, reason: int|null, reasonName: string, thisUpdate: int, nextUpdate: int|null, responder: string, producedAt: int, from: string|null}>, 1: list<string>, 2: int}> by leaf and issuer: what they say, the first OcspCheck::MAX_SHOWN reasons why one could not be used, and how many more (amendment 19) */
    public array $readings = [];

    /**
     * Holds for $extra and $settings from now on: emptied when either is another than before. An array passed on
     * unchanged is the same array, so the comparison is quick; one built anew is compared by its contents.
     *
     * @param  list<array{0: string, 1: string}>  $extra
     */
    public function for(array $extra, ?TrustSettings $settings): void
    {
        if ($this->extra !== $extra || $this->settings !== $settings) {
            [$this->extra, $this->settings, $this->walks, $this->readings] = [$extra, $settings, [], []];
        }
    }
}
