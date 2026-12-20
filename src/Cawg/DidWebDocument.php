<?php

declare(strict_types=1);

namespace Provemark\C2paVerifier\Cawg;

use Provemark\C2paVerifier\Cose\PublicKey;
use Provemark\C2paVerifier\Trust\TrustSettings;

/**
 * The keys of a `did:web` issuer, read from a DID document the caller gives; nothing is ever fetched (SPEC-095
 * amendment 7). The document's `id` is the issuer's DID; its `assertionMethod` (DID Core §5.3.2) names, by
 * reference into `verificationMethod` or embedded, the verification methods the DID's controller authorises
 * to sign assertions. Each must lie in this document, be of type `JsonWebKey2020` (CAWG 1.2 §8.1.4.3) or
 * `JsonWebKey`, and carry a `publicKeyJwk` read as strictly as a `did:jwk`'s. One that does not refuses the
 * whole document.
 *
 * @internal SPEC-025: not part of the public API. It may change, move or be removed in any release; the
 * contract is the classes named in the README.
 */
final class DidWebDocument
{
    public const MAX_DOCUMENT_BYTES = TrustSettings::MAX_DID_DOCUMENT_BYTES;

    public const MAX_DEPTH = 16;

    public const MAX_METHODS = 16;

    public const TYPES = ['JsonWebKey2020', 'JsonWebKey'];

    /**
     * @return non-empty-list<PublicKey> the key of every assertion method, in the document's order
     *
     * @throws CawgException why the document gives no usable key for $did
     */
    public static function assertionKeys(string $did, string $document): array
    {
        if ($document === '' || strlen($document) > self::MAX_DOCUMENT_BYTES) {
            throw new CawgException(sprintf('the DID document is %d bytes; it must be 1 to %d', strlen($document), self::MAX_DOCUMENT_BYTES));
        }
        try {
            $doc = json_decode($document, true, self::MAX_DEPTH, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new CawgException('the DID document is not a JSON object within a depth of '.self::MAX_DEPTH.': '.$e->getMessage());
        }
        if (! is_array($doc) || array_is_list($doc)) {
            throw new CawgException('the DID document is not a JSON object (DID Core §6.2)');
        }
        if (($doc['id'] ?? null) !== $did) {
            throw new CawgException('the DID document\'s id is not the issuer\'s DID (DID Core §5.1.1)');
        }

        $methods = [];
        $listed = $doc['verificationMethod'] ?? [];
        if (! is_array($listed) || ! array_is_list($listed) || count($listed) > self::MAX_METHODS) {
            throw new CawgException(sprintf('verificationMethod is not a list of at most %d entries (DID Core §5.2)', self::MAX_METHODS));
        }
        foreach ($listed as $method) {
            $id = is_array($method) && is_string($method['id'] ?? null) ? self::absolute($did, $method['id']) : null;
            if ($id === null) {
                throw new CawgException('a verificationMethod entry is not an object with an id (DID Core §5.2)');
            }
            $methods[$id] = $method;
        }

        $assertion = $doc['assertionMethod'] ?? null;
        if (! is_array($assertion) || ! array_is_list($assertion) || $assertion === [] || count($assertion) > self::MAX_METHODS) {
            throw new CawgException(sprintf('assertionMethod is not a list of 1 to %d entries, so the document names no key to sign assertions with (DID Core §5.3.2; CAWG 1.2 §8.1.5.2.3)', self::MAX_METHODS));
        }
        $keys = [];
        foreach ($assertion as $i => $entry) {
            if (is_string($entry)) {
                $id = self::absolute($did, $entry);
                if (! str_starts_with($id, $did.'#')) {
                    throw new CawgException(sprintf('assertionMethod[%d] references a verification method outside this document; another DID is not resolved here', $i));
                }
                $method = $methods[$id] ?? throw new CawgException(sprintf('assertionMethod[%d] references a verification method the document does not hold', $i));
            } elseif (is_array($entry) && ! array_is_list($entry)) {
                $method = $entry;
            } else {
                throw new CawgException(sprintf('assertionMethod[%d] is neither a reference nor an embedded verification method (DID Core §5.3)', $i));
            }
            $keys[] = self::key($did, $method, $i);
        }

        return $keys;
    }

    /** @param  array<array-key, mixed>  $method */
    private static function key(string $did, array $method, int $i): PublicKey
    {
        $id = is_string($method['id'] ?? null) ? self::absolute($did, $method['id']) : '';
        if (! str_starts_with($id, $did.'#')) {
            throw new CawgException(sprintf('assertionMethod[%d] is a verification method whose id is not in this document', $i));
        }
        if (! in_array($method['type'] ?? null, self::TYPES, true)) {
            throw new CawgException(sprintf('assertionMethod[%d] is not of type JsonWebKey2020 or JsonWebKey (CAWG 1.2 §8.1.4.3)', $i));
        }
        $jwk = $method['publicKeyJwk'] ?? null;
        if (! is_array($jwk) || array_is_list($jwk)) {
            throw new CawgException(sprintf('assertionMethod[%d] has no publicKeyJwk object', $i));
        }
        foreach (DidJwk::PRIVATE_MEMBERS as $member) {
            if (array_key_exists($member, $jwk)) {
                throw new CawgException(sprintf('assertionMethod[%d]\'s JWK holds the private member "%s"; a document publishes public keys only (RFC 7517 §9.1)', $i, $member));
            }
        }
        if (array_key_exists('use', $jwk) && $jwk['use'] !== 'sig') {
            throw new CawgException(sprintf('assertionMethod[%d]\'s JWK has a use that is not "sig" (RFC 7517 §4.2)', $i));
        }
        try {
            return DidJwk::key($jwk);
        } catch (CawgException $e) {
            throw new CawgException(sprintf('assertionMethod[%d]: %s', $i, $e->getMessage()));
        }
    }

    /** A DID URL made absolute against the document's DID: `#frag` becomes `<did>#frag` (DID Core §3.2.2). */
    private static function absolute(string $did, string $url): string
    {
        return str_starts_with($url, '#') ? $did.$url : $url;
    }
}
