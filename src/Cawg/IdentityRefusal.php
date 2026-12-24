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

    /** Why the identity assertion $data of $manifest stays refused, as a phrase after "the assertion X …"; null when it does not. */
    public static function reason(Manifest $manifest, mixed $data): ?string
    {
        try {
            $assertion = IdentityAssertion::fromData($data);
        } catch (CawgException) {
            return 'does not parse as the identity assertion of CAWG 1.4 §5.2, so its sig_type and credential are unknown';
        }
        if ($assertion->sigType !== self::SIG_TYPE && $assertion->sigType !== X509IdentityCheck::SIG_TYPE) {
            // a sig_type comes from the file: printable ASCII only in the explanation
            return sprintf('has the sig_type %s, whose credential this verifier does not validate yet (CAWG 1.4 §8)', self::printable($assertion->sigType));
        }
        // the expected_* fields of 1.2 are not refused: 1.4 §5.2 says a validator MUST ignore them (amendment 10);
        // their bytes still count in the binding of signer_payload to the credential (§8.1.5.3)
        $own = sprintf('self#jumbf=/c2pa/%s/', $manifest->label);
        foreach ($assertion->referencedAssertions as $reference) {
            $absolute = $manifest->absoluteUri($reference->url);
            if (! str_starts_with($absolute, $own)) {
                return 'references an assertion in another manifest, which this verifier does not validate yet (CAWG 1.4 §5.1.1)';
            }
            $slash = strrpos($absolute, '/');
            $last = (string) preg_replace('/__\d+\z/', '', $slash === false ? $absolute : substr($absolute, $slash + 1));
            if ($last === 'cawg.identity' || str_starts_with($last, 'cawg.identity.')) {
                return 'references another identity assertion, which this verifier does not validate yet (CAWG 1.4 §5.1.1)';
            }
        }
        if ($assertion->sigType === X509IdentityCheck::SIG_TYPE) {
            // SPEC-096: an X.509 identity, lifted where nothing in its signature waits for a later step
            $unvalidated = X509IdentityCheck::unvalidated($assertion->signature);

            return $unvalidated === null ? null : sprintf('carries an X.509 signature with %s, which this verifier does not validate yet', $unvalidated);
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
