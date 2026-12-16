<?php

declare(strict_types=1);

namespace Provemark\C2paVerifier\Hash;

use Provemark\C2paVerifier\Report\StatusCode;

/**
 * A multi-asset hash that does not hold, with its code (SPEC-094).
 *
 * @internal SPEC-025: thrown and caught inside MultiAssetHashCheck.
 */
final class MultiAssetHashException extends \RuntimeException
{
    public function __construct(public readonly StatusCode $status, string $message)
    {
        parent::__construct($message);
    }
}
