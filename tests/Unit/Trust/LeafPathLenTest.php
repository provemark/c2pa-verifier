<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cose\CoseSign1;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\Certificate;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\VerificationReport;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-015 amendment 13 (step 624): a signing certificate that is not a CA carries no pathLenConstraint
 * (C2PA 2.5 §13.5.1.1: Basic Constraints follow RFC 5280 §4.2.1.9, which allows it only beside cA and
 * keyCertSign). The probe is the trust matrix's leaf-pathlen: the control chain with the leaf's
 * basicConstraints "critical,CA:FALSE,pathlen:0". One clock, inside every probe's validity (built 2026-10-08
 * and 2026-12-19, ten years each).
 */

function spec015PathLen(string $probe, bool $withSettings = true): VerificationReport
{
    $stream = fopen(Corpus::fixtures()."/trust/chain-matrix/{$probe}.png", 'rb');
    if ($stream === false) {
        throw new RuntimeException("cannot open {$probe}");
    }
    $settings = $withSettings ? TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures()."/trust/chain-matrix/{$probe}.settings.json")) : null;

    return (new Verifier)->verify($stream, $settings, new DateTimeImmutable('2030-01-01T00:00:00Z'));
}

/** @return array<string, string> code => explanation, the active manifest's statuses */
function spec015PathLenCodes(VerificationReport $report): array
{
    $codes = [];
    foreach ($report->result->statuses as $status) {
        if ($status->ingredientUri === null) {
            $codes[$status->code->value] = $status->explanation;
        }
    }

    return $codes;
}

/** The leaf certificate of a chain-matrix probe, read from its x5chain. */
function spec015PathLenLeaf(string $probe): Certificate
{
    $store = Corpus::manifestStore("trust/chain-matrix/{$probe}.png");
    if ($store === null) {
        throw new RuntimeException("no store in {$probe}");
    }

    return Certificate::fromDer(CoseSign1::fromBytes($store->active->signatureBytes())->chain[0]->bytes);
}

it('AC1 (amendment 13): a leaf with CA:FALSE and a path length is signingCredential.invalid, with and without settings', function (): void {
    foreach ([true, false] as $withSettings) {
        $report = spec015PathLen('leaf-pathlen', $withSettings);
        $codes = spec015PathLenCodes($report);

        expect($report->result->state->value)->toBe('Invalid')
            ->and($codes)->toHaveKey('signingCredential.invalid')
            ->and($codes['signingCredential.invalid'] ?? '')->toContain('pathLenConstraint 0 on a certificate that is not a CA (RFC 5280 §4.2.1.9')
            ->and($codes)->not->toHaveKey('signingCredential.trusted')
            ->and($codes)->not->toHaveKey('signingCredential.expired');
    }
})->group('SPEC-015');

it('AC1 (amendment 13): the path length is read on any certificate, and only a CA keeps it as its limit', function (): void {
    $leaf = spec015PathLenLeaf('leaf-pathlen');
    $control = spec015PathLenLeaf('control');

    expect($leaf->isCa)->toBeFalse()
        ->and($leaf->declaredPathLen)->toBe(0)
        ->and($leaf->pathLen)->toBeNull()
        ->and($control->declaredPathLen)->toBeNull();
})->group('SPEC-015');

it('AC1 (amendment 13): what does not change: no basicConstraints, CA:FALSE alone, and a CA with a path length', function (): void {
    foreach (['control', 'leaf-no-basic-constraints', 'int-pathlen-0'] as $probe) {
        $report = spec015PathLen($probe);

        expect($report->result->state->value)->toBe('Trusted', $probe)
            ->and(spec015PathLenCodes($report))->not->toHaveKey('signingCredential.invalid');
    }
})->group('SPEC-015');
