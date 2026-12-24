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

/**
 * The COSE signature of a CAWG identity assertion whose sig_type is `cawg.x509.cose` (SPEC-096 AC3, AC4; CAWG
 * Identity Assertion 1.4 §8.2.2.1). The signature field is a COSE_Sign1 as a claim signature is one (SPEC-008,
 * with its bounds), with a detached payload: the bytes of `signer_payload` as the assertion holds them (§8.2.1,
 * decision 6). Its algorithm must be on C2PA §13.2's list (cawg.x509.algorithm.unsupported, and the signature is
 * not checked); then it is verified under the leaf of its x5chain (SPEC-009): cawg.x509.signature.validated or
 * cawg.x509.signature.mismatch, both failures rejecting the assertion. Trust, time and revocation are later steps.
 *
 * @internal SPEC-025: not part of the public API. It may change, move or be removed in any release; the
 * contract is the classes named in the README.
 */
final readonly class X509IdentityCheck
{
    public const SIG_TYPE = 'cawg.x509.cose';

    public function __construct(private SignatureVerifier $signatures = new SignatureVerifier) {}

    /**
     * @param  string  $url  the identity assertion's JUMBF URI (SPEC-095 AC12)
     * @param  string|null  $signerPayload  signerPayloadBytes(); null when they could not be located
     * @return list<ValidationStatus>
     */
    public function check(string $url, string $label, ?string $signerPayload, string $signature): array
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
