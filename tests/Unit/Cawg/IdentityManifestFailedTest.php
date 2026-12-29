<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Report\StatusCode;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Verifier\IdentityReports;

/*
 * SPEC-095 amendment 33 (step 684): which manifests failed, for the identities in them (§9.4.6). A failure is a
 * manifest's own when its url names that manifest: the manifest itself, or a part of it, written with or without
 * the leading slash, as C2PA 2.4 §8.3 allows and as an ingredient record writes it.
 */

it('amendment 33: a failure whose url is the manifest itself, or a part of it, in either form, counts for that manifest', function (string $url): void {
    $failed = IdentityReports::failedManifests([new ValidationStatus(StatusCode::IngredientManifestMismatch, $url, 'x')]);

    expect(array_keys($failed))->toBe(['urn:c2pa:m']);
})->with([
    'the manifest' => 'self#jumbf=/c2pa/urn:c2pa:m',
    'a part' => 'self#jumbf=/c2pa/urn:c2pa:m/c2pa.signature',
    'the manifest, no slash' => 'self#jumbf=c2pa/urn:c2pa:m',
    'a part, no slash' => 'self#jumbf=c2pa/urn:c2pa:m/c2pa.assertions/c2pa.hash.data',
])->group('SPEC-095');

it('amendment 33: a success, an untrusted signer, and a url naming no manifest count for none', function (): void {
    $failed = IdentityReports::failedManifests([
        new ValidationStatus(StatusCode::ClaimSignatureValidated, 'self#jumbf=/c2pa/urn:c2pa:a/c2pa.signature', 'x'),
        new ValidationStatus(StatusCode::SigningCredentialUntrusted, 'self#jumbf=/c2pa/urn:c2pa:b/c2pa.signature', 'x'),
        new ValidationStatus(StatusCode::ClaimSignatureMismatch, 'urn:c2pa:c', 'x'),
        new ValidationStatus(StatusCode::ClaimSignatureMismatch, 'self#jumbf=/c2pa/urn:c2pa:mx/c2pa.signature', 'x'),
    ]);

    expect(array_keys($failed))->toBe(['urn:c2pa:mx'])
        ->and(isset($failed['urn:c2pa:m']))->toBeFalse();
})->group('SPEC-095');
