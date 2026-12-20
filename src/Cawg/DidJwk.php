<?php

declare(strict_types=1);

namespace Provemark\C2paVerifier\Cawg;

use Provemark\C2paVerifier\Cose\CoseException;
use Provemark\C2paVerifier\Cose\PublicKey;
use Provemark\C2paVerifier\Trust\RsaExponent;

/**
 * The public key a `did:jwk` carries (SPEC-095 amendment 3). The identifier is the base64url encoding, no
 * padding, of a JWK (RFC 7517) as a JSON object; the method derives one verification method of type
 * JsonWebKey2020 from it, an assertion method unless the JWK's `use` is `enc`, and says a JWK for a private
 * key must be rejected (did:jwk method specification, `quartzjer/did-jwk`). The key types are RFC 7518 §6
 * and RFC 8037 §2: OKP Ed25519, EC on P-256, P-384, P-521, and RSA.
 *
 * @internal SPEC-025: not part of the public API. It may change, move or be removed in any release; the
 * contract is the classes named in the README.
 */
final class DidJwk
{
    public const MAX_JWK_BYTES = 8_192;

    /** RFC 7517 §9.1 and RFC 7518 §6.2.2, §6.3.2, §6.4: members only a private or symmetric key holds. */
    public const PRIVATE_MEMBERS = ['d', 'p', 'q', 'dp', 'dq', 'qi', 'oth', 'k'];

    /** RFC 7518 §6.2.1.1: curve => [the OID of its DER encoding (RFC 5480 §2.1.1.1), the coordinate size]. */
    private const CURVES = [
        'P-256' => ["\x06\x08\x2a\x86\x48\xce\x3d\x03\x01\x07", 32],
        'P-384' => ["\x06\x05\x2b\x81\x04\x00\x22", 48],
        'P-521' => ["\x06\x05\x2b\x81\x04\x00\x23", 66],
    ];

    private const ID_EC_PUBLIC_KEY = "\x06\x07\x2a\x86\x48\xce\x3d\x02\x01";

    private const RSA_ENCRYPTION = "\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00";

    private const ID_ED25519 = "\x06\x03\x2b\x65\x70";

    /**
     * @param  string  $identifier  the method-specific identifier, after `did:jwk:`
     *
     * @throws CawgException why the DID carries no usable signing key
     */
    public static function publicKey(string $identifier): PublicKey
    {
        $json = self::base64url($identifier, 'the identifier');
        if ($json === '' || strlen($json) > self::MAX_JWK_BYTES) {
            throw new CawgException(sprintf('the JWK is %d bytes; it must be 1 to %d', strlen($json), self::MAX_JWK_BYTES));
        }
        try {
            $jwk = json_decode($json, true, 8, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new CawgException('the identifier does not decode to JSON: '.$e->getMessage());
        }
        if (! is_array($jwk) || array_is_list($jwk)) {
            throw new CawgException('the identifier does not decode to a JSON object (RFC 7517 §4)');
        }
        foreach (self::PRIVATE_MEMBERS as $member) {
            if (array_key_exists($member, $jwk)) {
                throw new CawgException(sprintf('the JWK holds the private member "%s"; the did:jwk method says such a JWK must be rejected', $member));
            }
        }
        if (array_key_exists('use', $jwk) && $jwk['use'] !== 'sig') {
            throw new CawgException('the JWK\'s use is not "sig"; with "enc" the did:jwk document holds no assertion method (CAWG 1.2 §8.1.5.2.3), and no other value is defined');
        }

        return self::key($jwk);
    }

    /**
     * The public key of a JWK already checked for private members and `use` by its caller: OKP Ed25519, EC on
     * P-256, P-384, P-521, or RSA, every member strictly as RFC 7518 and RFC 8037 write it.
     *
     * @param  array<array-key, mixed>  $jwk
     *
     * @throws CawgException why it is no usable signing key
     */
    public static function key(array $jwk): PublicKey
    {
        $spki = match ($jwk['kty'] ?? null) {
            'OKP' => self::okp($jwk),
            'EC' => self::ec($jwk),
            'RSA' => self::rsa($jwk),
            default => throw new CawgException('the JWK\'s kty is not OKP, EC or RSA (RFC 7518 §6.1, RFC 8037 §2)'),
        };
        try {
            return PublicKey::fromSubjectPublicKeyInfo($spki);
        } catch (CoseException $e) {
            throw new CawgException('the JWK is not a public key this verifier can read (an EC point off its curve, for one): '.$e->getMessage());
        }
    }

    /** @param array<array-key, mixed> $jwk */
    private static function okp(array $jwk): string
    {
        if (($jwk['crv'] ?? null) !== 'Ed25519') {
            throw new CawgException('an OKP key whose crv is not Ed25519, the only one that signs (RFC 8037 §2, §3.1)');
        }
        $x = self::member($jwk, 'x');
        if (strlen($x) !== 32) {
            throw new CawgException(sprintf('an Ed25519 x of %d bytes, not 32 (RFC 8032 §5.1.5)', strlen($x)));
        }

        return self::tlv(0x30, self::tlv(0x30, self::ID_ED25519).self::tlv(0x03, "\0".$x));
    }

    /** @param array<array-key, mixed> $jwk */
    private static function ec(array $jwk): string
    {
        $crv = $jwk['crv'] ?? null;
        if (! is_string($crv) || ! isset(self::CURVES[$crv])) {
            throw new CawgException('an EC key whose crv is not P-256, P-384 or P-521 (RFC 7518 §6.2.1.1; C2PA §13.2)');
        }
        [$oid, $size] = self::CURVES[$crv];
        $x = self::member($jwk, 'x');
        $y = self::member($jwk, 'y');
        if (strlen($x) !== $size || strlen($y) !== $size) {
            throw new CawgException(sprintf('an %s key whose x or y is not %d bytes, the full coordinate (RFC 7518 §6.2.1.2, §6.2.1.3)', $crv, $size));
        }

        return self::tlv(0x30, self::tlv(0x30, self::ID_EC_PUBLIC_KEY.$oid).self::tlv(0x03, "\0\x04".$x.$y));
    }

    /** @param array<array-key, mixed> $jwk */
    private static function rsa(array $jwk): string
    {
        $n = self::member($jwk, 'n');
        $e = self::member($jwk, 'e');
        if ($n === '' || $e === '' || $n[0] === "\0" || $e[0] === "\0") {
            throw new CawgException('an RSA n or e that is empty or not in the minimum number of octets (RFC 7518 §6.3.1.1, §6.3.1.2)');
        }
        $integer = static fn (string $v): string => self::tlv(0x02, (ord($v[0]) & 0x80) !== 0 ? "\0".$v : $v);
        $spki = self::tlv(0x30, self::tlv(0x30, self::RSA_ENCRYPTION).self::tlv(0x03, "\0".self::tlv(0x30, $integer($n).$integer($e))));
        $fault = RsaExponent::fault(RsaExponent::fromSubjectPublicKeyInfo($spki));
        if ($fault !== null) {
            throw new CawgException($fault);
        }

        return $spki;
    }

    /** @param array<array-key, mixed> $jwk */
    private static function member(array $jwk, string $name): string
    {
        $value = $jwk[$name] ?? null;
        if (! is_string($value)) {
            throw new CawgException(sprintf('the JWK has no %s string', $name));
        }

        return self::base64url($value, 'the member '.$name);
    }

    /** Base64url without padding (RFC 7515 §2, RFC 4648 §5), canonical: what it decodes to encodes back to it. */
    private static function base64url(string $text, string $what): string
    {
        if (preg_match('/\A[A-Za-z0-9_-]*\z/', $text) !== 1 || strlen($text) % 4 === 1) {
            throw new CawgException(sprintf('%s is not base64url without padding (RFC 4648 §5)', $what));
        }
        $bytes = base64_decode(strtr($text, '-_', '+/'), true);
        if ($bytes === false || rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=') !== $text) {
            throw new CawgException(sprintf('%s is not canonical base64url (RFC 4648 §3.5)', $what));
        }

        return $bytes;
    }

    /** One DER TLV, definite length (X.690 §8.1.3). */
    private static function tlv(int $tag, string $contents): string
    {
        $length = strlen($contents);
        if ($length < 0x80) {
            return pack('CC', $tag, $length).$contents;
        }
        $bytes = ltrim(pack('N', $length), "\0");

        return pack('CC', $tag, 0x80 | strlen($bytes)).$bytes.$contents;
    }
}
