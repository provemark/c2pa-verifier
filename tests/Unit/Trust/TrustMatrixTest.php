<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\VerificationReport;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-061: the trust matrix as a drift alarm. The probes come from bin/make-trust-matrix.php
 * (fixture mode, set "chain-matrix") under tests/Fixtures/trust/chain-matrix/; both c2patool versions'
 * answers are under tests/Fixtures/c2patool/chain-matrix/<probe>--<version>.json.
 */

/** Where this verifier is stricter than c2patool 0.28.1 on purpose, and the rule that makes it so. */
const SPEC061_STRICTER = [
    'leaf-eku-time-stamping' => 'step 152: a leaf whose only extended key usage is Time Stamping signs nothing',
    'int-sha1' => 'SPEC-048: no SHA-1 signature between the anchor and the leaf',
    'leaf-serial-negative' => 'SPEC-015 amendment 7: a serial number is a positive integer (RFC 5280 §4.1.2.2)',
    'leaf-serial-zero' => 'SPEC-015 amendment 7: a serial number is a positive integer (RFC 5280 §4.1.2.2)',
    'int-serial-negative' => 'SPEC-015 amendment 7: a serial number is a positive integer (RFC 5280 §4.1.2.2)',
    'leaf-pss-sha1' => 'SPEC-015: no RSASSA-PSS over SHA-1 (C2PA 2.4 §14.5); c2pa-rs cannot read the defaulted parameters and logs nothing',
    'leaf-pss-mgf1-sha1' => 'SPEC-015 amendment 8: the MGF1 hash equals the PSS hash; c2pa-rs cannot read the defaulted MGF1 and logs nothing',
    'int-rsa1024' => 'SPEC-014 amendment 8: the profile holds for every certificate (C2PA 2.4 §14.5.1.1): RSA of at least 2048 bits',
    'int-secp256k1' => 'SPEC-014 amendment 8: the profile holds for every certificate: P-256, P-384 or P-521',
    'anchor-rsa1024' => 'SPEC-014 amendment 8: the profile holds for the anchor too: RSA of at least 2048 bits',
    'anchor-sha1-self-signed' => 'SPEC-014 amendment 8: the profile holds for the anchor too: its own signature algorithm from the list',
    'int-pss-mgf1-sha384' => 'SPEC-014 amendment 8: the profile holds for every certificate: the MGF1 hash equals the PSS hash (step 434)',
    'leaf-pathlen' => 'SPEC-015 amendment 13: no pathLenConstraint on an end-entity (C2PA 2.5 §13.5.1.1, RFC 5280 §4.2.1.9); c2pa refuses it in its OpenSSL chain check only (step 624)',
];

/**
 * The same state as 0.28.1, other failure codes: probe => [0.28.1's, 0.27.22's, this verifier's]. Both versions
 * add signingCredential.untrusted to a leaf with keyCertSign, whose chain OpenSSL refuses (amendment 1). An
 * expired leaf left the list with SPEC-014 amendment 12: untrusted here too. The two left are refused by c2pa's
 * OpenSSL chain check (X509_STRICT) only, not by its native one, and are not followed (amendment 8).
 */
const SPEC061_CODES_DIFFER = [
    'leaf-ku-cert-sign' => [['signingCredential.invalid', 'signingCredential.untrusted'], ['signingCredential.invalid', 'signingCredential.untrusted'], ['signingCredential.invalid']],
    // an intermediate without SKI leaves the leaf without an AKI keyid: invalid everywhere, untrusted beside it in c2patool
    'int-no-ski' => [['signingCredential.invalid', 'signingCredential.untrusted'], ['signingCredential.invalid', 'signingCredential.untrusted'], ['signingCredential.invalid']],
];

const SPEC061_RANK = ['Invalid' => 0, 'Valid' => 1, 'Trusted' => 2];

/** @return list<string> the probes the generator defines, read from its $variants list by name */
function spec061GeneratorProbes(): array
{
    $source = (string) file_get_contents(dirname(__DIR__, 3).'/bin/make-trust-matrix.php');
    $start = strpos($source, '$variants = [');
    $end = $start === false ? false : strpos($source, "\n];", $start);
    if ($start === false || $end === false) {
        throw new RuntimeException('no $variants list in the generator');
    }
    preg_match_all("/^\\s+'([a-z0-9-]+)' => \\[/m", substr($source, $start, $end - $start), $m);

    return $m[1];
}

/** @return list<string> the probes with a fixture */
function spec061FixtureProbes(): array
{
    $probes = array_map(static fn (string $p): string => basename($p, '.png'), glob(Corpus::fixtures().'/trust/chain-matrix/*.png') ?: []);
    sort($probes);

    return $probes;
}

function spec061Verify(string $probe, bool $withSettings = true): VerificationReport
{
    $stream = fopen(Corpus::fixtures()."/trust/chain-matrix/{$probe}.png", 'rb');
    if ($stream === false) {
        throw new RuntimeException("cannot open {$probe}");
    }
    $settings = $withSettings ? TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures()."/trust/chain-matrix/{$probe}.settings.json")) : null;

    return (new Verifier)->verify($stream, $settings);
}

/** @return array{state: string, failures: list<string>} */
function spec061Oracle(string $probe, string $version): array
{
    /** @var array{validation_state: string, validation_results?: array{activeManifest?: array{failure?: list<array{code: string}>}}} $json */
    $json = json_decode((string) file_get_contents(Corpus::fixtures()."/c2patool/chain-matrix/{$probe}--{$version}.json"), true, 512, JSON_THROW_ON_ERROR);
    $codes = array_values(array_unique(array_column($json['validation_results']['activeManifest']['failure'] ?? [], 'code')));
    sort($codes);

    return ['state' => $json['validation_state'], 'failures' => $codes];
}

/** @return list<string> */
function spec061Failures(VerificationReport $report): array
{
    $codes = array_values(array_unique(array_map(
        static fn (ValidationStatus $s): string => $s->code->value,
        array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => $s->code->isFailure() && $s->ingredientUri === null),
    )));
    sort($codes);

    return $codes;
}

it('AC6: every probe the generator defines has a fixture and both answers, and no fixture is left over', function (): void {
    $defined = spec061GeneratorProbes();
    sort($defined);

    expect($defined)->toHaveCount(64)
        ->and(spec061FixtureProbes())->toBe($defined);
    foreach ($defined as $probe) {
        foreach (['0.27.22', '0.28.1'] as $version) {
            expect(is_file(Corpus::fixtures()."/c2patool/chain-matrix/{$probe}--{$version}.json"))->toBeTrue("{$probe} {$version}");
        }
        expect(is_file(Corpus::fixtures()."/trust/chain-matrix/{$probe}.settings.json"))->toBeTrue($probe);
    }
})->group('SPEC-061');

it('AC1, AC2, AC3: every probe as c2patool 0.28.1 judges it, stricter only by name, never more lenient', function (): void {
    $probes = spec061FixtureProbes();
    expect($probes)->not->toBe([]);
    $stricter = [];
    foreach ($probes as $probe) {
        $mine = spec061Verify($probe)->result->state->value;
        $theirs = spec061Oracle($probe, '0.28.1')['state'];
        $older = spec061Oracle($probe, '0.27.22')['state'];

        // AC2: never above 0.28.1, and Trusted only where both versions say Trusted
        expect(SPEC061_RANK[$mine])->toBeLessThanOrEqual(SPEC061_RANK[$theirs], "{$probe}: {$mine} here, {$theirs} in 0.28.1");
        if ($mine === 'Trusted') {
            expect([$theirs, $older])->toBe(['Trusted', 'Trusted'], $probe);
        }
        if ($mine !== $theirs) {
            $stricter[] = $probe;
        }
    }
    sort($stricter);
    $named = array_keys(SPEC061_STRICTER);
    sort($named);

    // AC1 and AC3: the differences are exactly the named ones
    expect($stricter)->toBe($named);
})->group('SPEC-061');

it('AC4, AC3: where the state agrees, the failure codes agree, except the named probes', function (): void {
    $differ = [];
    foreach (spec061FixtureProbes() as $probe) {
        if (isset(SPEC061_STRICTER[$probe])) {
            continue;
        }
        $oracle = spec061Oracle($probe, '0.28.1');
        if (spec061Failures(spec061Verify($probe)) !== $oracle['failures']) {
            $differ[] = $probe;
        }
    }
    $named = array_keys(SPEC061_CODES_DIFFER);
    sort($named);

    expect($differ)->toBe($named);
    foreach (SPEC061_CODES_DIFFER as $probe => [$new, $old, $mine]) {
        expect(spec061Oracle($probe, '0.28.1')['failures'])->toBe($new, $probe)
            ->and(spec061Oracle($probe, '0.27.22')['failures'])->toBe($old, $probe)
            ->and(spec061Failures(spec061Verify($probe)))->toBe($mine, $probe);
    }
})->group('SPEC-061');

it('AC5: without settings no probe is trusted', function (): void {
    $probes = spec061FixtureProbes();
    expect($probes)->not->toBe([]);
    foreach ($probes as $probe) {
        $report = spec061Verify($probe, false);
        $codes = array_map(static fn (ValidationStatus $s): string => $s->code->value, $report->result->statuses);

        expect($report->result->state->value)->not->toBe('Trusted', $probe)
            ->and($report->result->state->value === 'Invalid' || in_array('signingCredential.untrusted', $codes, true))->toBeTrue($probe);
    }
})->group('SPEC-061');
