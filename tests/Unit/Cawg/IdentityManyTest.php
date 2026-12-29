<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cawg\IdentityEnvelopeCheck;
use Provemark\C2paVerifier\Container\PngManifestStoreExtractor;
use Provemark\C2paVerifier\Jumbf\JumbfParser;
use Provemark\C2paVerifier\Manifest\ManifestStore;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-095 amendment 34 (step 686): what does not depend on the identity is worked out once per manifest or per
 * file, so that many identity assertions cost time in proportion to their number, not to their number times the
 * size of the claim. Measured before the step: 3.5 s for the envelope checks of tests/Fixtures/cawg/
 * many-identities-claim.png (1,300 identities, a claim of 8,000 more entries) and 0.89 s for verifying
 * many-identities.png; after it 0.03 s and 0.12 s. The bounds leave room for a slower machine.
 */

it('amendment 34: one envelope check reads a manifest\'s claim once, however many identities it holds', function (): void {
    $stream = fopen(Corpus::fixtures().'/cawg/many-identities-claim.png', 'rb');
    assert($stream !== false);
    $extracted = (new PngManifestStoreExtractor)->extract($stream);
    assert($extracted !== null);
    $manifest = ManifestStore::fromTree((new JumbfParser)->parse($extracted->bytes))->active;
    $labels = array_values(array_filter(array_map('strval', array_keys($manifest->assertions)), static fn (string $l): bool => str_starts_with($l, 'cawg.identity')));
    $check = new IdentityEnvelopeCheck;

    $start = microtime(true);
    $codes = [];
    foreach ($labels as $label) {
        foreach ($check->check($manifest, $label, $manifest->assertions[$label]->data) as $status) {
            $codes[$status->code->value] = ($codes[$status->code->value] ?? 0) + 1;
        }
    }
    $elapsed = microtime(true) - $start;

    expect(count($labels))->toBe(1301)
        ->and($codes['cawg.identity.sig_type.unknown'] ?? 0)->toBe(1300)
        ->and($elapsed)->toBeLessThan(0.5);
})->group('SPEC-095');

it('amendment 34: a file of 1,300 identity assertions is verified in a time of the same order as before CAWG was read', function (): void {
    $stream = fopen(Corpus::fixtures().'/cawg/many-identities.png', 'rb');
    assert($stream !== false);

    $start = microtime(true);
    $report = (new Verifier)->verify($stream, null, new DateTimeImmutable('2030-01-01T00:00:00Z'));
    $elapsed = microtime(true) - $start;

    expect(count($report->identities()))->toBe(1301)
        ->and($elapsed)->toBeLessThan(0.6);
})->group('SPEC-095');
