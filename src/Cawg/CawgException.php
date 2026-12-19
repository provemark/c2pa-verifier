<?php

declare(strict_types=1);

namespace Provemark\C2paVerifier\Cawg;

/**
 * Thrown when a CAWG identity assertion is not the CBOR map CAWG Identity
 * Assertion 1.2 §5.2 describes (SPEC-095 amendment 1): reported as
 * `cawg.identity.cbor.invalid`.
 *
 * @internal SPEC-025: not part of the public API. It may change, move or be
 * removed in any release; the contract is the classes named in the README.
 */
final class CawgException extends \RuntimeException {}
