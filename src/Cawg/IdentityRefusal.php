<?php

declare(strict_types=1);

namespace Provemark\C2paVerifier\Cawg;

use Provemark\C2paVerifier\Manifest\Manifest;

/**
 * Whether a CAWG identity assertion is still refused with `general.error`, and why (SPEC-095 AC8, amendment 5;
 * SPEC-013 amendment 29). The refusal is lifted only for an identity claims aggregation credential this verifier
 * validates in full (amendments 1–4); everything it does not validate yet keeps it, its reason named, so that
 * nothing unseen is called valid.
 *
 * @internal SPEC-025: not part of the public API. It may change, move or be removed in any release; the
 * contract is the classes named in the README.
 */
final class IdentityRefusal
{
    public const SIG_TYPE = 'cawg.identity_claims_aggregation';

    /** §7.1.1–§7.1.3: fields that MUST be validated when present, and are not here yet. */
    public const EXPECTED_FIELDS = ['expected_partial_claim', 'expected_claim_generator', 'expected_countersigners'];

    /** Why the identity assertion $data of $manifest stays refused, as a phrase after "the assertion X …"; null when it does not. */
    public static function reason(Manifest $manifest, mixed $data): ?string
    {
        try {
            $assertion = IdentityAssertion::fromData($data);
        } catch (CawgException) {
            return 'does not parse as the identity assertion of CAWG 1.2 §5.2, so its sig_type and credential are unknown';
        }
        if ($assertion->sigType !== self::SIG_TYPE) {
            // a sig_type comes from the file: printable ASCII only in the explanation
            return sprintf('has the sig_type %s, whose credential this verifier does not validate yet (CAWG 1.2 §8)', self::printable($assertion->sigType));
        }
        $payload = is_array($data) && is_array($data['signer_payload'] ?? null) ? $data['signer_payload'] : [];
        foreach (self::EXPECTED_FIELDS as $field) {
            if (array_key_exists($field, $payload)) {
                return sprintf('carries %s, which this verifier does not validate yet (CAWG 1.2 §7.1.1–§7.1.3)', $field);
            }
        }
        $own = sprintf('self#jumbf=/c2pa/%s/', $manifest->label);
        foreach ($assertion->referencedAssertions as $reference) {
            $absolute = $manifest->absoluteUri($reference->url);
            if (! str_starts_with($absolute, $own)) {
                return 'references an assertion in another manifest, which this verifier does not validate yet (CAWG 1.2 §5.1.1)';
            }
            $slash = strrpos($absolute, '/');
            $last = (string) preg_replace('/__\d+\z/', '', $slash === false ? $absolute : substr($absolute, $slash + 1));
            if ($last === 'cawg.identity' || str_starts_with($last, 'cawg.identity.')) {
                return 'references another identity assertion, which this verifier does not validate yet (CAWG 1.2 §5.1.1)';
            }
        }
        $unvalidated = IcaCredentialCheck::unvalidated($assertion->signature);

        return $unvalidated === null ? null : sprintf('carries a credential with %s, which this verifier does not validate yet', $unvalidated);
    }

    private static function printable(string $text): string
    {
        $clean = (string) preg_replace('/[^\x20-\x7E]/', '?', $text);

        return strlen($clean) > 64 ? substr($clean, 0, 64).'…' : $clean;
    }
}
