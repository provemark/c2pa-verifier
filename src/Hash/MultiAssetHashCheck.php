<?php

declare(strict_types=1);

namespace Provemark\C2paVerifier\Hash;

use Provemark\C2paVerifier\Cbor\CborBytes;
use Provemark\C2paVerifier\Container\ContainerException;
use Provemark\C2paVerifier\Container\ManifestStoreBytes;
use Provemark\C2paVerifier\Container\StreamReader;
use Provemark\C2paVerifier\Jumbf\Superbox;
use Provemark\C2paVerifier\Manifest\HashedUri;
use Provemark\C2paVerifier\Manifest\Manifest;
use Provemark\C2paVerifier\Manifest\ManifestException;
use Provemark\C2paVerifier\Report\StatusCode;
use Provemark\C2paVerifier\Report\ValidationStatus;

/**
 * The multi-asset hash (SPEC-094; C2PA 2.4 §15.12.4, §18.9): a file that is
 * several files in a row, listed part by part, each part with its own hash
 * and the word of the signer on whether it may be missing. Read only after
 * the hard binding mismatched. A match says that every byte still in the
 * file was signed and that only optional parts are gone.
 *
 * The whole list is read before a byte of the asset is hashed.
 *
 * @internal SPEC-025: not part of the public API. It may change, move or be
 * removed in any release; the contract is the nine classes named in the README.
 */
final readonly class MultiAssetHashCheck
{
    public const DEFAULT_MAX_PARTS = 64;

    public const LABEL = 'c2pa.hash.multi-asset';

    private const PART_LABEL = 'c2pa.hash.data.part';

    public function __construct(
        private DataHashCheck $dataHash = new DataHashCheck,
        private HashedUriCheck $hashedUris = new HashedUriCheck,
        private int $maxParts = self::DEFAULT_MAX_PARTS,
    ) {}

    /**
     * Null when the claim makes no multi-asset hash, or not the one in the
     * store: the hard binding's failure then stands.
     *
     * @param  resource  $stream  the asset, readable and seekable
     * @param  ExclusionAllowance  $first  where the format allows an exclusion beyond the store, in the first part only (SPEC-069)
     */
    public function check(Manifest $manifest, $stream, ManifestStoreBytes $store, ExclusionAllowance $first): ?ValidationStatus
    {
        $lists = $references = [];
        // a v2 claim only gathers what is not its own statement (§10.2.2); a v1 claim's one list is read as created
        foreach ($manifest->claim->createdAssertions as $reference) {
            $box = self::boxOf($manifest, $reference->url, self::LABEL);
            if ($box !== null && HardBindings::baseLabel($box->description->label) === self::LABEL) {
                $references[] = $reference;
                $lists[spl_object_id($box)] = $box->description->label;
            }
        }
        if ($references === [] || $lists === []) {
            return null;
        }
        // together, so that a box the claim names a thousand times is hashed once (amendment 4)
        foreach ($this->hashedUris->checkEntries($manifest, $references) as $status) {
            if ($status->code !== StatusCode::AssertionHashedUriMatch) {
                return null;   // not what the signer saw
            }
        }
        $label = reset($lists);
        $url = sprintf('self#jumbf=/c2pa/%s/c2pa.assertions/%s', $manifest->label, $label);
        if (count($lists) > 1) {
            return new ValidationStatus(StatusCode::AssertionMultiAssetHashMalformed, $url, sprintf('the claim lists %d multi-asset hashes (%s); which one describes the file cannot be told', count($lists), implode(', ', $lists)));
        }

        try {
            $end = (new StreamReader($stream, 'asset'))->end();
            $parts = $this->parts($manifest, ($manifest->assertions[$label] ?? null)?->data);

            return new ValidationStatus(StatusCode::AssertionMultiAssetHashMatch, $url, $this->compare($manifest, $parts, $stream, $store, $first, $end));
        } catch (MultiAssetHashException $e) {
            return new ValidationStatus($e->status, $url, $e->getMessage());
        } catch (ContainerException $e) {
            return new ValidationStatus(StatusCode::AssertionMultiAssetHashMismatch, $url, sprintf('the asset could not be read: %s', $e->getMessage()));
        }
    }

    /**
     * The list, fail-closed: its shape, the parts in a row from byte 0, and
     * what each one refers to.
     *
     * @return non-empty-list<array{start: int, length: int, optional: bool, label: string, reference: HashedUri}>
     *
     * @throws MultiAssetHashException
     */
    private function parts(Manifest $manifest, mixed $data): array
    {
        $malformed = static fn (string $why): MultiAssetHashException => new MultiAssetHashException(StatusCode::AssertionMultiAssetHashMalformed, sprintf('%s: %s (C2PA 2.4 §18.9)', self::LABEL, $why));
        $list = is_array($data) ? ($data['parts'] ?? null) : null;
        if (! is_array($list) || ! array_is_list($list) || $list === []) {
            throw $malformed('it has no list of parts');
        }
        if (count($list) > $this->maxParts) {
            throw $malformed(sprintf('%d parts exceed the limit of %d', count($list), $this->maxParts));
        }

        $claimed = [];
        foreach ([...$manifest->claim->createdAssertions, ...$manifest->claim->gatheredAssertions] as $reference) {
            $box = self::boxOf($manifest, $reference->url, self::PART_LABEL);
            if ($box !== null) {
                $claimed[spl_object_id($box)] = true;
            }
        }

        $parts = [];
        $next = 0;
        foreach ($list as $i => $part) {
            if (! is_array($part)) {
                throw $malformed(sprintf('part %d is not a map', $i));
            }
            $location = $part['location'] ?? null;
            if (! is_array($location)) {
                throw $malformed(sprintf('part %d has no location', $i));
            }
            if (array_key_exists('bmffBox', $location)) {
                throw $malformed(sprintf('part %d is located by a bmffBox, a form not supported by this verifier', $i));
            }
            $start = $location['byteOffset'] ?? null;
            $length = $location['length'] ?? null;
            if (! is_int($start) || ! is_int($length) || $start < 0 || $length < 0 || count($location) !== 2) {
                throw $malformed(sprintf('the location of part %d is not a byteOffset and a length, two integers of 0 or more', $i));
            }
            if ($start !== $next) {
                throw $malformed(sprintf('part %d starts at %d, where %d was due: the parts follow each other from byte 0', $i, $start, $next));
            }
            if ($length > PHP_INT_MAX - $start) {
                throw $malformed(sprintf('part %d ends past the largest integer', $i));
            }
            $next = $start + $length;
            $optional = array_key_exists('optional', $part) ? $part['optional'] : false;
            if (! is_bool($optional)) {
                throw $malformed(sprintf('part %d: optional is not a boolean', $i));
            }

            $map = $part['hashAssertion'] ?? null;
            $uri = is_array($map) ? ($map['url'] ?? null) : null;
            $hash = is_array($map) ? ($map['hash'] ?? null) : null;
            $alg = is_array($map) ? ($map['alg'] ?? '') : null;
            if (! is_string($uri) || ! $hash instanceof CborBytes || ! is_string($alg)) {
                throw $malformed(sprintf('part %d has no hashAssertion that is a hashed URI', $i));
            }
            $box = self::boxOf($manifest, $uri);
            $label = $box?->description->label;
            if ($label !== null && HardBindings::baseLabel($label) !== self::PART_LABEL) {
                throw $malformed(sprintf('part %d refers to a %s, a form not supported by this verifier: only %s is', $i, $label, self::PART_LABEL));
            }
            if ($box === null || $label === null || ! isset($claimed[spl_object_id($box)])) {
                throw $malformed(sprintf('part %d refers to %s, which is no assertion of this manifest that the claim lists', $i, $uri));
            }
            // an empty alg is an absent one: the Pixel 10 writes it so
            $parts[] = ['start' => $start, 'length' => $length, 'optional' => $optional, 'label' => $label, 'reference' => new HashedUri($uri, $hash, $alg === '' ? null : $alg)];
        }

        return $parts;
    }

    /**
     * What is in the file against the list.
     *
     * @param  non-empty-list<array{start: int, length: int, optional: bool, label: string, reference: HashedUri}>  $parts
     * @param  resource  $stream
     * @return string the explanation of a match
     *
     * @throws MultiAssetHashException
     */
    private function compare(Manifest $manifest, array $parts, $stream, ManifestStoreBytes $store, ExclusionAllowance $first, int $end): string
    {
        $mismatch = static fn (string $why): MultiAssetHashException => new MultiAssetHashException(StatusCode::AssertionMultiAssetHashMismatch, $why);
        $place = [];
        foreach ($parts as $i => $part) {
            $place[$i] = sprintf('[%d, %d]', $part['start'], $part['length']);
        }

        // every reference, also that of a part that is missing
        foreach ($this->hashedUris->checkEntries($manifest, array_column($parts, 'reference')) as $i => $status) {
            if ($status->code !== StatusCode::AssertionHashedUriMatch) {
                throw $mismatch(sprintf('the reference of part %d: %s', $i, $status->explanation));
            }
        }

        $present = $missing = [];
        foreach ($parts as $i => $part) {
            if ($part['start'] >= $end) {
                if (! $part['optional']) {
                    throw new MultiAssetHashException(StatusCode::AssertionMultiAssetHashMissingPart, sprintf('part %d %s (start, length) is not in the file, which ends at %d, and the signer did not mark it optional', $i, $place[$i], $end));
                }
                $missing[] = $place[$i];
            } elseif ($part['length'] > $end - $part['start']) {
                throw $mismatch(sprintf('part %d %s (start, length) is cut: the file ends at %d', $i, $place[$i], $end));
            } else {
                $present[$i] = $part;
            }
        }

        // the store lies in the parts that are there, each piece whole in one of them
        $ranges = [];
        foreach ($store->ranges as $piece) {
            $home = null;
            foreach ($present as $i => $part) {
                if ($part['start'] <= $piece['start'] && $piece['start'] + $piece['length'] <= $part['start'] + $part['length']) {
                    $home = $i;
                    break;
                }
            }
            if ($home === null) {
                throw $mismatch(sprintf('no part holds the manifest store at [%d, %d] (start, length) whole', $piece['start'], $piece['length']));
            }
            $ranges[$home][] = ['start' => $piece['start'] - $present[$home]['start'], 'length' => $piece['length']];
        }

        $notes = [];
        foreach ($present as $i => $part) {
            $allowance = $i === 0 ? $first : new NoExclusionAllowance('a part after the first');
            foreach ($this->dataHash->checkPart($manifest, $part['label'], $stream, $ranges[$i] ?? [], $allowance, $part['start'], $part['length']) as $status) {
                if ($status->code->isFailure()) {
                    throw $mismatch(sprintf('part %d %s (start, length): %s', $i, $place[$i], $status->explanation));
                }
                if ($status->code->isInformational()) {
                    $notes[] = sprintf('; part %d: %s', $i, $status->explanation);   // bytes nobody signed are never left unsaid
                }
            }
        }

        // last, as c2patool: a store that grew under an update manifest is a mismatch above, not bytes too many
        $last = $parts[count($parts) - 1];
        $listed = $last['start'] + $last['length'];
        if ($listed < $end) {
            throw new MultiAssetHashException(StatusCode::AssertionMultiAssetHashMalformed, sprintf('the parts end at %d and the file at %d: %d bytes are in no part (C2PA 2.4 §15.12.4)', $listed, $end, $end - $listed));
        }

        return sprintf('multi-asset hash valid: %d of %d parts are in the file, each as signed, and cover all its %d bytes', count($present), count($parts), $end)
            .($missing === [] ? '' : sprintf('; not in the file, and optional by the signer\'s word: %s (start, length)', implode(', ', $missing)))
            .implode('', $notes);
    }

    /**
     * The assertion a URI names, if it is one in this manifest's own
     * assertion store. With $label, a URI without it is not looked up: the
     * box's label is the URI's last segment, and a claim may list thousands.
     */
    private static function boxOf(Manifest $manifest, string $uri, string $label = ''): ?Superbox
    {
        if (! str_contains($uri, $label)) {
            return null;
        }
        try {
            $box = $manifest->resolve($uri);
        } catch (ManifestException) {
            return null;
        }

        return in_array($box, $manifest->assertionStore->children, true) ? $box : null;
    }
}
