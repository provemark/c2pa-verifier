<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-095 amendment 43 (step 701): CAWG 1.4 §8.1.5.2.3 issues cawg.ica.untrusted_issuer when "the issuer is not
 * verifiably trusted". Amendment 37 gave it to an issuer that cannot be verified at all (not a DID, a DID method
 * not resolved), listed or not. A listed did:web whose document is not given, or whose document gives no usable
 * key, cannot be verified either: it gets the code too, as an unlisted one already did.
 */

/** @return list<string> the failures of tests/Fixtures/ica/ica-did-web.png under $settings */
function spec095UnverifiableFailures(string $settings, ?string $document = null): array
{
    $trust = TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures().'/ica/'.$settings));
    if ($document !== null) {
        $trust = $trust->withDidDocuments([$document]);
    }
    $stream = fopen(Corpus::fixtures().'/ica/ica-did-web.png', 'rb');
    assert($stream !== false);
    $report = (new Verifier)->verify($stream, $trust);

    return array_values(array_map(static fn (ValidationStatus $s): string => $s->code->value, array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => $s->code->isFailure())));
}

/** The fixture's DID document with a private member in its key: no usable signing key. */
function spec095UnverifiableDocument(): string
{
    $document = json_decode((string) file_get_contents(Corpus::fixtures().'/ica/ica-did-web.did.json'), true, 16, JSON_THROW_ON_ERROR);
    assert(is_array($document) && is_array($document['verificationMethod']) && is_array($document['verificationMethod'][0]) && is_array($document['verificationMethod'][0]['publicKeyJwk']));
    $document['verificationMethod'][0]['publicKeyJwk']['d'] = 'AAAA';

    return json_encode($document, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
}

it('amendment 43: a listed did:web whose document is not given cannot be verified: untrusted_issuer, as when it is not listed', function (): void {
    expect(spec095UnverifiableFailures('ica-listed.settings.json'))->toBe(['cawg.ica.did_unavailable', 'cawg.identity.network_traffic_blocked', 'cawg.ica.untrusted_issuer'])
        ->and(spec095UnverifiableFailures('ica-unlisted.settings.json'))->toContain('cawg.ica.untrusted_issuer');
})->group('SPEC-095');

it('amendment 43: a listed did:web whose document gives no usable key cannot be verified either', function (): void {
    expect(spec095UnverifiableFailures('ica-listed.settings.json', spec095UnverifiableDocument()))->toContain('cawg.ica.invalid_did_document')
        ->and(spec095UnverifiableFailures('ica-listed.settings.json', spec095UnverifiableDocument()))->toContain('cawg.ica.untrusted_issuer');
})->group('SPEC-095');

it('amendment 43: a listed did:web with its document given is not untrusted', function (): void {
    expect(spec095UnverifiableFailures('ica-listed.settings.json', (string) file_get_contents(Corpus::fixtures().'/ica/ica-did-web.did.json')))->toBe([]);
})->group('SPEC-095');
