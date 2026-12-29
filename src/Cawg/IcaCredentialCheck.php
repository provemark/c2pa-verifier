<?php

declare(strict_types=1);

namespace Provemark\C2paVerifier\Cawg;

use Provemark\C2paVerifier\Cbor\CborBytes;
use Provemark\C2paVerifier\Cbor\CborDecoder;
use Provemark\C2paVerifier\Cbor\CborException;
use Provemark\C2paVerifier\Cbor\CborMap;
use Provemark\C2paVerifier\Cbor\CborTag;
use Provemark\C2paVerifier\Cose\CoseException;
use Provemark\C2paVerifier\Cose\CoseSign1;
use Provemark\C2paVerifier\Cose\PublicKey;
use Provemark\C2paVerifier\Cose\SignatureVerifier;
use Provemark\C2paVerifier\Report\StatusCode;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Timestamp\TimestampCheck;
use Provemark\C2paVerifier\Timestamp\TimestampException;
use Provemark\C2paVerifier\Timestamp\TimestampHeader;
use Provemark\C2paVerifier\Trust\TrustSettings;

/**
 * The identity claims aggregation credential of a CAWG identity assertion, read strictly as CAWG Identity
 * Assertion 1.4 says (SPEC-095 amendment 2): §8.1.5.2.1 the COSE_Sign1, its alg and content type;
 * §8.1.5.2.2 the verifiable credential in data model 1.1 or 2.0 with §8.1.2.1–§8.1.2.3; §8.1.5.2.3 the
 * issuer's DID; §8.1.5.2.6 the validity range; §8.1.5.3 the binding (§8.1.2.6: byte strings as base64
 * text); §8.1.5.4 the verified identities (§8.1.2.5). The issuer's key and the COSE signature are step
 * 626's. A COSE_Sign1 or credential that does not parse stops; every other failure is reported, each code
 * once, in the order of §8.1.5.
 *
 * @internal SPEC-025: not part of the public API. It may change, move or be removed in any release; the
 * contract is the classes named in the README.
 */
final class IcaCredentialCheck
{
    public const MAX_CREDENTIAL_BYTES = 65_536;

    public const MAX_DEPTH = 32;

    public const MAX_IDENTITIES = 64;

    /** §8.1.5.2.1: -7, -35, -36 ECDSA; -37, -38, -39 RSASSA-PSS; -8 EdDSA (Ed25519 only). */
    public const ALGORITHMS = [-7, -35, -36, -37, -38, -39, -8];

    public const CONTENT_TYPE = 'application/vc';

    /** The first @context entry names the data model (§8.1.2.1). */
    public const MODELS = ['https://www.w3.org/2018/credentials/v1' => '1.1', 'https://www.w3.org/ns/credentials/v2' => '2.0'];

    public const ICA_CONTEXT = 'https://cawg.io/identity/1.1/ica/context/';

    public const TYPES = ['VerifiableCredential', 'IdentityClaimsAggregationCredential'];

    /** DID methods this verifier resolves (SPEC-095: did:jwk itself, did:web from a given document). */
    /** The UTC days at whose end IERS inserted a leap second, 1972 to 2016 (none since; RFC 3339 §5.7). */
    private const LEAP_SECOND_DAYS = [
        '1972-06-30', '1972-12-31', '1973-12-31', '1974-12-31', '1975-12-31', '1976-12-31', '1977-12-31', '1978-12-31',
        '1979-12-31', '1981-06-30', '1982-06-30', '1983-06-30', '1985-06-30', '1987-12-31', '1989-12-31', '1990-12-31',
        '1992-06-30', '1993-06-30', '1994-06-30', '1995-12-31', '1997-06-30', '1998-12-31', '2005-12-31', '2008-12-31',
        '2012-06-30', '2015-06-30', '2016-12-31',
    ];

    public const DID_METHODS = ['jwk', 'web'];

    /** §8.1.2.5: the field a verified identity of each type must carry. */
    public function __construct(
        private readonly SignatureVerifier $signatures = new SignatureVerifier,
        private readonly TimestampCheck $timestamps = new TimestampCheck,
        private readonly BitstringStatusList $statusLists = new BitstringStatusList,
    ) {}

    private const REQUIRED_BY_TYPE = ['cawg.document_verification' => 'name', 'cawg.social_media' => 'username', 'cawg.crypto_wallet' => 'address', 'cawg.web_site' => 'uri'];

    /**
     * @param  string  $url  the identity assertion's absolute JUMBF URI
     * @param  mixed  $signerPayload  `signer_payload` as the envelope holds it, decoded
     * @param  string  $signature  the envelope's `signature` bytes
     * @param  int  $at  the validation time (§8.1.5.2.6 "current date and time")
     * @param  int|null  $manifestTime  the C2PA manifest's trusted time-stamp, when there is one
     * @param  list<string>  $trustedIssuers  the trusted aggregators' DIDs (§8.1.5.1), exact strings
     * @param  bool  $envelopeFailed  whether the assertion's envelope (§7) raised a failure; then no success either
     * @param  bool  $manifestFailed  whether the C2PA validation failed; then the credential is not interpreted as valid (§9.4.6)
     * @param  array<string, string>  $didDocuments  DID documents the caller gave, keyed by DID (SPEC-095 amendment 7)
     * @param  TrustSettings|null  $settings  the caller's settings, for the TSA anchors of the credential's own time stamp (amendment 13)
     * @param  array<string, string>  $statusLists  status list credentials the caller gave, keyed by URL (amendment 15)
     * @return list<ValidationStatus>
     */
    public function check(string $url, string $label, mixed $signerPayload, string $signature, int $at, ?int $manifestTime = null, array $trustedIssuers = [], bool $envelopeFailed = false, bool $manifestFailed = false, array $didDocuments = [], ?TrustSettings $settings = null, array $statusLists = []): array
    {
        $codes = [];
        $fail = static function (StatusCode $code, string $why) use (&$codes, $url, $label): void {
            $codes[$code->value] ??= new ValidationStatus($code, $url, sprintf('%s: %s', $label, $why));
        };

        // §8.1.5.2.1: parse the COSE_Sign1; on failure stop
        $sign1 = self::coseSign1($signature);
        if (is_string($sign1)) {
            $fail(StatusCode::CawgIcaInvalidCoseSign1, 'the signature is not a COSE_Sign1 (CAWG 1.4 §8.1.5.2.1, RFC 9052 §4.2): '.$sign1);

            return array_values($codes);
        }
        [$protected, $payload, $protectedBytes, $coseSignature, $unprotected] = $sign1;
        $alg = $protected[1] ?? null;
        $algValid = is_int($alg) && in_array($alg, self::ALGORITHMS, true);
        if (! $algValid) {
            $fail(StatusCode::CawgIcaInvalidAlg, sprintf('the protected alg is %s; CAWG 1.4 §8.1.5.2.1 allows -7, -35, -36, -37, -38, -39 and -8 (Ed25519)', $alg === null ? 'missing' : (is_int($alg) ? (string) $alg : 'not an integer')));
        }
        if (($protected[3] ?? null) !== self::CONTENT_TYPE) {
            $fail(StatusCode::CawgIcaInvalidContentType, 'the protected content type is not exactly application/vc (CAWG 1.4 §8.1.5.2.1)');
        }

        // §8.1.5.2.2: the credential, bounded; on failure stop
        $credential = self::credential($payload);
        if (is_string($credential)) {
            $fail(StatusCode::CawgIcaInvalidVerifiableCredential, 'the payload is not an identity claims aggregation credential of data model 1.1 or 2.0 (CAWG 1.4 §8.1.5.2.2, §8.1.2): '.$credential);

            return array_values($codes);
        }
        [$model, $vc, $subject, $issuer] = $credential;
        $payloadBytes = $payload instanceof CborBytes ? $payload->bytes : '';   // credential() took only a byte string

        // §8.1.5.2.3: the issuer is a DID of a method this verifier resolves; its keys also verify a status list
        $issuerKeys = null;
        if (preg_match('/\Adid:([a-z0-9]+):([A-Za-z0-9._%:-]*[A-Za-z0-9._%-])\z/', $issuer, $m) !== 1) {
            $fail(StatusCode::CawgIcaInvalidIssuer, 'the issuer is not a DID (CAWG 1.4 §8.1.5.2.3)');
            // not verifiably trusted, listed or not (§8.1.5.2.3 MUST; SPEC-095 amendment 37)
            $fail(StatusCode::CawgIcaUntrustedIssuer, 'the issuer is not a DID, so it cannot be verified, and is not verifiably trusted (CAWG 1.4 §8.1.5.2.3)');
        } elseif (! in_array($m[1], self::DID_METHODS, true)) {
            $fail(StatusCode::CawgIcaDidUnsupportedMethod, sprintf('the issuer uses did:%s; this verifier resolves did:jwk and did:web (CAWG 1.4 §8.1.5.2.3)', $m[1]));
            $fail(StatusCode::CawgIcaUntrustedIssuer, sprintf('the issuer\'s DID method did:%s is not one this verifier resolves, so the issuer is not verifiably trusted (CAWG 1.4 §8.1.5.2.3)', $m[1]));
        } elseif ($m[1] === 'web' && ! isset($didDocuments[$issuer])) {
            $fail(StatusCode::CawgIcaDidUnavailable, 'the issuer is a did:web, whose DID document was not given; this verifier never fetched it, and never fetches anything (CAWG 1.4 §8.1.5.2.3; SPEC-095)');
            $fail(StatusCode::CawgIdentityNetworkTrafficBlocked, 'the issuer\'s did:web document can only be had from the Internet, and this verifier fetches nothing; give it with the trust settings (CAWG 1.4 §7.2; SPEC-095 amendment 27)');
            $this->trust($issuer, $trustedIssuers, $fail, 'its DID document was not given');
        } else {
            // §8.1.5.2.3 the key (did:jwk) or keys (a given did:web document), §8.1.5.2.4 the signature; with no
            // valid alg there is nothing to verify with
            $jwk = $m[1] === 'jwk';
            $keys = null;
            try {
                $keys = $jwk ? [DidJwk::publicKey($m[2])] : DidWebDocument::assertionKeys($issuer, $didDocuments[$issuer]);
                $issuerKeys = $keys;
            } catch (CawgException $e) {
                $fail(StatusCode::CawgIcaInvalidDidDocument, $jwk
                    ? 'the did:jwk carries no usable signing key (CAWG 1.4 §8.1.5.2.3): '.$e->getMessage()
                    : 'the did:web document gives no usable signing key (CAWG 1.4 §8.1.5.2.3, DID Core §5.3.2; SPEC-095 amendment 7): '.$e->getMessage());
            }
            // the last of §8.1.5.2.3, the key read or not: with none, listed or not, it cannot be verified (amendment 43)
            $this->trust($issuer, $trustedIssuers, $fail, $keys !== null ? null : ($jwk ? 'its did:jwk carries no usable key' : 'its DID document gives no usable key'));
            if ($keys !== null && $algValid) {
                $message = "\x84\x6aSignature1".self::bstr($protectedBytes).self::bstr('').self::bstr($payloadBytes);
                $this->verify($alg, $message, $coseSignature, $keys, $jwk ? 'the did:jwk key does not fit' : 'no key in the did:web document fits', $fail);
            }
        }

        // §8.1.5.2.5: the credential's own time stamp, if present; only a validated one gives a time (amendment 13)
        $stamped = $this->timeStamp($protected, $unprotected, $protectedBytes, $coseSignature, is_int($alg) ? $alg : 0, $settings, $url, $label, $codes);

        // §8.1.5.2.6: the validity range, against the validation time, the manifest's time stamp and the credential's
        $times = array_values(array_filter([$at, $manifestTime, $stamped], static fn (?int $t): bool => $t !== null));
        [$fromName, $untilName] = $model === '1.1' ? ['issuanceDate', 'expirationDate'] : ['validFrom', 'validUntil'];
        if (! property_exists($vc, $fromName)) {
            $fail(StatusCode::CawgIcaValidFromMissing, sprintf('the credential has no %s (CAWG 1.4 §8.1.2.4, §8.1.5.2.6)', $fromName));
        } else {
            $from = $model === '1.1' ? self::xmlDateTime($vc->{$fromName}, 1) : self::dateTime($vc->{$fromName});
            if ($from === null || $from > min($times)) {
                $fail(StatusCode::CawgIcaValidFromInvalid, sprintf('%s is %s (CAWG 1.4 §8.1.5.2.6)', $fromName, $from === null ? ($model === '1.1' ? 'not an XML Schema date-time' : 'not an RFC 3339 date-time') : 'later than the validation time, the manifest\'s time stamp or the credential\'s own time stamp'));
            }
        }
        if (property_exists($vc, $untilName)) {
            $until = $model === '1.1' ? self::xmlDateTime($vc->{$untilName}, -1) : self::dateTime($vc->{$untilName});
            if ($until === null || $until < max($times)) {
                $fail(StatusCode::CawgIcaValidUntilInvalid, sprintf('%s is %s (CAWG 1.4 §8.1.5.2.6)', $untilName, $until === null ? ($model === '1.1' ? 'not an XML Schema date-time' : 'not an RFC 3339 date-time') : 'earlier than the validation time, the manifest\'s time stamp or the credential\'s own time stamp'));
            }
        }

        // §8.1.5.2.7: the revocation status (amendments 14 and 15), never fetched; after revoked validation stops
        // ("SHOULD NOT continue")
        if (property_exists($vc, 'credentialStatus') && $this->revocation($vc->credentialStatus, $statusLists, $issuer, $issuerKeys, $at, $url, $label, $codes, $fail)) {
            return array_values($codes);
        }

        // §8.1.5.3: c2paAsset is signer_payload with byte strings as base64 text (§8.1.2.6), nothing else
        $expected = self::json($signerPayload);
        if ($expected === null || ! property_exists($subject, 'c2paAsset') || ! self::same($expected, $subject->c2paAsset)) {
            $fail(StatusCode::CawgIcaSignerPayloadMismatch, 'credentialSubject.c2paAsset is not signer_payload with its byte strings as base64 text (CAWG 1.4 §8.1.2.6, §8.1.5.3)');
        }

        // §8.1.5.4: the verified identities, each by §8.1.2.5
        $identities = property_exists($subject, 'verifiedIdentities') ? $subject->verifiedIdentities : null;
        if (! is_array($identities) || $identities === []) {
            $fail(StatusCode::CawgIcaVerifiedIdentitiesMissing, 'credentialSubject.verifiedIdentities is missing, not an array, or empty (CAWG 1.4 §8.1.5.4)');
        } else {
            // every entry that breaks a rule is named, in the one code (SPEC-095 amendment 30); at most MAX_IDENTITIES
            $faults = [];
            foreach ($identities as $i => $identity) {
                $fault = self::identityFault($identity);
                if ($fault !== null) {
                    $faults[] = sprintf('verifiedIdentities[%d] %s', $i, $fault);
                }
            }
            if ($faults !== []) {
                $fail(StatusCode::CawgIcaVerifiedIdentitiesInvalid, implode('; ', $faults).' (CAWG 1.4 §8.1.2.5, §8.1.5.4)');
            }
        }

        // §8.1.5.5: the success, only for a process that completed without a failure (a validated time stamp is a
        // success; a revocation status that is not checked is a failure, amendment 14); and never for the
        // credential of a C2PA manifest whose validation failed (§7.1, §9.4.6; SPEC-095 amendment 6)
        $failed = array_filter($codes, static fn (ValidationStatus $s): bool => $s->code->isFailure());
        if ($failed === [] && ! $envelopeFailed && ! $manifestFailed) {
            $codes[StatusCode::CawgIcaCredentialValid->value] = new ValidationStatus(StatusCode::CawgIcaCredentialValid, $url, sprintf('%s: the identity claims aggregation credential of %s passed every check of CAWG 1.4 §8.1.5 this verifier makes, and its issuer is trusted', $label, $issuer));
        }
        // §7.2: the identity's outcome, as for an X.509 identity (SPEC-095 amendment 28): trusted with the success above;
        // well-formed when an untrusted issuer is the only failure; neither after any other failure
        $others = array_filter($failed, static fn (ValidationStatus $s): bool => $s->code !== StatusCode::CawgIcaUntrustedIssuer);
        if ($others === [] && ! $envelopeFailed && ! $manifestFailed) {
            $codes[] = $failed === []
                ? new ValidationStatus(StatusCode::CawgIdentityTrusted, $url, sprintf('the identity in %s is validated and its named actor trusted through its issuer on trusted_ica_issuers (CAWG 1.4 §7.2, §8.1.5.2.3)', $label))
                : new ValidationStatus(StatusCode::CawgIdentityWellFormed, $url, sprintf('the identity in %s is validated, but its issuer is on no list of trusted issuers, so no root of trust was found for its named actor (CAWG 1.4 §7.2, §8.1.5.2.3)', $label));
        }

        return array_values($codes);
    }

    /**
     * §8.1.5.2.4: the COSE signature, verified with each key whose type fits the alg; one that verifies is enough,
     * since every assertion method is authorised to sign (DID Core §5.3.2; SPEC-095 amendment 7). No key that
     * fits is invalid_did_document; keys that fit but do not verify are signature_mismatch.
     *
     * @param  non-empty-list<PublicKey>  $keys
     * @param  \Closure(StatusCode, string): void  $fail
     */
    private function verify(int $alg, string $message, string $signature, array $keys, string $unfitWhy, \Closure $fail): void
    {
        $unfit = null;
        $mismatch = false;
        $error = null;
        foreach ($keys as $key) {
            try {
                if ($this->signatures->verifyWith($alg, $message, $signature, $key)) {
                    return;
                }
                $mismatch = true;
            } catch (CoseException $e) {
                if ($e->status === StatusCode::SigningCredentialInvalid) {
                    $unfit ??= $e->getMessage();
                } else {
                    $error ??= $e->getMessage();
                }
            }
        }
        if ($mismatch) {
            $fail(StatusCode::CawgIcaSignatureMismatch, 'the COSE signature does not verify with the issuer\'s key (CAWG 1.4 §8.1.5.2.4, RFC 9052 §4.4)');
        } elseif ($error !== null) {
            $fail(StatusCode::CawgIcaSignatureMismatch, 'the COSE signature cannot be verified here, so it does not count as verified: '.$error);
        } else {
            $fail(StatusCode::CawgIcaInvalidDidDocument, sprintf('%s the alg (CAWG 1.4 §8.1.4.1, C2PA §13.2): %s', $unfitWhy, (string) $unfit));
        }
    }

    /**
     * §8.1.5.2.3's last check: the issuer's DID is one of the trusted aggregators', as the exact string, and, when
     * $unverifiable says why, one whose key could not be had is not verifiably trusted, listed or not (amendment 43,
     * as amendment 37 for an issuer that is no DID or of a method not resolved).
     *
     * @param  list<string>  $trustedIssuers
     * @param  \Closure(StatusCode, string): void  $fail
     */
    private function trust(string $issuer, array $trustedIssuers, \Closure $fail, ?string $unverifiable = null): void
    {
        // the DID passed the syntax check before this, so it holds no control or other unsafe character
        if (! in_array($issuer, $trustedIssuers, true)) {
            $fail(StatusCode::CawgIcaUntrustedIssuer, sprintf('the issuer %s is not among the trusted identity claims aggregators (the trusted_ica_issuers of a "cawg" trust entry; CAWG 1.4 §8.1.5.1, §8.1.5.2.3)', $issuer));
        } elseif ($unverifiable !== null) {
            $fail(StatusCode::CawgIcaUntrustedIssuer, sprintf('the issuer %s is listed among the trusted identity claims aggregators, but %s, so it cannot be verified and is not verifiably trusted (CAWG 1.4 §8.1.5.2.3)', $issuer, $unverifiable));
        }
    }

    /**
     * §8.1.5.2.5: the credential's own time stamp (SPEC-095 amendment 13). A sigTst2 in the unprotected header (amendment 39), one token,
     * judged as a claim's is (SPEC-017: the CMS signature, the imprint over the COSE_Sign1's signature, the TSA's
     * validity and its chain to a "tsa" anchor). Trusted and validated: cawg.ica.time_stamp.validated and its time.
     * Anything else: cawg.ica.time_stamp.invalid, a failure, and no time; a TSA that is not trusted too (point 1,
     * strict, where c2pa-rs trusts any TSA). A v1 sigTst is ignored ("SHOULD ignore").
     *
     * @param  array<int|string, mixed>  $protected
     * @param  array<int|string, mixed>  $unprotected
     * @param  array<string, ValidationStatus>  $codes
     * @return int|null the time stamp's time, when it is validated
     */
    private function timeStamp(array $protected, array $unprotected, string $protectedBytes, string $coseSignature, int $alg, ?TrustSettings $settings, string $url, string $label, array &$codes): ?int
    {
        $invalid = static function (string $why) use (&$codes, $url, $label): void {
            $codes[StatusCode::CawgIcaTimeStampInvalid->value] ??= new ValidationStatus(StatusCode::CawgIcaTimeStampInvalid, $url, sprintf('%s: the time stamp of the credential is not used (CAWG 1.4 §8.1.5.2.5): %s', $label, $why));
        };
        // "stored in a COSE unprotected header named sigTst2": one in the protected header is no such header, and
        // is ignored, as C2PA's claim signature and c2pa-rs read it (SPEC-095 amendment 39)
        if (! array_key_exists('sigTst2', $unprotected)) {
            return null;
        }
        try {
            $header = TimestampHeader::fromUnprotected(['sigTst2' => $unprotected['sigTst2']]);
        } catch (TimestampException $e) {
            $invalid($e->getMessage());

            return null;
        }
        if ($header === null) {
            $invalid('the sigTst2 header carries no token');

            return null;
        }
        if (count($header->tokens) > 1) {
            $invalid(sprintf('its sigTst2 header carries %d tokens, where one is expected (C2PA 2.4 §15.8.1.1)', count($header->tokens)));

            return null;
        }
        $cose = new CoseSign1($protectedBytes, $protected, $unprotected, $coseSignature, $alg, [], false, null, []);
        $result = $this->timestamps->checkHeader($header, $cose, '', $settings, $url);
        $time = $result->trustedTime();
        if ($time === null) {
            $why = array_map(static fn (ValidationStatus $s): string => $s->explanation, array_filter($result->statuses, static fn (ValidationStatus $s): bool => ! $s->code->isSuccess()));
            $invalid($why === [] ? 'its TSA is not trusted, as trust is not verified' : implode('; ', $why));

            return null;
        }
        $codes[StatusCode::CawgIcaTimeStampValidated->value] = new ValidationStatus(StatusCode::CawgIcaTimeStampValidated, $url, sprintf('%s: the time stamp of the credential is validated, from a trusted TSA, at %s (CAWG 1.4 §8.1.5.2.5)', $label, gmdate('Y-m-d\TH:i:s\Z', $time)));

        return $time;
    }

    /**
     * §8.1.5.2.7: the credential's revocation status (SPEC-095 amendments 14 and 15). Each entry whose
     * statusPurpose is exactly "revocation" is checked by its type: a BitstringStatusListEntry (the type 1.4
     * recommends) in the status list the caller gave for it (BitstringStatusList), never fetched; any other type
     * is unsupported. A credentialStatus with no such entry, or one that is not an object or a non-empty list of
     * objects (VC data model 2.0 §4.10), holds no revocation list that can be checked: unsupported. unsupported
     * and unavailable are failures after which validation goes on ("MAY continue"); not_revoked is a success.
     *
     * @param  list<PublicKey>|null  $keys  the issuer's keys, null when they could not be read
     * @param  array<string, string>  $lists
     * @param  array<string, ValidationStatus>  $codes
     * @param  \Closure(StatusCode, string): void  $fail
     * @return bool whether the credential is revoked
     */
    private function revocation(mixed $status, array $lists, string $issuer, ?array $keys, int $at, string $url, string $label, array &$codes, \Closure $fail): bool
    {
        $entries = $status instanceof \stdClass ? [$status] : $status;
        $revocation = [];
        $objects = is_array($entries) && $entries !== [];
        foreach (is_array($entries) ? $entries : [] as $entry) {
            if (! $entry instanceof \stdClass) {
                $objects = false;
            } elseif (property_exists($entry, 'statusPurpose') && $entry->statusPurpose === 'revocation') {
                $revocation[] = $entry;
            }
        }
        if (! $objects) {
            $fail(StatusCode::CawgIcaRevocationUnsupported, 'credentialStatus is not an object or a non-empty list of objects, so it holds no revocation list that can be checked (CAWG 1.4 §8.1.5.2.7)');

            return false;
        }
        if ($revocation === []) {
            $fail(StatusCode::CawgIcaRevocationUnsupported, 'credentialStatus holds no entry whose statusPurpose is revocation, so whether the credential is revoked cannot be checked (CAWG 1.4 §8.1.5.2.7)');

            return false;
        }
        $read = [];
        foreach ($revocation as $entry) {
            if (! property_exists($entry, 'type') || $entry->type !== 'BitstringStatusListEntry') {
                $fail(StatusCode::CawgIcaRevocationUnsupported, 'credentialStatus has a revocation entry of a type this verifier does not support; it supports BitstringStatusListEntry (CAWG 1.4 §8.1.5.2.7)');

                continue;
            }
            [$code, $why] = $this->statusLists->status($entry, $lists, $issuer, $keys, $at, $read);
            $blocked = $code === StatusCode::CawgIcaRevocationUnavailable && str_starts_with($why, BitstringStatusList::NOT_GIVEN);
            if ($code === StatusCode::CawgIcaCredentialNotRevoked) {
                $codes[$code->value] ??= new ValidationStatus($code, $url, sprintf('%s: %s', $label, $why));
            } else {
                $fail($code, $why);
                if ($code === StatusCode::CawgIcaCredentialRevoked) {
                    // §7.2: the identity's own code for a revoked credential, as for X.509 (SPEC-095 amendment 29)
                    $fail(StatusCode::CawgIdentityCredentialRevoked, 'the identity assertion was signed with a revoked credential (CAWG 1.4 §7.2, §8.1.5.2.7)');

                    return true;
                }
            }
            if ($blocked) {
                $fail(StatusCode::CawgIdentityNetworkTrafficBlocked, 'the status list the credential names can only be had from the Internet, and this verifier fetches nothing; give it with the trust settings (CAWG 1.4 §7.2; SPEC-095 amendment 27)');
            }
        }

        return false;
    }

    /**
     * The signer_payload and signature of an identity assertion whose envelope parses and whose sig_type is
     * `cawg.identity_claims_aggregation` (§8.1.5); null for any other.
     *
     * @return array{0: mixed, 1: string}|null
     */
    public static function credentialOf(mixed $data): ?array
    {
        try {
            $assertion = IdentityAssertion::fromData($data);
        } catch (CawgException) {
            return null;
        }
        if ($assertion->sigType !== 'cawg.identity_claims_aggregation' || ! is_array($data)) {
            return null;
        }

        return [$data['signer_payload'] ?? null, $assertion->signature];
    }

    /**
     * The verifiable credential of an identity claims aggregation credential, for the report (SPEC-097 AC1, AC3,
     * AC4): the JSON object of the COSE_Sign1's attached payload as decoded, within MAX_CREDENTIAL_BYTES and
     * MAX_DEPTH, whatever it holds; whether it holds is for check() to say. Null for any other sig_type, an envelope
     * that does not parse, a signature that is not a COSE_Sign1, a detached payload, or one that is not one JSON
     * object: the report then renders the assertion as it renders any CBOR, nothing invented.
     */
    public static function shownCredential(mixed $data): ?\stdClass
    {
        $ica = self::credentialOf($data);
        if ($ica === null) {
            return null;
        }
        $cose = self::coseSign1($ica[1]);
        if (! is_array($cose) || ! $cose[1] instanceof CborBytes || strlen($cose[1]->bytes) > self::MAX_CREDENTIAL_BYTES) {
            return null;
        }
        try {
            $vc = json_decode($cose[1]->bytes, false, self::MAX_DEPTH, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        // a number past a float's range is valid JSON (RFC 8259 §6) but decodes to INF, which no report can encode:
        // such a credential is shown as the assertion holds it, its bytes (SPEC-097 amendment 4)
        return $vc instanceof \stdClass && json_encode($vc) !== false ? $vc : null;
    }

    /**
     * The `signer_payload` of an identity assertion's CBOR content, decoded again with its maps kept (SPEC-095
     * amendment 11), so that the binding (§8.1.2.6, §8.1.5.3) can tell an array from a map, an empty one too.
     * Null when $cbor is null (the assertion is not one CBOR content box), does not decode, or has no such field:
     * the binding then fails, closed.
     */
    public static function keptSignerPayload(?string $cbor): mixed
    {
        if ($cbor === null) {
            return null;
        }
        try {
            $data = (new CborDecoder(keepMaps: true))->decode($cbor);
        } catch (CborException) {
            return null;
        }

        return $data instanceof CborMap ? ($data->entries['signer_payload'] ?? null) : null;
    }

    /** A CBOR byte string (RFC 8949 §3.1, major type 2). */
    public static function bstr(string $bytes): string
    {
        $n = strlen($bytes);

        return match (true) {
            $n < 24 => pack('C', 0x40 | $n),
            $n < 0x100 => pack('CC', 0x58, $n),
            $n < 0x10000 => pack('Cn', 0x59, $n),
            default => pack('CN', 0x5A, $n),
        }.$bytes;
    }

    /** @return array{0: array<int|string, mixed>, 1: mixed, 2: string, 3: string, 4: array<int|string, mixed>}|string the protected map and bytes, the payload, the signature and the unprotected map, or why not */
    public static function coseSign1(string $bytes): array|string
    {
        try {
            $decoded = (new CborDecoder)->decode($bytes);
            if (! $decoded instanceof CborTag || $decoded->number !== 18) {
                return 'not tagged 18 (COSE_Sign1_Tagged)';
            }
            $items = $decoded->value;
            if (! is_array($items) || ! array_is_list($items) || count($items) !== 4) {
                return 'not an array of four items';
            }
            [$protectedItem, $unprotected, $payload, $signature] = $items;
            if (! $protectedItem instanceof CborBytes || ! $signature instanceof CborBytes || ! is_array($unprotected) || ($unprotected !== [] && array_is_list($unprotected))) {
                return 'its protected header, unprotected header or signature is of another type';
            }
            $protected = $protectedItem->bytes === '' ? [] : (new CborDecoder)->decode($protectedItem->bytes);
            if (! is_array($protected) || ($protected !== [] && array_is_list($protected))) {
                return 'the protected header is not a map';
            }

            return [$protected, $payload, $protectedItem->bytes, $signature->bytes, $unprotected];
        } catch (CborException $e) {
            return $e->getMessage();
        }
    }

    /** @return array{0: string, 1: \stdClass, 2: \stdClass, 3: string}|string the model, the credential, its subject and its issuer, or why not */
    private static function credential(mixed $payload): array|string
    {
        if (! $payload instanceof CborBytes) {
            return 'the payload is not attached as a byte string';
        }
        if (strlen($payload->bytes) > self::MAX_CREDENTIAL_BYTES) {
            return sprintf('%d bytes exceed the limit of %d', strlen($payload->bytes), self::MAX_CREDENTIAL_BYTES);
        }
        try {
            $vc = json_decode($payload->bytes, false, self::MAX_DEPTH, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            return 'not JSON within a depth of '.self::MAX_DEPTH.': '.$e->getMessage();
        }
        if (! $vc instanceof \stdClass) {
            return 'not a JSON object';
        }
        $contexts = property_exists($vc, '@context') ? $vc->{'@context'} : null;
        if (! is_array($contexts) || $contexts === [] || ! is_string($contexts[0]) || ! isset(self::MODELS[$contexts[0]])) {
            return '@context does not begin with the context of data model 1.1 or 2.0';
        }
        if (! in_array(self::ICA_CONTEXT, $contexts, true)) {
            return '@context does not hold '.self::ICA_CONTEXT.' (§8.1.2.1)';
        }
        $types = property_exists($vc, 'type') ? $vc->type : null;
        if (! is_array($types) || count(array_filter(self::TYPES, static fn (string $type): bool => in_array($type, $types, true))) !== count(self::TYPES)) {
            return 'type does not hold VerifiableCredential and IdentityClaimsAggregationCredential (§8.1.2.2)';
        }
        $issuer = property_exists($vc, 'issuer') ? $vc->issuer : null;
        if ($issuer instanceof \stdClass && property_exists($issuer, 'id')) {
            $issuer = $issuer->id;
        }
        if (! is_string($issuer)) {
            return 'issuer is neither a string nor an object with an id string (§8.1.2.3)';
        }
        $subject = property_exists($vc, 'credentialSubject') ? $vc->credentialSubject : null;
        if (is_array($subject)) {
            $subject = $subject[0] ?? null;
        }
        if (! $subject instanceof \stdClass) {
            return 'credentialSubject is neither an object nor a non-empty array of objects';
        }
        $identities = property_exists($subject, 'verifiedIdentities') ? $subject->verifiedIdentities : null;
        if (is_array($identities) && count($identities) > self::MAX_IDENTITIES) {
            return sprintf('%d verified identities exceed the limit of %d', count($identities), self::MAX_IDENTITIES);
        }

        return [self::MODELS[$contexts[0]], $vc, $subject, $issuer];
    }

    /** RFC 3339 date-time (with a time and an offset), as a Unix time; null when it is not one. */
    public static function dateTime(mixed $value): ?int
    {
        if (! is_string($value) || preg_match('/\A(\d{4})-(\d{2})-(\d{2})[Tt](\d{2}):(\d{2}):(\d{2})(\.\d+)?([Zz]|[+-]\d{2}:\d{2})\z/', $value, $m) !== 1) {
            return null;
        }
        if (! checkdate((int) $m[2], (int) $m[3], (int) $m[1]) || (int) $m[4] > 23 || (int) $m[5] > 59 || (int) $m[6] > 60) {
            return null;
        }
        // RFC 3339 §5.6 time-numoffset: hour 00-23, minute 00-59 (amendment 40)
        if (strtoupper($m[8]) !== 'Z' && ((int) substr($m[8], 1, 2) > 23 || (int) substr($m[8], 4, 2) > 59)) {
            return null;
        }
        $time = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s P', sprintf('%s-%s-%s %s:%s:%02d %s', $m[1], $m[2], $m[3], $m[4], $m[5], min(59, (int) $m[6]), strtoupper($m[8]) === 'Z' ? '+00:00' : $m[8]));
        if ($time === false) {
            return null;
        }
        // §5.6, §5.7: second 60 only at a leap second, 23:59:60 UTC on a day IERS inserted one; read as its 59th
        if ((int) $m[6] === 60 && ! in_array(gmdate('Y-m-d H:i:s', $time->getTimestamp()), array_map(static fn (string $day): string => $day.' 23:59:59', self::LEAP_SECOND_DAYS), true)) {
            return null;
        }

        return $time->getTimestamp();
    }

    /**
     * An XML Schema 1.1 dateTime (§3.3.7; VC data model 1.1 §4.6, §4.8; SPEC-095 amendment 45): the time zone
     * optional, an offset from -14:00 to +14:00, 24:00:00 for the end of a day, no leap second, a year of four digits
     * from 0001. A value without a zone is no single instant (§3.3.7.3: within 14 hours of UTC either way), so it is
     * read at the instant least in the credential's favour: the latest for $bias 1 (a start), the earliest for $bias
     * -1 (an end). A fraction of a second moves a start to the next second. Null for anything else.
     */
    public static function xmlDateTime(mixed $value, int $bias): ?int
    {
        if (! is_string($value) || preg_match('/\A(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2}):(\d{2})(\.\d+)?(Z|[+-]\d{2}:\d{2})?\z/', $value, $m, PREG_UNMATCHED_AS_NULL) !== 1) {
            return null;
        }
        [$year, $month, $day, $hour, $minute, $second] = array_map('intval', array_slice($m, 1, 6));
        $fraction = $m[7] !== null && trim(substr($m[7], 1), '0') !== '';
        $end = $hour === 24 && $minute === 0 && $second === 0 && ! $fraction;
        if ($year < 1 || ! checkdate($month, $day, $year) || ($hour > 23 && ! $end) || $minute > 59 || $second > 59) {
            return null;
        }
        $offset = 0;
        if ($m[8] !== null && $m[8] !== 'Z') {
            [$oh, $om] = [(int) substr($m[8], 1, 2), (int) substr($m[8], 4, 2)];
            if ($om > 59 || $oh * 60 + $om > 14 * 60) {
                return null;
            }
            $offset = ($m[8][0] === '-' ? -1 : 1) * ($oh * 3600 + $om * 60);
        } elseif ($m[8] === null) {
            $offset = -$bias * 14 * 3600;   // the latest start, the earliest end
        }
        // the year as written (amendment 46): gmmktime() reads a year below 101 as 1970–2069
        $midnight = \DateTimeImmutable::createFromFormat('!Y-m-d', sprintf('%04d-%02d-%02d', $year, $month, $day), new \DateTimeZone('UTC'));
        if ($midnight === false) {
            return null;
        }
        $time = $midnight->getTimestamp() + ($end ? 86400 : $hour * 3600 + $minute * 60 + $second) - $offset;

        return $time + ($fraction && $bias > 0 ? 1 : 0);
    }

    /** CBOR to JSON as §8.1.2.6 says: byte strings as base64 text; null when a value has no JSON form. */
    private static function json(mixed $value): mixed
    {
        if ($value instanceof CborBytes) {
            return base64_encode($value->bytes);
        }
        if (is_string($value) || is_int($value) || is_bool($value)) {
            return $value;
        }
        // amendment 11: the verifier gives signer_payload decoded with its maps kept, so a CborMap is a map and a
        // list is an array, an empty one too; a keyed PHP array is a map only from a caller that did not keep them
        $map = $value instanceof CborMap;
        if ($map) {
            $value = $value->entries;
        }
        if (! is_array($value)) {
            return null;
        }
        $out = [];
        foreach ($value as $key => $item) {
            $json = self::json($item);
            if ($json === null) {
                return null;
            }
            $out[$key] = $json;
        }
        if (! $map && array_is_list($value)) {
            return $out;
        }
        foreach (array_keys($out) as $key) {
            if (! is_string($key)) {
                return null;
            }
        }

        return (object) $out;
    }

    /** Two JSON values equal: objects by their keys in any order, arrays in order, scalars by type and value. */
    private static function same(mixed $a, mixed $b): bool
    {
        if ($a instanceof \stdClass || $b instanceof \stdClass) {
            if (! $a instanceof \stdClass || ! $b instanceof \stdClass) {
                return false;
            }
            $left = get_object_vars($a);
            $right = get_object_vars($b);
            if (count($left) !== count($right)) {
                return false;
            }
            foreach ($left as $key => $value) {
                if (! array_key_exists($key, $right) || ! self::same($value, $right[$key])) {
                    return false;
                }
            }

            return true;
        }
        if (is_array($a) || is_array($b)) {
            if (! is_array($a) || ! is_array($b) || count($a) !== count($b)) {
                return false;
            }
            foreach (array_values($a) as $i => $value) {
                if (! self::same($value, array_values($b)[$i])) {
                    return false;
                }
            }

            return true;
        }

        return $a === $b;
    }

    /** The first condition of §8.1.2.5 an entry breaks, or null. */
    private static function identityFault(mixed $identity): ?string
    {
        if (! $identity instanceof \stdClass) {
            return 'is not an object';
        }
        $fields = get_object_vars($identity);
        if (! isset($fields['type']) || ! is_string($fields['type']) || $fields['type'] === '') {
            return 'has no non-empty type';
        }
        // §8.1.2.5.1, §8.1.2.5.6: other values only "subject to the restrictions described in" §5.3 (amendment 38)
        $label = Labels::fault($fields['type'], Labels::TYPES);
        if ($label !== null) {
            return 'has a type that '.$label;
        }
        foreach (['name', 'username', 'address', 'method'] as $field) {
            if (array_key_exists($field, $fields) && (! is_string($fields[$field]) || $fields[$field] === '')) {
                return sprintf('has a %s that is not a non-empty string', $field);
            }
        }
        if (array_key_exists('uri', $fields) && ! self::isUri($fields['uri'])) {
            return 'has a uri that is not a URI';
        }
        if (isset($fields['method']) && is_string($fields['method']) && ($label = Labels::fault($fields['method'], Labels::METHODS)) !== null) {
            return 'has a method that '.$label;
        }
        $required = self::REQUIRED_BY_TYPE[$fields['type']] ?? null;
        if ($required !== null && ! array_key_exists($required, $fields)) {
            return sprintf('is of type %s without a %s', $fields['type'], $required);
        }
        // §8.1.2.5.3, §8.1.2.5.4: "MUST be the unique alphanumeric string" (amendment 38)
        if (in_array($required, ['username', 'address'], true) && (! is_string($fields[$required]) || preg_match('/\A[A-Za-z0-9]+\z/', $fields[$required]) !== 1)) {
            return sprintf('is of type %s with a %s that is not alphanumeric (CAWG 1.4 §8.1.2.5)', $fields['type'], $required);
        }
        if (! array_key_exists('verifiedAt', $fields) || self::dateTime($fields['verifiedAt']) === null) {
            return 'has no verifiedAt that is an RFC 3339 date-time';
        }
        $provider = $fields['provider'] ?? null;
        if (! $provider instanceof \stdClass) {
            return 'has no provider object';
        }
        $details = get_object_vars($provider);
        if (! array_key_exists('name', $details) || ! self::naturalLanguage($details['name'])) {
            return 'has a provider without a name that is a natural language string (CAWG 1.4 §8.1.2.5, §3)';
        }
        if (array_key_exists('id', $details) && ! self::isUri($details['id'])) {
            return 'has a provider id that is not a URI';
        }

        return null;
    }

    /** A well-formed BCP 47 tag: its `langtag` or `privateuse` production (RFC 5646 §2.1); no grandfathered tag. */
    public const LANGUAGE_TAG = '/\A(?:(?:[A-Za-z]{2,3}(?:-[A-Za-z]{3}){0,3}|[A-Za-z]{4,8})(?:-[A-Za-z]{4})?(?:-(?:[A-Za-z]{2}|[0-9]{3}))?(?:-(?:[A-Za-z0-9]{5,8}|[0-9][A-Za-z0-9]{3}))*(?:-[0-9A-WY-Za-wy-z](?:-[A-Za-z0-9]{2,8})+)*(?:-[Xx](?:-[A-Za-z0-9]{1,8})+)?|[Xx](?:-[A-Za-z0-9]{1,8})+)\z/';

    /**
     * A natural language string (CAWG 1.4 §3; SPEC-095 amendment 44): a non-empty string, or a map read as VC data
     * model §11.1, non-empty for every language. A language value object has only `@value` (a non-empty string),
     * `@language` (a BCP 47 tag) and `@direction` (`ltr` or `rtl`); a language map has one entry at least, each
     * keyed by a BCP 47 tag and holding a non-empty string. An array is no map, and is not one.
     */
    private static function naturalLanguage(mixed $value): bool
    {
        if (is_string($value)) {
            return $value !== '';
        }
        if (! $value instanceof \stdClass) {
            return false;
        }
        $map = get_object_vars($value);
        if ($map === []) {
            return false;
        }
        $keys = array_map('strval', array_keys($map));
        if (array_filter($keys, static fn (string $k): bool => str_starts_with($k, '@')) !== []) {
            return array_diff($keys, ['@value', '@language', '@direction']) === []
                && is_string($map['@value'] ?? null) && $map['@value'] !== ''
                && (! array_key_exists('@language', $map) || (is_string($map['@language']) && preg_match(self::LANGUAGE_TAG, $map['@language']) === 1))
                && (! array_key_exists('@direction', $map) || in_array($map['@direction'], ['ltr', 'rtl'], true));
        }
        foreach ($map as $tag => $text) {
            if (preg_match(self::LANGUAGE_TAG, (string) $tag) !== 1 || ! is_string($text) || $text === '') {
                return false;
            }
        }

        return true;
    }

    /** A URI by RFC 3986 §3: a scheme, a colon, and no whitespace. */
    private static function isUri(mixed $value): bool
    {
        return is_string($value) && preg_match('/\A[A-Za-z][A-Za-z0-9+.-]*:\S+\z/', $value) === 1;
    }
}
