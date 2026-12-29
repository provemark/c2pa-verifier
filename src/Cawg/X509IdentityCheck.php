<?php

declare(strict_types=1);

namespace Provemark\C2paVerifier\Cawg;

use Provemark\C2paVerifier\Cbor\CborDecoder;
use Provemark\C2paVerifier\Cbor\CborException;
use Provemark\C2paVerifier\Cose\CoseException;
use Provemark\C2paVerifier\Cose\CoseSign1;
use Provemark\C2paVerifier\Cose\SignatureVerifier;
use Provemark\C2paVerifier\Report\StatusCode;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Timestamp\TimestampCheck;
use Provemark\C2paVerifier\Timestamp\TimestampEvidence;
use Provemark\C2paVerifier\Timestamp\TimestampException;
use Provemark\C2paVerifier\Timestamp\TimestampHeader;
use Provemark\C2paVerifier\Trust\Certificate;
use Provemark\C2paVerifier\Trust\CertificateExtensions;
use Provemark\C2paVerifier\Trust\CertificateProfileCheck;
use Provemark\C2paVerifier\Trust\ChainCheck;
use Provemark\C2paVerifier\Trust\OcspCheck;
use Provemark\C2paVerifier\Trust\TrustAnchorSet;
use Provemark\C2paVerifier\Trust\TrustException;
use Provemark\C2paVerifier\Trust\TrustSettings;

/**
 * The COSE signature of a CAWG identity assertion whose sig_type is `cawg.x509.cose` (SPEC-096 AC3, AC4; CAWG
 * Identity Assertion 1.4 §8.2.2.1). The signature field is a COSE_Sign1 as a claim signature is one (SPEC-008,
 * with its bounds), with a detached payload: the bytes of `signer_payload` as the assertion holds them (§8.2.1,
 * decision 6). Its algorithm must be on C2PA §13.2's list (cawg.x509.algorithm.unsupported, and the signature is
 * not checked); then it is verified under the leaf of its x5chain (SPEC-009): cawg.x509.signature.validated or
 * cawg.x509.signature.mismatch, both failures rejecting the assertion.
 *
 * Trust (SPEC-096 AC1, AC2, AC5; §8.2.2.1, §8.2.4): the named actor's certificate must follow the profile of C2PA
 * §14.5 (SPEC-015) with the EKU id-kp-documentSigning, and its chain must reach an anchor of a "cawg" entry, walked
 * as a signer's is (SPEC-014) but over those anchors alone, never a C2PA one: cawg.x509.credential.trusted, else
 * cawg.x509.credential.untrusted, which does not reject the assertion (decisions 1 and 2). Every certificate of
 * x5chain must be valid at the manifest's trusted time stamp, else now: cawg.x509.signature.outside_validity, a
 * failure; without a trusted time stamp, cawg.x509.signature.inside_validity (§8.2.2.2, §8.2.2.4). The outcome
 * (§7.2, §9.3.1): cawg.identity.trusted or .well-formed, never beside a failure of the assertion (decision 7) and
 * never when the C2PA validation failed (§9.4.6). The identity's own time stamp counts first (§8.2.2.2, step 648).
 *
 * Revocation (SPEC-096 AC8; §8.2.2.3), from OCSP responses stapled in the identity's rVals header or held by
 * certificate-status assertions, never from a responder (decision 3): a CA of the chain revoked rejects the
 * assertion with cawg.x509.credential.untrusted; the named actor revoked is cawg.identity.credential_revoked, good
 * under the identity's attested time cawg.x509.ocsp.not_revoked, unknown cawg.x509.ocsp.unknown, and whatever
 * establishes neither cawg.x509.ocsp.skipped, the online check of §8.2.2.3.2 not made.
 *
 * @internal SPEC-025: not part of the public API. It may change, move or be removed in any release; the
 * contract is the classes named in the README.
 */
final readonly class X509IdentityCheck
{
    public const SIG_TYPE = 'cawg.x509.cose';

    /** id-kp-documentSigning, the EKU CAWG 1.4 §8.2.4 requires */
    public const EKU_DOCUMENT_SIGNING = '1.3.6.1.5.5.7.3.36';

    /** id-kp-emailProtection, the EKU of the interim trust model (CAWG 1.4 §8.2.4.1) */
    private const EKU_EMAIL_PROTECTION = '1.3.6.1.5.5.7.3.4';

    /** The last moment of the interim trust model: 31 December 2027 23:59:59 UTC (§8.2.4.1; 1.3 had 31 March 2027) */
    private const INTERIM_LAST = 1830297599;

    /** The six CA/Browser Forum S/MIME policies §8.2.4.1 accepts: organization-, sponsor- and individual-validated, multipurpose and strict */
    private const SMIME_POLICIES = ['2.23.140.1.5.2.2', '2.23.140.1.5.2.3', '2.23.140.1.5.3.2', '2.23.140.1.5.3.3', '2.23.140.1.5.4.2', '2.23.140.1.5.4.3'];

    public function __construct(
        private SignatureVerifier $signatures = new SignatureVerifier,
        private ChainCheck $chains = new ChainCheck,
        private CertificateProfileCheck $profile = new CertificateProfileCheck,
        private TimestampCheck $timestamps = new TimestampCheck,
        private OcspCheck $ocsp = new OcspCheck,
        private X509RevocationMemo $memo = new X509RevocationMemo,
    ) {}

    /**
     * @param  string  $url  the identity assertion's JUMBF URI (SPEC-095 AC12)
     * @param  string|null  $signerPayload  signerPayloadBytes(); null when they could not be located
     * @param  int|null  $at  the validation time; null = now
     * @param  int|null  $manifestTime  the time of the C2PA manifest's trusted time stamp, if any (§8.2.2.2)
     * @param  bool  $envelopeFailed  whether the envelope check found a failure (decision 7)
     * @param  bool  $manifestFailed  whether the C2PA validation failed (§9.4.6)
     * @param  list<array{0: string, 1: string}>  $extra  the store's certificate-status responses, each with the url of
     *                                                    its assertion (OcspCheck::assertionResponses, §8.2.2.3)
     * @param  list<TimestampEvidence>  $manifestStamps  the tokens the C2PA timestamp check judged for the identity's
     *                                                   manifest (SPEC-084), the claim signature's and those of a
     *                                                   time-stamp assertion (SPEC-064; SPEC-096 amendment 12)
     * @return list<ValidationStatus>
     */
    public function check(string $url, string $label, ?string $signerPayload, string $signature, ?TrustSettings $settings = null, ?int $at = null, ?int $manifestTime = null, bool $envelopeFailed = false, bool $manifestFailed = false, array $extra = [], array $manifestStamps = []): array
    {
        $statuses = $this->checked($url, $label, $signerPayload, $signature, $settings, $at, $manifestTime, $envelopeFailed, $manifestFailed, $extra, $manifestStamps);

        // §9.4.6: nothing in a failed manifest is vouched for; its failures still stand (SPEC-096 amendment 10)
        return $manifestFailed ? array_values(array_filter($statuses, static fn (ValidationStatus $s): bool => ! $s->code->isSuccess())) : $statuses;
    }

    /**
     * @param  list<array{0: string, 1: string}>  $extra
     * @param  list<TimestampEvidence>  $manifestStamps
     * @return list<ValidationStatus>
     */
    private function checked(string $url, string $label, ?string $signerPayload, string $signature, ?TrustSettings $settings, ?int $at, ?int $manifestTime, bool $envelopeFailed, bool $manifestFailed, array $extra, array $manifestStamps): array
    {
        $statuses = $this->signature($url, $label, $signerPayload, $signature);
        if (in_array($statuses[0]->code, [StatusCode::CawgX509AlgorithmUnsupported], true) || ! self::readable($signature)) {
            return $statuses;
        }
        $cose = CoseSign1::fromBytes($signature);
        if (! $cose->chainProtected) {
            return $statuses;   // the signature check refused it (amendment 14): no trust is judged for an unsigned chain
        }
        try {
            $chain = Certificate::chainOf($cose);
        } catch (TrustException $e) {
            return [...$statuses, new ValidationStatus(StatusCode::CawgX509CredentialUntrusted, $url, sprintf('a certificate in the x5chain of %s could not be read: %s', $label, $e->getMessage()))];
        }
        if ($chain === []) {
            return $statuses;   // the signature check said so
        }
        // the identity's own time stamp first, else the manifest's (§8.2.2.2), else the validation time
        [$stampStatuses, $ownTime] = $this->timeStamp($cose, $settings, $url, $label);
        if ($ownTime === null) {
            // no further source once the identity's own token passed (§8.2.2.2.1); else a time-stamp assertion's
            $stampStatuses = [...$stampStatuses, ...self::mappedStamps($manifestStamps, $url, $label)];
        }
        $stamped = $ownTime ?? $manifestTime;
        $time = $stamped ?? $at ?? time();
        $source = $ownTime !== null ? "the identity's own trusted time stamp" : ($manifestTime !== null ? "the manifest's trusted time stamp" : null);
        $rVals = self::rVals($cose);
        // what the store's responses say is kept for this list and these settings only (SPEC-095 amendment 41)
        $this->memo->for($extra, $settings);
        [$trust, $issuer, $anchored, $rejected] = $this->trust($chain, $settings, $url, $label, $time, $at ?? time(), $stamped, $rVals, $extra);
        $statuses = [
            ...$statuses, ...$stampStatuses, $trust, ...self::validity($chain, $url, $label, $time, $source),
            ...$this->revocation($chain, $trust->code === StatusCode::CawgX509CredentialTrusted, $issuer, $anchored, $rVals, $extra, $stamped, $at ?? time(), $url, $label),
        ];

        if ($rejected) {
            // a revoked CA revokes what it vouched for: the identity's own code, a failure, as for a revoked leaf
            // (§7.2, §8.2.2.3; SPEC-096 amendment 11), beside credential.untrusted, which says why
            $statuses[] = new ValidationStatus(StatusCode::CawgIdentityCredentialRevoked, $url, sprintf('the identity in %s was signed with a credential whose chain holds a revoked CA certificate: %s (CAWG 1.4 §7.2, §8.2.2.3)', $label, (string) preg_replace('/^the identity in .*? is rejected: a CA certificate of its chain is revoked \\(CAWG 1\\.4 §8\\.2\\.2\\.3\\): /', '', $trust->explanation ?? '')));

            return $statuses;
        }
        if ($envelopeFailed || $manifestFailed) {
            return $statuses;
        }
        foreach ($statuses as $status) {
            if ($status->code->isFailure() && $status->code !== StatusCode::CawgX509CredentialUntrusted) {
                return $statuses;
            }
        }
        $trusted = array_filter($statuses, static fn (ValidationStatus $s): bool => $s->code === StatusCode::CawgX509CredentialTrusted) !== [];

        return [...$statuses, $trusted
            ? new ValidationStatus(StatusCode::CawgIdentityTrusted, $url, sprintf('the identity in %s is validated and its named actor trusted through a "cawg" trust anchor (CAWG 1.4 §7.2, §9.3.1)', $label))
            : new ValidationStatus(StatusCode::CawgIdentityWellFormed, $url, sprintf('the identity in %s is validated, but no root of trust was found for its named actor (CAWG 1.4 §7.2, §9.3.1)', $label))];
    }

    /**
     * The signature and its algorithm alone (AC3, AC4).
     *
     * @return non-empty-list<ValidationStatus>
     */
    private function signature(string $url, string $label, ?string $signerPayload, string $signature): array
    {
        try {
            $cose = CoseSign1::fromBytes($signature);
        } catch (CoseException $e) {
            return [new ValidationStatus(StatusCode::CawgX509SignatureMismatch, $url, sprintf('the signature of %s is not a COSE_Sign1 this verifier can check (CAWG 1.4 §8.2.2.1): %s', $label, $e->getMessage()))];
        }
        if ($cose->chain === []) {
            return [new ValidationStatus(StatusCode::CawgX509SignatureMismatch, $url, sprintf('the signature of %s has no x5chain, so there is no certificate to check it under (CAWG 1.4 §8.2.2.1)', $label))];
        }
        if (! $cose->chainProtected) {
            // signed as a C2PA 2.x claim is (§8.2.1; C2PA 2.4 §10.3.2.4, §13.2): an unsigned chain binds no signer
            // (SPEC-047, SPEC-096 amendment 14)
            return [new ValidationStatus(StatusCode::CawgX509SignatureMismatch, $url, sprintf('the x5chain of %s is in the unprotected header, so its signature does not cover which certificate signed (CAWG 1.4 §8.2.1, C2PA 2.4 §13.2)', $label))];
        }
        if ($signerPayload === null) {
            return [new ValidationStatus(StatusCode::CawgX509SignatureMismatch, $url, sprintf('the bytes of signer_payload in %s could not be located, so its signature cannot be checked (CAWG 1.4 §8.2.1)', $label))];
        }
        try {
            $verifies = $this->signatures->verify($cose, $signerPayload);
        } catch (CoseException $e) {
            if ($e->status === StatusCode::AlgorithmUnsupported) {
                return [new ValidationStatus(StatusCode::CawgX509AlgorithmUnsupported, $url, sprintf('the signature of %s uses alg %d, which is not on the allowed or deprecated list of C2PA §13.2 (CAWG 1.4 §8.2.2.1)', $label, $cose->alg))];
            }

            return [new ValidationStatus(StatusCode::CawgX509SignatureMismatch, $url, sprintf('the signature of %s cannot be checked under the leaf certificate (CAWG 1.4 §8.2.2.1): %s', $label, $e->getMessage()))];
        }

        return $verifies
            ? [new ValidationStatus(StatusCode::CawgX509SignatureValidated, $url, sprintf('the signature of %s verifies over signer_payload under the leaf certificate (alg %d, %d certificates in x5chain)', $label, $cose->alg, count($cose->chain)))]
            : [new ValidationStatus(StatusCode::CawgX509SignatureMismatch, $url, sprintf('the signature of %s does not verify over signer_payload under the leaf certificate (alg %d)', $label, $cose->alg))];
    }

    private static function readable(string $signature): bool
    {
        try {
            CoseSign1::fromBytes($signature);
        } catch (CoseException) {
            return false;
        }

        return true;
    }

    /**
     * The profile with documentSigning, then the walk to a "cawg" anchor (§8.2.2.1, §8.2.4). Only the "cawg" entries
     * count, and only their anchors and dates: their trust_config does not widen the EKU, as c2patool 0.29.1 (step
     * 646). The validity of each certificate is validity()'s, so the profile's own expiry is left out here. A leaf
     * with emailProtection and without documentSigning is held to the interim model (§8.2.4.1) instead.
     *
     * @param  non-empty-list<Certificate>  $chain
     * @param  int  $at  the time the chain is judged at: the manifest's trusted time, else the validation time
     * @param  int  $validation  the validation time
     * @param  int|null  $stamped  the trusted time stamp, if any
     * @param  array<string, mixed>  $rVals  the identity's rVals header, for a response about a CA (§8.2.2.3)
     * @param  list<array{0: string, 1: string}>  $extra  the store's certificate-status responses, about a CA too
     *                                                    (§8.2.2.3, §8.2.2.3.1; SPEC-096 amendment 13)
     * @return array{0: ValidationStatus, 1: Certificate|null, 2: bool, 3: bool} the status; for a trusted certificate
     *                                                                           the issuer the walk verified and whether a trust anchor binds it; whether
     *                                                                           a revoked CA rejects the assertion
     */
    private function trust(array $chain, ?TrustSettings $settings, string $url, string $label, int $at, int $validation, ?int $stamped, array $rVals, array $extra = []): array
    {
        $eku = self::EKU_DOCUMENT_SIGNING;
        $interim = null;   // why the interim model does not apply, when the leaf asks for it
        $leafEkus = $chain[0]->extendedKeyUsage ?? [];
        if (! in_array(self::EKU_DOCUMENT_SIGNING, $leafEkus, true) && in_array(self::EKU_EMAIL_PROTECTION, $leafEkus, true)) {
            $interim = self::interimRefusal($chain[0], $validation, $stamped);
            if ($interim === null) {
                $eku = self::EKU_EMAIL_PROTECTION;
            }
        }
        $faults = array_values(array_filter(
            $this->profile->checkLeaf($chain[0], null, $at, $url, [$eku]),
            static fn (ValidationStatus $s): bool => $s->code !== StatusCode::SigningCredentialExpired,
        ));
        if ($faults !== []) {
            return $this->untrusted(new ValidationStatus(StatusCode::CawgX509CredentialUntrusted, $url, sprintf(
                'the certificate of %s is untrusted: it does not follow the certificate profile of C2PA §14.5 with the EKU %s (%s; CAWG 1.4 §%s): %s%s',
                $label,
                $eku === self::EKU_DOCUMENT_SIGNING ? 'id-kp-documentSigning' : 'id-kp-emailProtection',
                $eku,
                $eku === self::EKU_DOCUMENT_SIGNING ? '8.2.4' : '8.2.4.1',
                implode('; ', array_map(static fn (ValidationStatus $s): string => (string) preg_replace('/^signing certificate invalid: /', '', $s->explanation ?? ''), $faults)),
                $interim === null ? '' : '; the interim model of §8.2.4.1 does not apply: '.$interim,
            )), $chain, $at, $rVals, $extra, $url, $label, $settings);
        }
        $through = $eku === self::EKU_EMAIL_PROTECTION
            ? sprintf(' (under the interim S/MIME model of CAWG 1.4 §8.2.4.1: emailProtection with the policy %s, %s)', implode(', ', array_intersect(CertificateExtensions::policiesOf($chain[0]->x509->extensions) ?? [], self::SMIME_POLICIES)), $validation <= self::INTERIM_LAST ? 'validated on or before '.gmdate('Y-m-d\TH:i:s\Z', self::INTERIM_LAST) : 'a trusted time stamp of '.gmdate('Y-m-d\TH:i:s\Z', (int) $stamped))
            : '';
        $sets = [];
        foreach ($settings === null || ! $settings->verifyTrust ? [] : $settings->anchorSets as $set) {
            if ($set->kind === TrustAnchorSet::CAWG && $set->anchors !== []) {
                // walked as a "manifest" entry is: its anchors and their dates, nothing else of it
                $sets[] = new TrustAnchorSet(TrustAnchorSet::MANIFEST, $set->anchors, [], [], $set->uri, $set->windows, $set->reasons, $set->identity);
            }
        }
        if ($sets === []) {
            return $this->untrusted(new ValidationStatus(StatusCode::CawgX509CredentialUntrusted, $url, sprintf('the certificate of %s is untrusted: no "cawg" trust anchor is configured (CAWG 1.4 §8.2.4); a C2PA anchor never anchors an identity', $label)), $chain, $at, $rVals, $extra, $url, $label, $settings);
        }
        $anchorSettings = new TrustSettings([], [], [], true, $sets);
        [[$walk], $anchor, $issuer] = $this->chains->walk($chain, $anchorSettings, $url, $at);
        if ($walk->code !== StatusCode::SigningCredentialTrusted) {
            return $this->untrusted(new ValidationStatus(StatusCode::CawgX509CredentialUntrusted, $url, sprintf('the certificate of %s is untrusted under the "cawg" trust anchors: %s', $label, (string) preg_replace('/^signing certificate untrusted: /', '', $walk->explanation ?? ''))), $chain, $at, $rVals, $extra, $url, $label, $settings);
        }
        // a CA of the path revoked at the trusted time, else now, by a stapled response rejects the assertion
        // (§8.2.2.3): the same walk, now offered the identity's rVals (SPEC-066's reading of a response about a CA)
        if ($rVals !== []) {
            [[$again]] = $this->chains->walk($chain, $anchorSettings, $url, $at, $rVals);
            if ($again->code !== StatusCode::SigningCredentialTrusted) {
                return [new ValidationStatus(StatusCode::CawgX509CredentialUntrusted, $url, sprintf('the identity in %s is rejected: a CA certificate of its chain is revoked (CAWG 1.4 §8.2.2.3): %s', $label, (string) preg_replace('/^signing certificate untrusted: /', '', $again->explanation ?? ''))), null, false, true];
            }
        }
        // and the responses the store's certificate-status assertions hold, as for the leaf (§8.2.2.3.1; amendment 13)
        if ($extra !== []) {
            // every one of them, however many the store holds (amendment 17): a limit let added ones hide a revoking
            // one; read once per chain and time, for they are the same for every identity of the store
            $key = implode('', array_map(static fn (Certificate $c): string => $c->sha256, $chain)).pack('J', $at);
            if (! isset($this->memo->walks[$key])) {
                [[$again]] = $this->chains->walk($chain, $anchorSettings, $url, $at, [], null, $extra);
                $this->memo->walks[$key] = [$again->code === StatusCode::SigningCredentialTrusted, (string) preg_replace('/^signing certificate untrusted: /', '', $again->explanation ?? '')];
            }
            [$held, $why] = $this->memo->walks[$key];
            if (! $held) {
                // the explanation names the assertion that holds the revoking response
                return [new ValidationStatus(StatusCode::CawgX509CredentialUntrusted, $url, sprintf('the identity in %s is rejected: a CA certificate of its chain is revoked (CAWG 1.4 §8.2.2.3): %s', $label, $why)), null, false, true];
            }
        }

        return [
            new ValidationStatus(StatusCode::CawgX509CredentialTrusted, $url, sprintf('the certificate of %s is trusted%s: %s', $label, $through, (string) preg_replace('/^signing certificate trusted: /', '', $walk->explanation ?? ''))),
            $issuer,
            $anchor !== null && $anchor->depth >= 1,
            false,
        ];
    }

    /**
     * An untrusted identity, unless a CA of its x5chain is revoked (§8.2.2.3; SPEC-096 amendment 18): with no anchor
     * to walk to, each CA whose issuer is in the x5chain too is read, with that issuer as the responder's, against
     * the identity's rVals and every response of the store's certificate-status assertions. A verified revoked
     * rejects the identity, as with an anchor; a good proves nothing without one (SPEC-030 amendment 6). The x5chain
     * is in the signed header, so a revoked found through it harms only whoever signed.
     *
     * @param  list<Certificate>  $chain
     * @param  array<string, mixed>  $rVals
     * @param  list<array{0: string, 1: string}>  $extra
     * @return array{0: ValidationStatus, 1: null, 2: false, 3: bool}
     */
    private function untrusted(ValidationStatus $status, array $chain, int $at, array $rVals, array $extra, string $url, string $label, ?TrustSettings $settings): array
    {
        if (count($chain) < 2 || ($rVals === [] && $extra === [])) {
            return [$status, null, false, false];
        }
        $path = array_reverse($chain);   // the top first, the leaf last, as a walk's path
        $why = $rVals === [] ? null : $this->ocsp->revokedCa($rVals, $path, $at);
        if ($why === null && $extra !== []) {
            // read once per chain and time for all identities of the store (amendment 17)
            $key = 'u'.implode('', array_map(static fn (Certificate $c): string => $c->sha256, $chain)).pack('J', $at);
            $this->memo->walks[$key] ??= [false, (string) $this->ocsp->revokedCa([], $path, $at, $extra)];
            $why = $this->memo->walks[$key][1] === '' ? null : $this->memo->walks[$key][1];
        }
        $explanation = (string) preg_replace('/^the certificate of .*? is untrusted: /', '', $status->explanation ?? '');
        if ($why !== null) {
            return [new ValidationStatus(StatusCode::CawgX509CredentialUntrusted, $url, sprintf('the identity in %s is rejected: a CA certificate of its chain is revoked (CAWG 1.4 §8.2.2.3): %s; it is untrusted besides: %s', $label, $why, $explanation)), null, false, true];
        }
        $top = $path[0];
        if ($top->isCa && ! $top->signedBy($top)) {
            return [new ValidationStatus(StatusCode::CawgX509CredentialUntrusted, $url, sprintf('%s; the revocation of the CA certificate %s is not established: its issuer is not in the x5chain, so no response can be matched to it', $status->explanation ?? '', $top->subjectCn())), null, false, false];
        }

        return [$status, null, false, false];
    }

    /**
     * The named actor's revocation (§8.2.2.3, §8.2.2.3.1), from the stored responses about it, read against the
     * issuer the walk verified for a trusted certificate, else x5chain's second (as SPEC-030 reads a signer's). A
     * revoked one, not removeFromCRL, with its revocation at or before the attested time (else the validation time),
     * rejects the assertion whatever order the responses come in and however old it is: a revocation stands once
     * made, as SPEC-030 holds for a signer, where §8.2.2.3.1 also asks it to be current (failing closed). Then a
     * good one (or removeFromCRL) needs the attested time: no earlier than thisUpdate is the validation time, and the
     * attested time before nextUpdate (or producedAt + 24 hours). An issuer that only
     * its signature on the actor proves gives no good (SPEC-030 amendment 6). Otherwise skipped, beside unknown when
     * a response said so: the online query of §8.2.2.3.2 is not made.
     *
     * @param  non-empty-list<Certificate>  $chain
     * @param  array<string, mixed>  $rVals
     * @param  list<array{0: string, 1: string}>  $extra
     * @return non-empty-list<ValidationStatus>
     */
    private function revocation(array $chain, bool $trusted, ?Certificate $verified, bool $anchored, array $rVals, array $extra, ?int $stamped, int $now, string $url, string $label): array
    {
        $when = static fn (?int $t): string => $t === null ? 'an unknown time' : gmdate('Y-m-d\TH:i:s\Z', $t);
        $skipped = static fn (string $why): ValidationStatus => new ValidationStatus(StatusCode::CawgX509OcspSkipped, $url, sprintf(
            'the revocation of the certificate of %s is not established: %s; this verifier asks no OCSP responder (CAWG 1.4 §8.2.2.3.2)', $label, $why,
        ));
        if ($rVals === [] && $extra === []) {
            return [$skipped('no OCSP response is stapled in its rVals header or held by a certificate-status assertion')];
        }
        $issuer = $trusted ? $verified : ($chain[1] ?? null);
        if ($issuer === null) {
            return [$skipped($trusted
                ? 'the chain walk verified no issuer for it, so no response can be matched to it'
                : sprintf('its issuer is not in the x5chain (%d certificate(s)), so no response can be matched to it', count($chain)))];
        }
        // its own stapled responses, then the store's, these read once per leaf and issuer (amendment 17)
        [$found, $reasons] = $this->ocsp->readings($rVals, $chain[0], $issuer);
        if ($extra !== []) {
            $key = $chain[0]->sha256.$issuer->sha256;
            if (! isset($this->memo->readings[$key])) {
                // the reasons bounded as for a signer (SPEC-066 amendment 4; SPEC-096 amendment 19): the store can
                // hold any number of responses, and each identity names them in its own explanation
                [$stored, $all] = $this->ocsp->readings([], $chain[0], $issuer, $extra);
                $this->memo->readings[$key] = [$stored, array_slice($all, 0, OcspCheck::MAX_SHOWN), max(0, count($all) - OcspCheck::MAX_SHOWN)];
            }
            [$stored, $storedReasons, $more] = $this->memo->readings[$key];
            $reasons = [...$reasons, ...$storedReasons, ...($more > 0 ? [sprintf('and %d more', $more)] : [])];
            $found = [...$found, ...$stored];
        }
        $judged = $stamped ?? $now;
        $at = $stamped === null ? 'the validation time '.$when($now).', without a trusted time stamp' : 'the trusted time stamp '.$when($stamped);
        $end = self::responseEnd(...);
        $from = self::responseFrom(...);
        // §8.2.2.3.1: the validation time no earlier than thisUpdate, the attested time before the response ends
        $current = static fn (int $thisUpdate, int $ends): bool => $stamped !== null && $now >= $thisUpdate && $stamped < $ends;
        foreach ($found as $r) {
            if ($r['status'] !== 'revoked' || $r['reason'] === OcspCheck::REASON_REMOVE_FROM_CRL) {
                continue;
            }
            if ($r['revokedAt'] !== null && $r['revokedAt'] > $judged) {
                $reasons[] = sprintf('a response %s revokes it at %s, after %s', $from($r), $when($r['revokedAt']), $at);

                continue;
            }

            return [new ValidationStatus(StatusCode::CawgIdentityCredentialRevoked, $url, sprintf(
                'the certificate %s (serial %s) of %s was revoked at %s (%s), as %s answered on %s in a response %s, judged at %s (CAWG 1.4 §8.2.2.3)',
                $chain[0]->subjectCn(), $chain[0]->serialDecimal, $label, $when($r['revokedAt']), $r['reasonName'], $r['responder'], $when($r['producedAt']), $from($r), $at,
            ))];
        }
        $unknown = null;
        foreach ($found as $r) {
            $good = $r['status'] === 'good' || ($r['status'] === 'revoked' && $r['reason'] === OcspCheck::REASON_REMOVE_FROM_CRL);
            if ($r['status'] === 'unknown') {
                $unknown ??= new ValidationStatus(StatusCode::CawgX509OcspUnknown, $url, sprintf('%s does not know the status of %s (serial %s) of %s, in a response %s', $r['responder'], $chain[0]->subjectCn(), $chain[0]->serialDecimal, $label, $from($r)));
                $reasons[] = sprintf('a response %s answers unknown', $from($r));
            } elseif ($good && $stamped === null) {
                $reasons[] = sprintf('a %s response %s establishes it only under a trusted time stamp of the identity assertion (CAWG 1.4 §8.2.2.3.1)', $r['status'] === 'good' ? 'good' : 'removeFromCRL', $from($r));
            } elseif ($good && ! $current($r['thisUpdate'], $end($r))) {
                $reasons[] = sprintf('a good response %s, valid from %s to %s, is not current for the validation time %s and %s (CAWG 1.4 §8.2.2.3.1)', $from($r), $when($r['thisUpdate']), $when($end($r)), $when($now), $at);
            } elseif ($good && $trusted && ! $anchored) {
                $reasons[] = sprintf('a good response %s comes from an issuer proven only by its signature on the certificate, not by a trust anchor', $from($r));
            } elseif ($good) {
                return [new ValidationStatus(StatusCode::CawgX509OcspNotRevoked, $url, sprintf(
                    '%s answered %s for %s (serial %s) of %s on %s, valid from %s to %s, in a response %s; not revoked at %s (CAWG 1.4 §8.2.2.3.1)',
                    $r['responder'], $r['status'] === 'good' ? 'good' : 'removeFromCRL', $chain[0]->subjectCn(), $chain[0]->serialDecimal, $label, $when($r['producedAt']), $when($r['thisUpdate']), $when($end($r)), $from($r), $at,
                ))];
            }
        }
        $skip = $skipped($reasons === [] ? 'no response was found' : implode('; ', $reasons));

        return $unknown === null ? [$skip] : [$unknown, $skip];
    }

    /**
     * When a response stops being current: its nextUpdate, else 24 hours after its producedAt (C2PA 2.4 §15.9.1)
     *
     * @param  array{nextUpdate: int|null, producedAt: int}  $response
     */
    private static function responseEnd(array $response): int
    {
        return $response['nextUpdate'] ?? $response['producedAt'] + 86400;
    }

    /** @param  array{from: string|null}  $response */
    private static function responseFrom(array $response): string
    {
        return $response['from'] === null ? 'stapled in its rVals header' : 'held by '.$response['from'];
    }

    /**
     * The identity's rVals header as a header map of its own, from the unprotected bucket, else the protected one;
     * empty when neither has one.
     *
     * @return array<string, mixed>
     */
    private static function rVals(CoseSign1 $cose): array
    {
        foreach ([$cose->unprotected, $cose->protected] as $bucket) {
            if (array_key_exists('rVals', $bucket)) {
                return ['rVals' => $bucket['rVals']];
            }
        }

        return [];
    }

    /**
     * The identity's own time stamp (CAWG 1.4 §8.2.2.2): a sigTst2 header in either bucket (§8.2.1; amendment 20), one token, judged as the
     * claim's is (SPEC-017: the CMS signature, the imprint over the identity's signature, the TSA's validity and
     * its chain to a TSA anchor), its codes renamed cawg.x509.time_stamp.*, all informational. Its time counts only
     * when it is trusted and validated; otherwise neither of those two codes is given and the stamp is ignored. A
     * v1 sigTst is never valid (§8.2.1, §8.2.2.2): malformed, beside whatever sigTst2 gives.
     *
     * @return array{0: list<ValidationStatus>, 1: int|null} the codes and the trusted time, if any
     */
    private function timeStamp(CoseSign1 $cose, ?TrustSettings $settings, string $url, string $label): array
    {
        $malformed = static fn (string $why): ValidationStatus => new ValidationStatus(StatusCode::CawgX509TimeStampMalformed, $url, sprintf('the time stamp of %s is ignored: %s', $label, $why));
        $statuses = [];
        if (array_key_exists('sigTst', $cose->protected) || array_key_exists('sigTst', $cose->unprotected)) {
            $statuses[] = $malformed('it carries a v1 time stamp (sigTst), which an identity assertion must not (CAWG 1.4 §8.2.1) and a validator holds invalid (§8.2.2.2)');
        }
        // "headers" are the union of both buckets, and a header MAY appear in either (CAWG 1.4 §8.2.1; amendment 20,
        // which takes back amendment 15): one in both is malformed, for no rule says which counts
        $buckets = array_values(array_filter([$cose->protected, $cose->unprotected], static fn (array $bucket): bool => array_key_exists('sigTst2', $bucket)));
        if ($buckets === []) {
            return [$statuses, null];
        }
        if (count($buckets) === 2) {
            return [[...$statuses, $malformed('sigTst2 is in both the protected and the unprotected header')], null];
        }
        try {
            $header = TimestampHeader::fromUnprotected(['sigTst2' => $buckets[0]['sigTst2']]);
        } catch (TimestampException $e) {
            return [[...$statuses, $malformed($e->getMessage())], null];
        }
        if ($header === null) {
            return [$statuses, null];
        }
        if (count($header->tokens) > 1) {
            return [[...$statuses, $malformed(sprintf('its sigTst2 header carries %d tokens, where CAWG 1.4 §8.2.2.2.1 expects one', count($header->tokens)))], null];
        }
        $result = $this->timestamps->checkHeader($header, $cose, '', $settings, $url);
        $trusted = $result->trustedTime();
        $judged = [];
        foreach ($result->statuses as $status) {
            $code = match ($status->code) {
                StatusCode::TimeStampTrusted => StatusCode::CawgX509TimeStampTrusted,
                StatusCode::TimeStampValidated => StatusCode::CawgX509TimeStampValidated,
                StatusCode::TimeStampMismatch => StatusCode::CawgX509TimeStampMismatch,
                StatusCode::TimeStampUntrusted => StatusCode::CawgX509TimeStampUntrusted,
                StatusCode::TimeStampOutsideValidity => StatusCode::CawgX509TimeStampOutsideValidity,
                default => StatusCode::CawgX509TimeStampMalformed,
            };
            // trusted and validated only together, for a time stamp that counts (§8.2.2.2.2)
            if ($trusted === null && in_array($code, [StatusCode::CawgX509TimeStampTrusted, StatusCode::CawgX509TimeStampValidated], true)) {
                continue;
            }
            $judged[] = new ValidationStatus($code, $url, sprintf('the time stamp of %s%s: %s', $label, $trusted === null ? ' is ignored' : '', $status->explanation));
        }
        if ($trusted === null && $judged === []) {
            $judged[] = new ValidationStatus(StatusCode::CawgX509TimeStampUntrusted, $url, sprintf('the time stamp of %s is ignored: its TSA is not trusted, as trust is not verified (CAWG 1.4 §8.2.2.2.2)', $label));
        }

        return [[...$statuses, ...$judged], $trusted];
    }

    /**
     * The cawg.x509.time_stamp.* codes for the token a time-stamp assertion holds for the identity's manifest
     * (CAWG 1.4 §8.2.2.2.1, §8.2.2.2.2; SPEC-096 amendment 12): trusted and validated for the one that gave the
     * manifest its time; for each one tried and refused, the informational code of its fault, and it is ignored.
     * Nothing when the claim signature's own token gave the time: §8.2.2.2 names it a source, but §8.2.2.2.1 and
     * §8.2.2.2.2 give it no code (as c2pa-rs).
     *
     * @param  list<TimestampEvidence>  $stamps
     * @return list<ValidationStatus>
     */
    private static function mappedStamps(array $stamps, string $url, string $label): array
    {
        foreach ($stamps as $stamp) {
            if ($stamp->outcome === TimestampEvidence::USED && $stamp->source !== TimestampEvidence::ASSERTION) {
                return [];
            }
        }
        $statuses = [];
        foreach ($stamps as $stamp) {
            if ($stamp->source !== TimestampEvidence::ASSERTION || $stamp->outcome === TimestampEvidence::NOT_TRIED) {
                continue;
            }
            $where = sprintf('the time stamp %s holds for the manifest of %s', self::shownUrl($stamp->url), $label);
            if ($stamp->outcome === TimestampEvidence::USED) {
                return [
                    new ValidationStatus(StatusCode::CawgX509TimeStampTrusted, $url, sprintf('%s: its TSA is trusted (CAWG 1.4 §8.2.2.2.1, §8.2.2.2.2)', $where)),
                    new ValidationStatus(StatusCode::CawgX509TimeStampValidated, $url, sprintf('%s: validated, its time used (CAWG 1.4 §8.2.2.2.1, §8.2.2.2.2)', $where)),
                ];
            }
            $codes = array_map(static fn (StatusCode $code): string => $code->value, $stamp->codes);
            $code = match (true) {
                in_array(StatusCode::TimeStampMismatch, $stamp->codes, true) => StatusCode::CawgX509TimeStampMismatch,
                in_array(StatusCode::TimeStampUntrusted, $stamp->codes, true) => StatusCode::CawgX509TimeStampUntrusted,
                in_array(StatusCode::TimeStampOutsideValidity, $stamp->codes, true) => StatusCode::CawgX509TimeStampOutsideValidity,
                default => StatusCode::CawgX509TimeStampMalformed,
            };
            $statuses[] = new ValidationStatus($code, $url, sprintf('%s is ignored: %s (CAWG 1.4 §8.2.2.2.2)', $where, $codes === [] ? 'it could not be read' : implode(', ', $codes)));
        }

        return $statuses;
    }

    /** A URL from the file for an explanation: printable ASCII only, at most 256 bytes. */
    private static function shownUrl(string $url): string
    {
        $clean = (string) preg_replace('/[^\x20-\x7E]/', '?', $url);

        return strlen($clean) > 256 ? substr($clean, 0, 256).'…' : $clean;
    }

    /**
     * Why the interim model of §8.2.4.1 does not admit $leaf, which has emailProtection; null when it does: validated
     * on or before 31 December 2027 23:59:59 UTC or a trusted time stamp on or before it, and one of the six S/MIME
     * policies. A certificatePolicies extension that is empty, doubled or unreadable admits nothing (as c2pa-rs).
     */
    private static function interimRefusal(Certificate $leaf, int $validation, ?int $stamped): ?string
    {
        $last = gmdate('Y-m-d\TH:i:s\Z', self::INTERIM_LAST);
        if ($validation > self::INTERIM_LAST && ($stamped === null || $stamped > self::INTERIM_LAST)) {
            return $stamped === null
                ? sprintf('the validation time %s is after %s and there is no trusted time stamp', gmdate('Y-m-d\TH:i:s\Z', $validation), $last)
                : sprintf('the validation time %s and the trusted time stamp %s are both after %s', gmdate('Y-m-d\TH:i:s\Z', $validation), gmdate('Y-m-d\TH:i:s\Z', $stamped), $last);
        }
        try {
            $policies = CertificateExtensions::policiesOf($leaf->x509->extensions);
        } catch (TrustException $e) {
            return $e->getMessage();
        }
        if ($policies === null) {
            return 'the certificate has no certificatePolicies extension, so none of the six S/MIME policies';
        }

        return array_intersect($policies, self::SMIME_POLICIES) === []
            ? sprintf('its certificate policies (%s) hold none of the six S/MIME policies it accepts (%s); Mailbox-validated and legacy policies are not among them', implode(', ', $policies), implode(', ', self::SMIME_POLICIES))
            : null;
    }

    /**
     * Every certificate of x5chain valid at $at (§8.2.2.4): outside_validity names the first that is not; without
     * a trusted time stamp, inside_validity when all are.
     *
     * @param  non-empty-list<Certificate>  $chain
     * @return list<ValidationStatus>
     */
    private static function validity(array $chain, string $url, string $label, int $at, ?string $source): array
    {
        foreach ($chain as $certificate) {
            if ($at < $certificate->validFrom || $at > $certificate->validTo) {
                return [new ValidationStatus(StatusCode::CawgX509SignatureOutsideValidity, $url, sprintf(
                    'the certificate %s in the x5chain of %s is %s at %s (%s): valid from %s to %s (CAWG 1.4 §8.2.2.2)',
                    $certificate->subjectCn(),
                    $label,
                    $at < $certificate->validFrom ? 'not yet valid' : 'expired',
                    gmdate('Y-m-d\TH:i:s\Z', $at),
                    $source ?? 'the validation time, no trusted time stamp',
                    gmdate('Y-m-d\TH:i:s\Z', $certificate->validFrom),
                    gmdate('Y-m-d\TH:i:s\Z', $certificate->validTo),
                ))];
            }
        }

        return $source !== null ? [] : [new ValidationStatus(StatusCode::CawgX509SignatureInsideValidity, $url, sprintf('no trusted time stamp, and every certificate in the x5chain of %s is valid at the validation time %s', $label, gmdate('Y-m-d\TH:i:s\Z', $at)))];
    }

    /**
     * The signature of an identity assertion whose envelope parses and whose sig_type is `cawg.x509.cose`; null
     * for any other.
     */
    public static function signatureOf(mixed $data): ?string
    {
        try {
            $assertion = IdentityAssertion::fromData($data);
        } catch (CawgException) {
            return null;
        }

        return $assertion->sigType === self::SIG_TYPE ? $assertion->signature : null;
    }

    /**
     * The bytes of the `signer_payload` entry of an identity assertion's CBOR content, exactly as held (decision 6:
     * what was signed is what is there, never a re-encoding). Null when $cbor is not one definite-length map with
     * text keys and nothing after it, or holds the key not once.
     */
    public static function signerPayloadBytes(?string $cbor): ?string
    {
        if ($cbor === null || $cbor === '') {
            return null;
        }
        $initial = ord($cbor[0]);
        if ($initial >> 5 !== 5) {
            return null;
        }
        $count = $initial & 0x1F;
        $offset = 1;
        if ($count === 24 || $count === 25) {
            $width = $count === 24 ? 1 : 2;
            if (strlen($cbor) < 1 + $width) {
                return null;
            }
            $count = (int) hexdec(bin2hex(substr($cbor, 1, $width)));
            $offset += $width;
        } elseif ($count > 23) {
            return null;   // an indefinite map (31), or a count no identity assertion comes near
        }
        $decoder = new CborDecoder;
        $found = null;
        try {
            for ($i = 0; $i < $count; $i++) {
                // walked in place: a copy of the rest per pair made this quadratic (step 671)
                [$key, $offset] = $decoder->decodePrefix($cbor, null, $offset);
                [, $end] = $decoder->decodePrefix($cbor, null, $offset);
                if ($key === 'signer_payload') {
                    if ($found !== null) {
                        return null;
                    }
                    $found = substr($cbor, $offset, $end - $offset);
                }
                $offset = $end;
            }
        } catch (CborException) {
            return null;
        }

        return $offset === strlen($cbor) ? $found : null;
    }
}
