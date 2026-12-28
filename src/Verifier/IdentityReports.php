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

            return new IdentityReport(
                $manifest, $label, $sigType, $state, $roles,
                issuer: self::issuerOf($credential),
                validFrom: self::text($credential->validFrom ?? null),
                validUntil: self::text($credential->validUntil ?? null),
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
                self::text($entry->method ?? null), self::text($provider->id ?? null), self::text($provider->name ?? null),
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
        [$valid, $untrusted] = match ($sigType) {
            self::ICA => [StatusCode::CawgIcaCredentialValid, StatusCode::CawgIcaUntrustedIssuer],
            X509IdentityCheck::SIG_TYPE => [StatusCode::CawgIdentityTrusted, StatusCode::CawgX509CredentialUntrusted],
            default => [null, null],
        };
        if ($valid === null) {
            return ValidationState::Invalid;
        }
        if ($failures === [] && in_array($valid, $codes, true)) {
            return ValidationState::Trusted;
        }
        // an untrusted issuer or certificate alone (SPEC-095 amendment 4; SPEC-096 Q1, amendment 3); an ICA has no
        // code for that state but the failure, an X.509 identity has its outcome, well-formed
        $onlyUntrusted = array_filter($failures, static fn (StatusCode $c): bool => $c !== $untrusted) === [];
        $formed = $sigType === self::ICA ? $failures !== [] : in_array(StatusCode::CawgIdentityWellFormed, $codes, true);

        return $onlyUntrusted && $formed ? ValidationState::Valid : ValidationState::Invalid;
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }
}
