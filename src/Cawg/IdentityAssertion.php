<?php

declare(strict_types=1);

namespace Provemark\C2paVerifier\Cawg;

use Provemark\C2paVerifier\Cbor\CborBytes;
use Provemark\C2paVerifier\Manifest\HashedUri;

/**
 * A CAWG identity assertion as CAWG Identity Assertion 1.4 §5.2 writes it
 * (SPEC-095, amendment 1): a map with `signer_payload`, `signature`, `pad1`
 * and an optional `pad2`. The signer payload holds `referenced_assertions`
 * (hashed URIs), `sig_type` and an optional `role`. Every other key is
 * ignored (§7.1); every other shape is refused. What the credential in
 * `signature` says is not read here.
 *
 * @internal SPEC-025: not part of the public API. It may change, move or be
 * removed in any release; the contract is the classes named in the README.
 */
final readonly class IdentityAssertion
{
    /**
     * @param  list<HashedUri>  $referencedAssertions
     * @param  list<string>  $roles
     */
    private function __construct(
        public array $referencedAssertions,
        public string $sigType,
        public array $roles,
        public string $signature,
        public string $pad1,
        public ?string $pad2,
    ) {}

    /** @throws CawgException when $data is not the map of §5.2 */
    public static function fromData(mixed $data): self
    {
        $map = self::map($data, 'the identity assertion');
        $payload = self::map($map['signer_payload'] ?? null, 'signer_payload');

        $references = $payload['referenced_assertions'] ?? null;
        if (! is_array($references) || ! array_is_list($references)) {
            throw new CawgException('signer_payload.referenced_assertions is not a list');
        }
        // [1* $hashed-uri-map]: an empty list is left to §7.1's hard_binding_missing, the code that names it and the one
        // c2pa-rs gives its no_hard_binding.jpg on purpose (amendment 12)
        $uris = [];
        foreach ($references as $i => $entry) {
            $uris[] = self::hashedUri($entry, $i);
        }

        $sigType = $payload['sig_type'] ?? null;
        if (! is_string($sigType) || $sigType === '') {
            // tstr .size (1..max-tstr-length): C2PA gives max-tstr-length no value, so one byte at least (amendment 12)
            throw new CawgException('signer_payload.sig_type is not text of one byte at least');
        }

        // ? "role": [1* (tstr .size (1..max-tstr-length))]: absent, or a list of one non-empty text at least
        $roles = array_key_exists('role', $payload) ? $payload['role'] : [];
        if (array_key_exists('role', $payload) && (! is_array($roles) || ! array_is_list($roles) || $roles === [])) {
            throw new CawgException('signer_payload.role is present but not a list of one role at least');
        }
        foreach ($roles as $role) {
            if (! is_string($role) || $role === '') {
                throw new CawgException('signer_payload.role holds something that is not text of one byte at least');
            }
            // §5.1.2 lets other roles be used "subject to the restrictions described in" §5.3: a rule for the writer.
            // cawg.identity.cbor.invalid is for the CDDL `identity` rule (§9), whose role is any non-empty text, so
            // a role outside §5.3 is kept as written (SPEC-095 amendment 42, which takes back amendment 38 for roles)
        }

        // ? "pad2": bstr: absent, or a byte string (null is neither)
        $pad2 = array_key_exists('pad2', $map) ? $map['pad2'] : null;
        if (array_key_exists('pad2', $map) && ! $pad2 instanceof CborBytes) {
            throw new CawgException('pad2 is present but not a byte string');
        }

        return new self(
            $uris,
            $sigType,
            $roles,
            self::bytes($map['signature'] ?? null, 'signature'),
            self::bytes($map['pad1'] ?? null, 'pad1'),
            $pad2 === null ? null : self::bytes($pad2, 'pad2'),
        );
    }

    /** Whether `pad1` and `pad2` hold zero bytes only (§6.2). */
    public function padIsZero(): bool
    {
        return trim($this->pad1, "\0") === '' && trim($this->pad2 ?? '', "\0") === '';
    }

    /** @return array<int|string, mixed> */
    private static function map(mixed $value, string $what): array
    {
        // a list has no text keys, so it fails at the first field asked for
        if (! is_array($value)) {
            throw new CawgException(sprintf('%s is not a map', $what));
        }

        return $value;
    }

    private static function bytes(mixed $value, string $field): string
    {
        if (! $value instanceof CborBytes) {
            throw new CawgException(sprintf('%s is not a byte string', $field));
        }

        return $value->bytes;
    }

    private static function hashedUri(mixed $entry, int $i): HashedUri
    {
        if (! is_array($entry) || ! is_string($entry['url'] ?? null)) {
            throw new CawgException(sprintf('signer_payload.referenced_assertions[%d] is not a hashed URI with a url', $i));
        }
        $hash = $entry['hash'] ?? null;
        if (! $hash instanceof CborBytes) {
            throw new CawgException(sprintf('signer_payload.referenced_assertions[%d]: hash is not a byte string', $i));
        }
        $alg = $entry['alg'] ?? null;
        if ($alg !== null && ! is_string($alg)) {
            throw new CawgException(sprintf('signer_payload.referenced_assertions[%d]: alg is not text', $i));
        }

        return new HashedUri($entry['url'], $hash, $alg);
    }
}
