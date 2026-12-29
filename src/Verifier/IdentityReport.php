<?php

declare(strict_types=1);

namespace Provemark\C2paVerifier\Verifier;

use Provemark\C2paVerifier\Report\ValidationState;

/**
 * One CAWG identity assertion (SPEC-097 AC5, AC6): which assertion it is, who it names, and whether that is
 * checked. `state` is the identity's own: `Trusted` when its credential is valid and trusted, `Valid` when the
 * only failure is an issuer or certificate that is not trusted, `Invalid` otherwise, and wherever the C2PA
 * validation failed (CAWG 1.4 §9.4.6). Read the content only with the state: an `Invalid` identity's names are
 * what its bytes say, not what was checked. The codes behind the state are in the report's result, at the
 * assertion's URI.
 */
final readonly class IdentityReport
{
    /**
     * @param  string  $manifest  the label of the manifest that holds it
     * @param  string  $label  the assertion's label: cawg.identity, cawg.identity__1, …
     * @param  string  $sigType  the sig_type its envelope names; empty where the envelope cannot be read
     * @param  list<string>  $roles  the signer_payload's roles, for a credential read
     * @param  string|null  $issuer  an identity claims aggregation credential's issuer (a DID); an X.509 leaf's O
     * @param  string|null  $commonName  X.509: the leaf's CN
     * @param  string|null  $serialNumber  X.509: the leaf's serial, in decimal
     * @param  string|null  $validFrom  identity claims aggregation: as written (data model 1.1: issuanceDate)
     * @param  string|null  $validUntil  identity claims aggregation: as written (data model 1.1: expirationDate)
     * @param  list<VerifiedIdentity>  $verifiedIdentities  identity claims aggregation: each verified identity
     */
    public function __construct(
        public string $manifest,
        public string $label,
        public string $sigType,
        public ValidationState $state,
        public array $roles = [],
        public ?string $issuer = null,
        public ?string $commonName = null,
        public ?string $serialNumber = null,
        public ?string $validFrom = null,
        public ?string $validUntil = null,
        public array $verifiedIdentities = [],
    ) {}
}
