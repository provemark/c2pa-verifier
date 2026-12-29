<?php

declare(strict_types=1);

namespace Provemark\C2paVerifier\Verifier;

use Provemark\C2paVerifier\Cawg\CawgException;
use Provemark\C2paVerifier\Cawg\IcaCredentialCheck;
use Provemark\C2paVerifier\Cawg\IdentityAssertion;
use Provemark\C2paVerifier\Cawg\X509IdentityCheck;
use Provemark\C2paVerifier\Report\StatusCode;
use Provemark\C2paVerifier\Report\ValidationState;
use Provemark\C2paVerifier\Report\ValidationStatus;

/**
 * Builds an IdentityReport from an identity assertion's data and the statuses its checks gave (SPEC-097 AC5,
 * AC6, amendment 3).
 *
 * @internal SPEC-025: not part of the public API. It may change, move or be
 * removed in any release; the contract is the classes named in the README.
 */
final class IdentityReports
{
    private const ICA = 'cawg.identity_claims_aggregation';

    /** The longest explanation of an identity check, in bytes (SPEC-095 amendment 36). */
    private const int MAX_EXPLANATION_BYTES = 4096;

    /**
     * A status of the identity checks as the report shows it (SPEC-095 amendment 35): its explanation quotes what the
     * file carries (a certificate's name, a DID, a URL), so the control characters C0, DEL and C1 and the
     * bidirectional overrides become `?`, the set the command line escapes (SPEC-043), and it is cut at
     * MAX_EXPLANATION_BYTES (amendment 36). The status is otherwise the same.
     */
    public static function shown(ValidationStatus $status): ValidationStatus
    {
        $clean = (string) preg_replace('/[\x{00}-\x{1F}\x{7F}-\x{9F}\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', '?', $status->explanation);
        if (strlen($clean) > self::MAX_EXPLANATION_BYTES) {
            // a DID, an issuer, a list of references or policies can be as long as the store allows (amendment 36):
            // cut on a character, the length named
            $tail = sprintf('… (%s bytes in all)', number_format(strlen($clean)));
            $clean = mb_strcut($clean, 0, self::MAX_EXPLANATION_BYTES - strlen($tail), 'UTF-8').$tail;
        }

        return $clean === $status->explanation ? $status : new ValidationStatus($status->code, $status->url, $clean, $status->ingredientUri, $status->acknowledged);
    }

    /**
     * The manifests a failure was found in, by label (SPEC-095 amendments 23, 33): every failure but an untrusted
     * signer (as for the active manifest) whose url names a manifest, the manifest itself or a part of it, with or
     * without the leading slash (C2PA 2.4 §8.3). Acknowledged failures count: an identity is not interpreted in a
     * manifest that failed, whoever accepted it (§9.4.6).
     *
     * @param  list<ValidationStatus>  $statuses
     * @return array<string, true>
     */
    public static function failedManifests(array $statuses): array
    {
        $failed = [];
        foreach ($statuses as $status) {
            if ($status->code->isFailure() && $status->code !== StatusCode::SigningCredentialUntrusted
                && preg_match('#^self\#jumbf=/?c2pa/([^/]+)(?:/|\z)#', $status->url, $m) === 1) {
                $failed[$m[1]] = true;
            }
        }

        return $failed;
    }

    /**
     * @param  list<ValidationStatus>  $statuses  the identity's own: its envelope's and its credential's
     * @param  bool  $c2paFailed  whether the C2PA validation failed before any CAWG code (§9.4.6)
     */
    public static function of(string $manifest, string $label, mixed $data, array $statuses, bool $c2paFailed): IdentityReport
    {
        try {
            $assertion = IdentityAssertion::fromData($data);
            $sigType = $assertion->sigType;
            $roles = $assertion->roles;
        } catch (CawgException) {
            $sigType = '';
            $roles = [];
        }
        $state = self::stateOf($sigType, $statuses, $c2paFailed);

        $credential = IcaCredentialCheck::shownCredential($data);
        if ($credential !== null) {
            $subject = $credential->credentialSubject ?? null;
            $subject = is_array($subject) ? ($subject[0] ?? null) : $subject;
            // each data model its own names, as the check reads them (SPEC-097 amendment 5)
            $contexts = $credential->{'@context'} ?? null;
            $first = is_array($contexts) ? ($contexts[0] ?? null) : null;
            [$from, $until] = is_string($first) && (IcaCredentialCheck::MODELS[$first] ?? null) === '1.1' ? ['issuanceDate', 'expirationDate'] : ['validFrom', 'validUntil'];

            return new IdentityReport(
                $manifest, $label, $sigType, $state, $roles,
                issuer: self::issuerOf($credential),
                validFrom: self::text($credential->{$from} ?? null),
                validUntil: self::text($credential->{$until} ?? null),
                verifiedIdentities: $subject instanceof \stdClass ? self::verifiedOf($subject) : [],
            );
        }
        $info = SignatureInfo::ofIdentity($data);
        if ($info !== null) {
            return new IdentityReport(
                $manifest, $label, $sigType, $state, $roles,
                issuer: $info['issuer'],
                commonName: $info['common_name'],
                serialNumber: $info['cert_serial_number'],
            );
        }

        // nothing read beyond which assertion it is (AC6, amendment 3)
        return new IdentityReport($manifest, $label, $sigType, $state);
    }

    /** A credential's issuer: the text, or an issuer object's id (W3C VC 2.0 §4.7); else null. */
    public static function issuerOf(\stdClass $credential): ?string
    {
        $issuer = $credential->issuer ?? null;

        return $issuer instanceof \stdClass ? self::text($issuer->id ?? null) : self::text($issuer);
    }

    /**
     * The verifiedIdentities of a credentialSubject, or of a credential whose subject they are in: each entry
     * that is an object, its members as text or null.
     *
     * @return list<VerifiedIdentity>
     */
    public static function verifiedOf(\stdClass $holder): array
    {
        if (! isset($holder->verifiedIdentities) && ($holder->credentialSubject ?? null) instanceof \stdClass) {
            $holder = $holder->credentialSubject;
        }
        $entries = $holder->verifiedIdentities ?? null;
        $verified = [];
        foreach (is_array($entries) ? $entries : [] as $entry) {
            if (! $entry instanceof \stdClass) {
                continue;
            }
            $provider = $entry->provider ?? null;
            $provider = $provider instanceof \stdClass ? $provider : new \stdClass;
            $verified[] = new VerifiedIdentity(
                self::text($entry->type ?? null), self::text($entry->name ?? null), self::text($entry->username ?? null),
                self::text($entry->address ?? null), self::text($entry->uri ?? null), self::text($entry->verifiedAt ?? null),
                self::text($entry->method ?? null), self::text($provider->id ?? null), self::providerName($provider->name ?? null),
            );
        }

        return $verified;
    }

    /** @param  list<ValidationStatus>  $statuses */
    private static function stateOf(string $sigType, array $statuses, bool $c2paFailed): ValidationState
    {
        if ($c2paFailed) {
            return ValidationState::Invalid;
        }
        $codes = array_map(static fn (ValidationStatus $s): StatusCode => $s->code, $statuses);
        $failures = array_values(array_filter($codes, static fn (StatusCode $c): bool => $c->isFailure()));
        $untrusted = match ($sigType) {
            self::ICA => StatusCode::CawgIcaUntrustedIssuer,
            X509IdentityCheck::SIG_TYPE => StatusCode::CawgX509CredentialUntrusted,
            default => null,
        };
        if ($untrusted === null) {
            return ValidationState::Invalid;
        }
        // both kinds by their §7.2 outcome (SPEC-095 amendment 28): trusted, or well-formed with an untrusted issuer
        // or certificate as the only failure (SPEC-095 amendment 4; SPEC-096 Q1, amendment 3)
        if ($failures === [] && in_array(StatusCode::CawgIdentityTrusted, $codes, true)) {
            return ValidationState::Trusted;
        }
        $onlyUntrusted = array_filter($failures, static fn (StatusCode $c): bool => $c !== $untrusted) === [];

        return $onlyUntrusted && in_array(StatusCode::CawgIdentityWellFormed, $codes, true) ? ValidationState::Valid : ValidationState::Invalid;
    }

    /**
     * A provider's name as one text (SPEC-095 amendment 44): the string, a language value object's `@value`, or the
     * value of a language map's first entry; null for anything else. The JSON report shows the map as signed.
     */
    private static function providerName(mixed $value): ?string
    {
        if (! $value instanceof \stdClass) {
            return self::text($value);
        }
        $map = get_object_vars($value);

        return self::text(array_key_exists('@value', $map) ? $map['@value'] : ($map === [] ? null : reset($map)));
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }
}
