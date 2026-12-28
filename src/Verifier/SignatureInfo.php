<?php

declare(strict_types=1);

namespace Provemark\C2paVerifier\Verifier;

use Provemark\C2paVerifier\Cawg\X509IdentityCheck;
use Provemark\C2paVerifier\Cose\CoseException;
use Provemark\C2paVerifier\Cose\CoseSign1;
use Provemark\C2paVerifier\Trust\Certificate;
use Provemark\C2paVerifier\Trust\TrustException;

/**
 * A signature's `signature_info` as c2patool prints it (SPEC-015): the COSE alg's name, the leaf's O as "issuer",
 * its CN, its serial in decimal. For a claim signature, and for a CAWG X.509 identity's own signature (SPEC-097
 * AC2). Null when the leaf cannot be read: the checks say why.
 *
 * @internal SPEC-025: not part of the public API. It may change, move or be
 * removed in any release; the contract is the classes named in the README.
 */
final class SignatureInfo
{
    /** @return array{alg: string, issuer: ?string, common_name: string, cert_serial_number: string}|null */
    public static function of(CoseSign1 $cose): ?array
    {
        if ($cose->chain === []) {
            return null;
        }
        try {
            $leaf = Certificate::fromDer($cose->chain[0]->bytes);
        } catch (TrustException) {
            return null;
        }
        $alg = match ($cose->alg) {
            -7 => 'Es256', -35 => 'Es384', -36 => 'Es512',
            -37 => 'Ps256', -38 => 'Ps384', -39 => 'Ps512',
            -8 => 'Ed25519',
            default => sprintf('alg %d', $cose->alg),
        };

        return ['alg' => $alg, 'issuer' => $leaf->organization, 'common_name' => $leaf->subjectCn(), 'cert_serial_number' => $leaf->serialDecimal];
    }

    /**
     * The signature_info of a `cawg.x509.cose` identity assertion's own leaf (SPEC-097 AC2), whether or not its
     * signature verifies (AC3, amendment 2: the codes say that); null for any other sig_type, a signature that is
     * not a COSE_Sign1, or a leaf that cannot be read (AC4).
     *
     * @return array{alg: string, issuer: ?string, common_name: string, cert_serial_number: string}|null
     */
    public static function ofIdentity(mixed $data): ?array
    {
        $signature = X509IdentityCheck::signatureOf($data);
        if ($signature === null) {
            return null;
        }
        try {
            return self::of(CoseSign1::fromBytes($signature));
        } catch (CoseException) {
            return null;
        }
    }
}
