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
use Provemark\C2paVerifier\Timestamp\TimestampException;
use Provemark\C2paVerifier\Timestamp\TimestampHeader;
use Provemark\C2paVerifier\Trust\Certificate;
use Provemark\C2paVerifier\Trust\CertificateExtensions;
use Provemark\C2paVerifier\Trust\CertificateProfileCheck;
use Provemark\C2paVerifier\Trust\ChainCheck;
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
 * never when the C2PA validation failed (§9.4.6). The identity's own time stamp and revocation are later steps.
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
    ) {}

    /**
     * @param  string  $url  the identity assertion's JUMBF URI (SPEC-095 AC12)
     * @param  string|null  $signerPayload  signerPayloadBytes(); null when they could not be located
     * @param  int|null  $at  the validation time; null = now
     * @param  int|null  $manifestTime  the time of the C2PA manifest's trusted time stamp, if any (§8.2.2.2)
     * @param  bool  $envelopeFailed  whether the envelope check found a failure (decision 7)
     * @param  bool  $manifestFailed  whether the C2PA validation failed (§9.4.6)
     * @return list<ValidationStatus>
     */
    public function check(string $url, string $label, ?string $signerPayload, string $signature, ?TrustSettings $settings = null, ?int $at = null, ?int $manifestTime = null, bool $envelopeFailed = false, bool $manifestFailed = false): array
    {
        $statuses = $this->signature($url, $label, $signerPayload, $signature);
        if (in_array($statuses[0]->code, [StatusCode::CawgX509AlgorithmUnsupported], true) || ! self::readable($signature)) {
            return $statuses;
        }
        $cose = CoseSign1::fromBytes($signature);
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
        $stamped = $ownTime ?? $manifestTime;
        $time = $stamped ?? $at ?? time();
        $source = $ownTime !== null ? "the identity's own trusted time stamp" : ($manifestTime !== null ? "the manifest's trusted time stamp" : null);
        $statuses = [...$statuses, ...$stampStatuses, $this->trust($chain, $settings, $url, $label, $time, $at ?? time(), $stamped), ...self::validity($chain, $url, $label, $time, $source)];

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
     * @param  int|null  $stamped  the manifest's trusted time stamp, if any
     */
    private function trust(array $chain, ?TrustSettings $settings, string $url, string $label, int $at, int $validation, ?int $stamped): ValidationStatus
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
            return new ValidationStatus(StatusCode::CawgX509CredentialUntrusted, $url, sprintf(
                'the certificate of %s is untrusted: it does not follow the certificate profile of C2PA §14.5 with the EKU %s (%s; CAWG 1.4 §%s): %s%s',
                $label,
                $eku === self::EKU_DOCUMENT_SIGNING ? 'id-kp-documentSigning' : 'id-kp-emailProtection',
                $eku,
                $eku === self::EKU_DOCUMENT_SIGNING ? '8.2.4' : '8.2.4.1',
                implode('; ', array_map(static fn (ValidationStatus $s): string => (string) preg_replace('/^signing certificate invalid: /', '', $s->explanation ?? ''), $faults)),
                $interim === null ? '' : '; the interim model of §8.2.4.1 does not apply: '.$interim,
            ));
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
            return new ValidationStatus(StatusCode::CawgX509CredentialUntrusted, $url, sprintf('the certificate of %s is untrusted: no "cawg" trust anchor is configured (CAWG 1.4 §8.2.4); a C2PA anchor never anchors an identity', $label));
        }
        $walk = $this->chains->walk($chain, new TrustSettings([], [], [], true, $sets), $url, $at)[0][0];

        return $walk->code === StatusCode::SigningCredentialTrusted
            ? new ValidationStatus(StatusCode::CawgX509CredentialTrusted, $url, sprintf('the certificate of %s is trusted%s: %s', $label, $through, (string) preg_replace('/^signing certificate trusted: /', '', $walk->explanation ?? '')))
            : new ValidationStatus(StatusCode::CawgX509CredentialUntrusted, $url, sprintf('the certificate of %s is untrusted under the "cawg" trust anchors: %s', $label, (string) preg_replace('/^signing certificate untrusted: /', '', $walk->explanation ?? '')));
    }

    /**
     * The identity's own time stamp (CAWG 1.4 §8.2.2.2): a sigTst2 header in either bucket, one token, judged as the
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
     * What this verifier does not validate yet in an X.509 identity's COSE_Sign1, as a phrase; null when nothing:
     * revocation values (rVals), in either bucket. Its own time stamp is validated since step 648. A COSE_Sign1
     * that does not read is null: the signature check reports it, as a failure.
     */
    public static function unvalidated(string $signature): ?string
    {
        try {
            $cose = CoseSign1::fromBytes($signature);
        } catch (CoseException) {
            return null;
        }
        foreach (['rVals' => 'revocation values (rVals)'] as $header => $phrase) {
            if (array_key_exists($header, $cose->otherHeaders)) {
                return $phrase;
            }
        }

        return null;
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
                [$key, $keyLength] = $decoder->decodePrefix(substr($cbor, $offset));
                $offset += $keyLength;
                [, $valueLength] = $decoder->decodePrefix(substr($cbor, $offset));
                if ($key === 'signer_payload') {
                    if ($found !== null) {
                        return null;
                    }
                    $found = substr($cbor, $offset, $valueLength);
                }
                $offset += $valueLength;
            }
        } catch (CborException) {
            return null;
        }

        return $offset === strlen($cbor) ? $found : null;
    }
}
