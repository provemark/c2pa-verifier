<?php

declare(strict_types=1);

namespace Provemark\C2paVerifier\Cawg;

use Provemark\C2paVerifier\Hash\HardBindings;
use Provemark\C2paVerifier\Manifest\HashedUri;
use Provemark\C2paVerifier\Manifest\Manifest;
use Provemark\C2paVerifier\Report\StatusCode;
use Provemark\C2paVerifier\Report\ValidationStatus;

/**
 * The envelope of a CAWG identity assertion (SPEC-095 AC7, amendment 1;
 * CAWG Identity Assertion 1.4 §5.1.1, §5.2, §6.2, §7.1), whatever its
 * `sig_type`: the shape, the padding, and that the assertions it signs are
 * this claim's, or those of the manifests its ingredients reach, once each, a
 * hard binding among them. A reference is found by its absolute URI among
 * the created and gathered assertions of the identity's own claim and of
 * every claim reached through its ingredients (1.4 §5.1.1, amendment 19;
 * c2pa-rs looks in its own claim only), and its `alg` (as written,
 * amendment 18) and hash compared. Unlike c2pa-rs every failure is
 * reported, each code once.
 *
 * @internal SPEC-025: not part of the public API. It may change, move or be
 * removed in any release; the contract is the classes named in the README.
 */
final class IdentityEnvelopeCheck
{
    /**
     * @var \WeakMap<Manifest, array<string, array<string, HashedUri>>> the claim entries by absolute URI, per manifest
     *                                                                  object and the labels of those it reaches, all of one store (SPEC-095 amendment 41)
     */
    private \WeakMap $claimed;

    /** @var \WeakMap<Manifest, list<string>> a manifest's own hard bindings, when the caller gives none */
    private \WeakMap $hardBindings;

    public function __construct()
    {
        $this->claimed = new \WeakMap;
        $this->hardBindings = new \WeakMap;
    }

    /** The sig_types whose credential this verifier validates: SPEC-095 and SPEC-096 */
    public const SIG_TYPES = ['cawg.identity_claims_aggregation', X509IdentityCheck::SIG_TYPE];

    /**
     * @param  list<Manifest>  $reachable  the manifests reached from $manifest through ingredient assertions, at
     *                                     any depth (C2PA 2.4 §18.16); their claims count as $manifest's own does
     * @param  list<string>|null  $hardBindings  the absolute URIs of the specific hard binding of C2PA 2.4 §15.12 for
     *                                           $manifest (amendment 20): a standard manifest's own, an update manifest's
     *                                           from up its parentOf chain; null: $manifest's own hard bindings
     * @return list<ValidationStatus>
     */
    public function check(Manifest $manifest, string $label, mixed $data, array $reachable = [], ?array $hardBindings = null): array
    {
        $url = sprintf('self#jumbf=/c2pa/%s/c2pa.assertions/%s', $manifest->label, $label);
        try {
            $assertion = IdentityAssertion::fromData($data);
        } catch (CawgException $e) {
            return [new ValidationStatus(StatusCode::CawgIdentityCborInvalid, $url, sprintf('%s is not the identity assertion of CAWG 1.4 §5.2: %s', $label, $e->getMessage()))];
        }

        $statuses = [];
        // the sig_types this verifier validates (1.4 §7.1: a list it MUST keep); any other is named, never refused, and
        // the rest of the envelope still judged (amendment 21)
        if (! in_array($assertion->sigType, self::SIG_TYPES, true)) {
            $statuses[] = new ValidationStatus(StatusCode::CawgIdentitySigTypeUnknown, $url, sprintf('%s has the sig_type %s, which this verifier does not know (CAWG 1.4 §7.1)', $label, self::printable($assertion->sigType)));
        }
        if (! $assertion->padIsZero()) {
            $statuses[] = new ValidationStatus(StatusCode::CawgIdentityPadInvalid, $url, sprintf('%s: pad1 or pad2 holds a byte that is not zero (CAWG 1.4 §6.2)', $label));
        }

        // once per manifest and the manifests it reaches, however many identities it holds (SPEC-095 amendment 34):
        // kept by the manifest object, never by its label alone, which another store can hold too (amendment 41); the
        // manifests it reaches are of its store, where a label names one manifest
        $key = implode("\n", array_map(static fn (Manifest $m): string => $m->label, $reachable));
        $mine = $this->claimed[$manifest] ?? [];
        if (! isset($mine[$key])) {
            $claimed = [];
            foreach ([$manifest, ...$reachable] as $holder) {
                // each claim's entries absolute under its own manifest's label; the identity's own claim first
                foreach ([...$holder->claim->createdAssertions, ...$holder->claim->gatheredAssertions] as $uri) {
                    $claimed[$holder->absoluteUri($uri->url)] ??= $uri;
                }
            }
            $mine[$key] = $claimed;
            $this->claimed[$manifest] = $mine;
        }
        $claimed = $mine[$key];
        $hardBindings ??= $this->hardBindings[$manifest] ??= HardBindings::uris($manifest);
        $mismatches = [];
        $seen = [];
        $duplicates = [];
        $specific = [];
        $other = [];
        foreach ($assertion->referencedAssertions as $reference) {
            $absolute = $manifest->absoluteUri($reference->url);
            $inClaim = $claimed[$absolute] ?? null;
            if ($inClaim === null) {
                $mismatches[] = sprintf('%s is not in the claim', self::shownUrl($reference->url));
            } elseif (! hash_equals($inClaim->hash->bytes, $reference->hash->bytes)) {
                $mismatches[] = sprintf('%s has another hash than the claim\'s', self::shownUrl($reference->url));
            } elseif ($inClaim->alg !== $reference->alg) {
                // the same url, alg and hash values (1.4 §5.1.1), alg as written: absent is not the claim's own (amendment 18)
                $mismatches[] = sprintf('%s has the alg %s where the claim has %s', self::shownUrl($reference->url), self::alg($reference->alg), self::alg($inClaim->alg));
            }
            if (isset($seen[$absolute])) {
                $duplicates[] = self::shownUrl($reference->url);
            }
            $seen[$absolute] = true;
            if (HardBindings::isHardBinding(self::lastSegment($reference))) {
                // the specific one of §15.12 by its absolute URI (1.4 §5.1.1); its hash is judged above
                if (in_array($absolute, $hardBindings, true)) {
                    $specific[] = self::shownUrl($reference->url);
                } else {
                    $other[] = self::shownUrl($reference->url);
                }
            }
        }

        if ($mismatches !== []) {
            $statuses[] = new ValidationStatus(StatusCode::CawgIdentityAssertionMismatch, $url, sprintf('%s references an assertion this claim does not hold as written: %s (CAWG 1.4 §5.1.1)', $label, implode('; ', $mismatches)));
        }
        if ($duplicates !== []) {
            $statuses[] = new ValidationStatus(StatusCode::CawgIdentityAssertionDuplicate, $url, sprintf('%s references an assertion more than once: %s (CAWG 1.4 §7.1)', $label, implode(', ', $duplicates)));
        }
        if ($specific === [] && $other === []) {
            $statuses[] = new ValidationStatus(StatusCode::CawgIdentityHardBindingMissing, $url, sprintf('%s references no hard binding, so it is not bound to the content (CAWG 1.4 §5.1.1)', $label));
        } elseif ($other !== []) {
            $statuses[] = new ValidationStatus(StatusCode::CawgIdentityHardBindingIncorrect, $url, sprintf('%s references %s, where the hard binding of this asset is %s and no other may be referenced (CAWG 1.4 §5.1.1, C2PA 2.4 §15.12)', $label, implode(', ', $other), $hardBindings === [] ? 'none' : implode(', ', array_map(self::shownUrl(...), $hardBindings))));
        }

        return $statuses;
    }

    /** Text from the file for an explanation: printable ASCII only, at most 64 bytes. */
    private static function printable(string $text): string
    {
        $clean = (string) preg_replace('/[^\x20-\x7E]/', '?', $text);

        return strlen($clean) > 64 ? substr($clean, 0, 64).'…' : $clean;
    }

    /** A URL from the file for an explanation: printable ASCII only, at most 256 bytes (SPEC-095 amendment 31). */
    private static function shownUrl(string $url): string
    {
        $clean = (string) preg_replace('/[^\x20-\x7E]/', '?', $url);

        return strlen($clean) > 256 ? substr($clean, 0, 256).'…' : $clean;
    }

    /** An alg for the explanation: absent named so, text from the file printable ASCII only. */
    private static function alg(?string $alg): string
    {
        return $alg === null ? 'none' : (string) preg_replace('/[^\x20-\x7E]/', '?', $alg);
    }

    private static function lastSegment(HashedUri $reference): string
    {
        $slash = strrpos($reference->url, '/');

        return $slash === false ? '' : substr($reference->url, $slash + 1);
    }
}
