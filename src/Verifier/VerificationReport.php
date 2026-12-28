<?php

declare(strict_types=1);

namespace Provemark\C2paVerifier\Verifier;

use Provemark\C2paVerifier\Cawg\IcaCredentialCheck;
use Provemark\C2paVerifier\Manifest\ManifestStore;
use Provemark\C2paVerifier\Report\ValidationResult;
use Provemark\C2paVerifier\Trust\TrustListIdentity;

/**
 * What Verifier::verify() answers (SPEC-013): the container format, whether
 * a manifest store was found, the store as parsed (null when there was
 * none, or it could not be read), the validation result, and the active
 * manifest's signature_info (SPEC-015). toArray() is c2patool's shape — active_manifest, manifests, validation_results,
 * validation_state, validation_status — plus format, has_manifest and
 * checks_performed, so that a consumer can tell a partial verdict from a
 * complete one and an unsigned file from a broken one.
 */
final readonly class VerificationReport
{
    /**
     * @param  array{alg: string, issuer: ?string, common_name: string, cert_serial_number: string, time?: string}|null  $signatureInfo  the active manifest's signer as c2patool prints it (SPEC-015), with `time` when the timestamp validated (SPEC-017); null when the chain could not be read
     * @param  string|null  $remoteManifestUrl  a manifest declared by URL in the file's XMP, never fetched (SPEC-013 amendment 9)
     * @param  \DateTimeImmutable|null  $validationTime  the time judged at where no trusted timestamp gave one: SPEC-073's, or the clock when verify() started (SPEC-075)
     * @param  list<TrustListIdentity>  $trustLists  the lists given to verify() (SPEC-081), read through trustLists()
     * @param  array<int|string, ManifestEvidence>  $evidence  by manifest label (SPEC-082), read through evidence()
     * @param  list<IdentityReport>  $identities  the CAWG identities checked (SPEC-097), read through identities()
     */
    public function __construct(
        public string $format,
        public bool $hasManifest,
        /**
         * The parsed manifest store, or null when the file carries none.
         *
         * @internal SPEC-025: an escape hatch, not part of the public API. Reading it
         * reaches the whole parse model — the manifests, their claims, their
         * assertions — which may change, move or be removed in any release, and will,
         * as this verifier gains formats. It stays public and it works; what it does
         * not carry is a promise. The supported report is $result, $format,
         * $hasManifest, $remoteManifestUrl, $signatureInfo, toArray() and toJson().
         */
        public ?ManifestStore $store,
        public ValidationResult $result,
        public ?array $signatureInfo = null,
        public ?string $remoteManifestUrl = null,
        public ?\DateTimeImmutable $validationTime = null,
        private array $trustLists = [],
        private array $evidence = [],
        private array $identities = [],
    ) {}

    /**
     * Each CAWG identity assertion checked (SPEC-097 AC5, AC6): who it names and its own state, in the order
     * checked, the active manifest's first, then those of each manifest the ingredient graph reaches. Empty
     * without an identity or a manifest. Not in toArray(), which shows the content in each assertion's data.
     *
     * @return list<IdentityReport>
     */
    public function identities(): array
    {
        return $this->identities;
    }

    /**
     * What the verdict rested on (SPEC-082), one entry per manifest whose signature was judged, by its
     * label: the active manifest first, then each ingredient manifest in the order checked. Empty when no
     * manifest was judged. Not in toArray() or toCrJson(), whose shapes stay as they are.
     *
     * @return array<int|string, ManifestEvidence>
     */
    public function evidence(): array
    {
        return $this->evidence;
    }

    /**
     * Which trust lists the verdict was judged against (SPEC-081): one identity per list given to
     * verify() through TrustSettings::fromTrustLists(), in the order given; empty without settings
     * or with a settings document. Not in toArray() or toCrJson(), whose shapes stay as they are.
     *
     * @return list<TrustListIdentity>
     */
    public function trustLists(): array
    {
        return $this->trustLists;
    }

    /**
     * The evidence as a document to keep (SPEC-089), format version 1 of docs/evidence-format.md: the verdict
     * it is the evidence of, trustLists(), and evidence() with DER bytes in base64. Not in toArray().
     *
     * @return array<string, mixed>
     */
    public function evidenceToArray(): array
    {
        return EvidenceDocument::of($this);
    }

    /** evidenceToArray() as JSON, pretty-printed and deterministic: the same file, settings and time give the same text (SPEC-089). */
    public function evidenceToJson(): string
    {
        return EvidenceDocument::json($this);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $store = $this->store?->toArray() ?? ['active_manifest' => null, 'manifests' => []];
        $store['manifests'] = self::withIdentities($this->store, $store['manifests']);
        if ($this->signatureInfo !== null && $this->store !== null && is_array($store['manifests']) && is_array($store['manifests'][$this->store->active->label] ?? null)) {
            $store['manifests'][$this->store->active->label]['signature_info'] = $this->signatureInfo;
        }
        $result = $this->result->toArray();

        return [
            'active_manifest' => $store['active_manifest'],
            'manifests' => $store['manifests'],
            'validation_results' => $result['validation_results'],
            'validation_state' => $result['validation_state'],
        ] + (array_key_exists('validation_status', $result) ? ['validation_status' => $result['validation_status']] : []) + [
            'format' => $this->format,
            'has_manifest' => $this->hasManifest,
        ] + ($this->remoteManifestUrl === null ? [] : ['remote_manifest' => $this->remoteManifestUrl]) + [
            'checks_performed' => $result['checks_performed'],
        ];
    }

    /**
     * The manifests of toArray() with each CAWG identity assertion's data shown as c2patool 0.29.1 shows it
     * (SPEC-097): an identity claims aggregation credential as its verifiable credential (as signed, amendment 1),
     * an X.509 identity as signature_info and signer_payload (AC2), a failing one too, its failure in the status
     * codes beside it. What cannot be read keeps SPEC-007's rendering.
     */
    private static function withIdentities(?ManifestStore $store, mixed $manifests): mixed
    {
        if ($store === null || ! is_array($manifests)) {
            return $manifests;
        }
        foreach ($store->manifests as $label => $manifest) {
            $rendered = $manifests[$label] ?? null;
            if (! is_array($rendered) || ! is_array($rendered['assertions'] ?? null)) {
                continue;
            }
            $assertions = $rendered['assertions'];
            foreach ($assertions as $i => $assertion) {
                $name = is_array($assertion) ? ($assertion['label'] ?? null) : null;
                if (! is_array($assertion) || ! is_string($name) || ! isset($manifest->assertions[$name])) {
                    continue;
                }
                $base = (string) preg_replace('/__\d+\z/', '', $name);
                if ($base !== 'cawg.identity' && ! str_starts_with($base, 'cawg.identity.')) {
                    continue;
                }
                $data = $manifest->assertions[$name]->data;
                $credential = IcaCredentialCheck::shownCredential($data);
                if ($credential !== null) {
                    $assertion['data'] = $credential;
                    $assertions[$i] = $assertion;

                    continue;
                }
                // an X.509 identity: its own leaf's signature_info beside signer_payload as rendered (AC2)
                $info = SignatureInfo::ofIdentity($data);
                $shown = is_array($assertion['data'] ?? null) ? $assertion['data'] : null;
                if ($info !== null && $shown !== null && array_key_exists('signer_payload', $shown)) {
                    $assertion['data'] = ['signature_info' => $info, 'signer_payload' => $shown['signer_payload']];
                    $assertions[$i] = $assertion;
                }
            }
            $rendered['assertions'] = $assertions;
            $manifests[$label] = $rendered;
        }

        return $manifests;
    }

    public function toJson(): string
    {
        $array = $this->toArray();
        if (is_array($array['manifests']) && $array['manifests'] !== []) {
            // keyed by label, an object even when PHP holds a label of digits only as an integer (SPEC-007 amendment 11)
            $array['manifests'] = (object) $array['manifests'];
        }

        return json_encode($array, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    /** The report as crJSON (C2PA 2.4 crJSON; SPEC-075): the same verdict, written for the conformance programme's harness. */
    public function toCrJson(): string
    {
        return json_encode(CrJsonDocument::of($this), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_PRESERVE_ZERO_FRACTION);
    }
}
