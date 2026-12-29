<?php

declare(strict_types=1);

namespace Provemark\C2paVerifier\Cawg;

/**
 * CAWG Identity Assertion 1.4 §5.3, labels (SPEC-095 amendment 38): what a verified identity's `type` and `method`
 * (§8.1.2.5) must be when they are not one of the values CAWG defines. A role (§5.1.2) is held to it by its writer
 * only (amendment 42).
 *
 * @internal SPEC-025: not part of the public API. It may change, move or be removed in any release; the contract is
 * the classes named in the README.
 */
final class Labels
{
    /** §8.1.2.5.1: the verified identity types CAWG 1.4 defines. */
    public const TYPES = ['cawg.document_verification', 'cawg.web_site', 'cawg.affiliation', 'cawg.social_media', 'cawg.crypto_wallet'];

    /** §8.1.2.5.6: the identity verification methods CAWG 1.4 defines. */
    public const METHODS = ['cawg.dns_record', 'cawg.uri_file_verification', 'cawg.email', 'cawg.uri_meta_tag_verification', 'cawg.federated_login'];

    /**
     * Why $value is not a label of §5.3 that may be used, or null when it is. The ABNF: two components at least,
     * separated by `.`, each a letter or digit and then letters, digits, `-` and `_`; `__` is reserved for labelling
     * assertions; and a label of the `cawg` namespace (in any case: an ABNF string is case-insensitive, RFC 5234
     * §2.3) that CAWG 1.4 does not define is reserved, "MUST NOT be assigned by any other entity".
     *
     * @param  list<string>  $defined  the values CAWG 1.4 defines for this field
     */
    public static function fault(string $value, array $defined): ?string
    {
        if (in_array($value, $defined, true)) {
            return null;
        }
        if (preg_match('/\A[A-Za-z0-9][A-Za-z0-9_-]*(?:\.[A-Za-z0-9][A-Za-z0-9_-]*)+\z/', $value) !== 1) {
            return 'is not a namespaced label (CAWG 1.4 §5.3)';
        }
        if (str_contains($value, '__')) {
            return 'holds __, which is reserved for labelling assertions (CAWG 1.4 §5.3)';
        }
        if (strtolower(strstr($value, '.', true) ?: '') === 'cawg') {
            return 'is a cawg. label that CAWG 1.4 does not define, which is reserved (CAWG 1.4 §5.3)';
        }

        return null;
    }
}
