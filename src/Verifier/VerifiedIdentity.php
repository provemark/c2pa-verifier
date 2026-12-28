<?php

declare(strict_types=1);

namespace Provemark\C2paVerifier\Verifier;

/**
 * One entry of an identity claims aggregation credential's `verifiedIdentities` (CAWG 1.4 §8.1.2.5; SPEC-097
 * AC5): each member as written where it is text, else null.
 */
final readonly class VerifiedIdentity
{
    public function __construct(
        public ?string $type,
        public ?string $name,
        public ?string $username,
        public ?string $address,
        public ?string $uri,
        public ?string $verifiedAt,
        public ?string $method,
        public ?string $providerId,
        public ?string $providerName,
    ) {}
}
