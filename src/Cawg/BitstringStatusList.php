<?php

declare(strict_types=1);

namespace Provemark\C2paVerifier\Cawg;

use Provemark\C2paVerifier\Cbor\CborBytes;
use Provemark\C2paVerifier\Cose\CoseException;
use Provemark\C2paVerifier\Cose\PublicKey;
use Provemark\C2paVerifier\Cose\SignatureVerifier;
use Provemark\C2paVerifier\Report\StatusCode;
use Provemark\C2paVerifier\Trust\TrustSettings;

/**
 * The revocation status of an identity claims aggregation credential from a `BitstringStatusListEntry`, read
 * in a status list credential the caller gave (CAWG 1.4 §8.1.5.2.7; W3C Bitstring Status List 1.0 §2, §3.2;
 * SPEC-095 amendment 15). Nothing is fetched. The list must be a COSE_Sign1 as the credential is (§3.6),
 * signed by the credential's own issuer (decision 2), valid at the validation time (decision 3), for
 * revocation, with at least 131,072 entries; its bitstring is read with `gzdecode()` (decision 1: ext-zlib,
 * suggested). The bit at `statusListIndex`, index 0 the left-most bit, is `not_revoked` (0) or `revoked` (1);
 * anything that keeps the status from being established is `revocation.unavailable`, a `statusSize` other
 * than 1 `revocation.unsupported` (§1.3).
 *
 * @internal SPEC-025: not part of the public API. It may change, move or be removed in any release; the
 * contract is the classes named in the README.
 */
final class BitstringStatusList
{
    public const MAX_LIST_BYTES = TrustSettings::MAX_STATUS_LIST_BYTES;

    public const MAX_BITSTRING_BYTES = 2_097_152;

    public const MAX_DEPTH = 16;

    /** Why a list the caller did not give is unavailable; only then would a download have helped (SPEC-095 amendment 27). */
    public const NOT_GIVEN = 'the bitstring status list is not fetched by this verifier and none was given for its statusListCredential, so whether the credential is revoked is not known';

    /** §3.2 step 2: with no lower bound set by CAWG. */
    public const MIN_ENTRIES = 131_072;

    public const TYPES = ['VerifiableCredential', 'BitstringStatusListCredential'];

    private readonly bool $gzip;

    /** @var array<string, string|array{0: StatusCode, 1: string}> lists read, by URL, issuer, time and content (amendment 34) */
    private array $read = [];

    /** @param  bool|null  $gzip  whether gzdecode() can be used; null asks PHP (ext-zlib) */
    public function __construct(
        private readonly SignatureVerifier $signatures = new SignatureVerifier,
        ?bool $gzip = null,
    ) {
        $this->gzip = $gzip ?? function_exists('gzdecode');
    }

    /**
     * @param  \stdClass  $entry  a credentialStatus entry for revocation of type BitstringStatusListEntry
     * @param  array<string, string>  $lists  status list credentials the caller gave, keyed by URL
     * @param  string  $issuer  the credential's issuer DID
     * @param  list<PublicKey>|null  $keys  the issuer's keys, null when they could not be read
     * @param  int  $at  the validation time
     * @param  array<string, string|array{0: StatusCode, 1: string}>  $read  lists already read for this credential, by
     *                                                                       URL: the bitstring, or why it does not do (step 672)
     * @return array{0: StatusCode, 1: string}
     */
    public function status(\stdClass $entry, array $lists, string $issuer, ?array $keys, int $at, array &$read = []): array
    {
        $unavailable = static fn (string $why): array => [StatusCode::CawgIcaRevocationUnavailable, $why.' (CAWG 1.4 §8.1.5.2.7, W3C Bitstring Status List 1.0 §3.2)'];

        if (property_exists($entry, 'statusSize') && $entry->statusSize !== 1) {
            return [StatusCode::CawgIcaRevocationUnsupported, 'the revocation entry has a statusSize other than 1, which this verifier does not support (CAWG 1.4 §8.1.5.2.7, W3C Bitstring Status List 1.0 §1.3)'];
        }
        $index = property_exists($entry, 'statusListIndex') ? $entry->statusListIndex : null;
        if (! is_string($index) || preg_match('/\A(0|[1-9][0-9]{0,17})\z/', $index) !== 1) {
            return $unavailable('the revocation entry\'s statusListIndex is not a base-10 integer string of at most 18 digits');
        }
        $index = (int) $index;
        $url = property_exists($entry, 'statusListCredential') ? $entry->statusListCredential : null;
        if (! is_string($url) || ! isset($lists[$url])) {
            return $unavailable(self::NOT_GIVEN);
        }
        // one credential's entries share its issuer, keys and time: a list they name is read once (SPEC-095 amendment 26);
        // and once for every credential of the same issuer judged at the same time (amendment 34): its keys follow from
        // the issuer's DID, and the keys are part of the key all the same: a did:web document can differ between
        // callers (amendment 41)
        $keyed = $keys === null ? '-' : hash('xxh128', implode("\0", array_map(static fn (PublicKey $k): string => $k->spki, $keys)));
        $bits = $read[$url] ??= $this->read[$url."\n".$issuer."\n".$at."\n".$keyed."\n".hash('xxh128', $lists[$url])] ??= $this->bits($lists[$url], $url, $issuer, $keys, $at);
        if (is_array($bits)) {
            return $bits;
        }

        // §3.2 step 10
        $entries = strlen($bits) * 8;
        if ($index >= $entries) {
            return $unavailable(sprintf('the statusListIndex %d is outside the status list of %d entries', $index, $entries));
        }

        // §2.2: index 0 is the left-most bit
        return (ord($bits[intdiv($index, 8)]) >> (7 - $index % 8)) & 1
            ? [StatusCode::CawgIcaCredentialRevoked, sprintf('the credential is revoked: bit %d of its status list is set (CAWG 1.4 §8.1.5.2.7)', $index)]
            : [StatusCode::CawgIcaCredentialNotRevoked, sprintf('the credential is not revoked: bit %d of its status list, signed by its issuer, is unset (CAWG 1.4 §8.1.5.2.7)', $index)];
    }

    /**
     * The bitstring of the status list given for $url, or why it does not do: everything of §3.2 that does not
     * depend on the entry.
     *
     * @param  list<PublicKey>|null  $keys
     * @return string|array{0: StatusCode, 1: string}
     */
    private function bits(string $bytes, string $url, string $issuer, ?array $keys, int $at): string|array
    {
        $unavailable = static fn (string $why): array => [StatusCode::CawgIcaRevocationUnavailable, $why.' (CAWG 1.4 §8.1.5.2.7, W3C Bitstring Status List 1.0 §3.2)'];
        if (strlen($bytes) > self::MAX_LIST_BYTES) {
            return $unavailable(sprintf('the given status list is %d bytes, over the limit of %d', strlen($bytes), self::MAX_LIST_BYTES));
        }

        // §3.2 step 4, §3.6: the list's proof, a COSE_Sign1 as the credential's, by the credential's issuer
        $sign1 = IcaCredentialCheck::coseSign1($bytes);
        if (is_string($sign1)) {
            return $unavailable('the given status list is not a COSE_Sign1: '.$sign1);
        }
        [$protected, $payload, $protectedBytes, $signature] = $sign1;
        $alg = $protected[1] ?? null;
        if (! is_int($alg) || ! in_array($alg, IcaCredentialCheck::ALGORITHMS, true) || ($protected[3] ?? null) !== IcaCredentialCheck::CONTENT_TYPE || ! $payload instanceof CborBytes) {
            return $unavailable('the given status list is not signed as the credential is: an alg of CAWG 1.4 §8.1.5.2.1, the content type application/vc, an attached payload');
        }
        if ($keys === null || $keys === []) {
            return $unavailable('the issuer\'s key could not be read, so the status list\'s signature cannot be verified');
        }
        $message = "\x84\x6aSignature1".IcaCredentialCheck::bstr($protectedBytes).IcaCredentialCheck::bstr('').IcaCredentialCheck::bstr($payload->bytes);
        if (! $this->verifies($alg, $message, $signature, $keys)) {
            return $unavailable('the status list\'s signature does not verify with a key of the credential\'s issuer');
        }

        $list = $this->credential($payload->bytes);
        if (is_string($list)) {
            return $unavailable('the given status list is not a bitstring status list credential: '.$list);
        }
        [$vc, $subject] = $list;
        // amendment 16: the caller names the URL; a list's own id (§2.2: it MAY match) must then be that URL
        if (property_exists($vc, 'id') && $vc->id !== $url) {
            return $unavailable('the given status list\'s id is not the URL it was given for, the entry\'s statusListCredential');
        }
        $listIssuer = property_exists($vc, 'issuer') ? $vc->issuer : null;
        if ($listIssuer instanceof \stdClass && property_exists($listIssuer, 'id')) {
            $listIssuer = $listIssuer->id;
        }
        if ($listIssuer !== $issuer) {
            return $unavailable('the status list\'s issuer is not the credential\'s issuer, the only one accepted here');
        }
        // decision 3: valid at the validation time (VC data model 2.0 §4.6)
        foreach (['validFrom' => 1, 'validUntil' => -1] as $name => $sign) {
            if (property_exists($vc, $name)) {
                $time = IcaCredentialCheck::dateTime($vc->{$name});
                if ($time === null || ($time - $at) * $sign > 0) {
                    return $unavailable(sprintf('the status list\'s %s is %s', $name, $time === null ? 'not an RFC 3339 date-time' : ($sign > 0 ? 'after the validation time' : 'before the validation time')));
                }
            }
        }
        // §3.2 step 5: for revocation
        $purposes = property_exists($subject, 'statusPurpose') ? $subject->statusPurpose : null;
        if (! ($purposes === 'revocation' || (is_array($purposes) && in_array('revocation', $purposes, true)))) {
            return $unavailable('the status list is not for revocation');
        }

        // §3.2 steps 6–8, §3.4: Multibase base64url without padding, then GZIP, bounded
        $encoded = property_exists($subject, 'encodedList') ? $subject->encodedList : null;
        if (! is_string($encoded) || preg_match('/\Au[A-Za-z0-9_-]+\z/', $encoded) !== 1) {
            return $unavailable('the status list\'s encodedList is not Multibase base64url without padding');
        }
        $compressed = base64_decode(strtr(substr($encoded, 1), '-_', '+/'), true);
        if (! is_string($compressed)) {
            return $unavailable('the status list\'s encodedList is not base64url');
        }
        if (! $this->gzip) {
            return $unavailable('the status list\'s bitstring is GZIP-compressed, and reading it needs ext-zlib, which is not loaded');
        }
        if (strlen($compressed) < 18 || ! str_starts_with($compressed, "\x1f\x8b")) {
            return $unavailable('the status list\'s bitstring is not a GZIP stream');
        }
        // gzdecode()'s max_length is not exact (measured on PHP 8.5.12: a limit of 99 returned 100 bytes), so the
        // length is checked again after it
        $bits = @gzdecode($compressed, self::MAX_BITSTRING_BYTES);
        if (! is_string($bits) || strlen($bits) > self::MAX_BITSTRING_BYTES) {
            return $unavailable(sprintf('the status list\'s bitstring does not decompress within %d bytes', self::MAX_BITSTRING_BYTES));
        }

        // §3.2 step 9
        $entries = strlen($bits) * 8;
        if ($entries < self::MIN_ENTRIES) {
            return $unavailable(sprintf('the status list holds %d entries, fewer than the %d required', $entries, self::MIN_ENTRIES));
        }

        return $bits;
    }

    /** @param  list<PublicKey>  $keys */
    private function verifies(int $alg, string $message, string $signature, array $keys): bool
    {
        foreach ($keys as $key) {
            try {
                if ($this->signatures->verifyWith($alg, $message, $signature, $key)) {
                    return true;
                }
            } catch (CoseException) {
                // a key that does not fit the alg verifies nothing
            }
        }

        return false;
    }

    /** @return array{0: \stdClass, 1: \stdClass}|string the credential and its subject, or why not */
    private function credential(string $json): array|string
    {
        try {
            $vc = json_decode($json, false, self::MAX_DEPTH, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            return 'not JSON within a depth of '.self::MAX_DEPTH.': '.$e->getMessage();
        }
        if (! $vc instanceof \stdClass) {
            return 'not a JSON object';
        }
        $contexts = property_exists($vc, '@context') ? $vc->{'@context'} : null;
        if (! is_array($contexts) || ($contexts[0] ?? null) !== 'https://www.w3.org/ns/credentials/v2') {
            return '@context does not begin with the context of data model 2.0';
        }
        $types = property_exists($vc, 'type') ? $vc->type : null;
        if (! is_array($types) || count(array_filter(self::TYPES, static fn (string $type): bool => in_array($type, $types, true))) !== count(self::TYPES)) {
            return 'type does not hold VerifiableCredential and BitstringStatusListCredential (§2.2)';
        }
        $subject = property_exists($vc, 'credentialSubject') ? $vc->credentialSubject : null;
        if (! $subject instanceof \stdClass || ! property_exists($subject, 'type') || $subject->type !== 'BitstringStatusList') {
            return 'credentialSubject is not an object of type BitstringStatusList (§2.2)';
        }

        return [$vc, $subject];
    }
}
