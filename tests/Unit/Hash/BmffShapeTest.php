<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cbor\CborBytes;
use Provemark\C2paVerifier\Hash\BmffHashCheck;
use Provemark\C2paVerifier\Manifest\Assertion;
use Provemark\C2paVerifier\Manifest\Manifest;
use Provemark\C2paVerifier\Report\StatusCode;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\VerificationReport;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-038: the BMFF hash's shape. Variants of fixture-signed.mp4 from bin/make-spec038-variants.php
 * under tests/Fixtures/bmff-shape/ (the bmff.v3 assertion edited, re-signed under a throwaway root,
 * no box moved; the `-rehashed` ones with a digest the script computes with its own port of
 * c2pa-rs's hashing), verified with their root; both c2patool versions' answers under
 * tests/Fixtures/c2patool/bmff-shape/.
 */

const SPEC038_HASH = 'c2pa.assertions/c2pa.hash.bmff.v3';

function spec038Verify(string $variant): VerificationReport
{
    return spec020Verify("bmff-shape/{$variant}.mp4", 'bmff-shape/probe-root.settings.json');
}

/**
 * The bmffHash statuses of a report, by value, as "code url-tail"; failures, or informational ones.
 *
 * @return list<string>
 */
function spec038Codes(VerificationReport $report, bool $informational = false): array
{
    $out = [];
    foreach ($report->result->statuses as $status) {
        $kind = $informational ? $status->code->isInformational() : $status->code->isFailure();
        if ($kind && str_starts_with($status->code->value, 'assertion.bmffHash.')) {
            $out[] = $status->code->value.' '.substr($status->url, (int) strpos($status->url, 'c2pa.assertions/'));
        }
    }

    return $out;
}

/**
 * c2patool's bmffHash failures for a variant, in the same form.
 *
 * @return list<string>
 */
function spec038Oracle(string $variant, string $version): array
{
    $oracle = spec020Oracle("bmff-shape/{$variant}--{$version}.json");
    $results = $oracle['validation_results'];
    assert(is_array($results) && is_array($results['activeManifest']));
    $out = [];
    foreach ((array) ($results['activeManifest']['failure'] ?? []) as $entry) {
        assert(is_array($entry) && is_string($entry['code']) && is_string($entry['url']));
        if (str_starts_with($entry['code'], 'assertion.bmffHash.')) {
            $out[] = $entry['code'].' '.substr($entry['url'], (int) strpos($entry['url'], 'c2pa.assertions/'));
        }
    }

    return $out;
}

/** A variant both versions fault with $code on the assertion: ours the same, and Invalid. */
function spec038AsOracle(string $variant, string $code): void
{
    $want = ["{$code} ".SPEC038_HASH];
    $report = spec038Verify($variant);
    expect(spec038Oracle($variant, '0.28.0'))->toBe($want, $variant)
        ->and(spec038Oracle($variant, '0.27.22'))->toBe($want, $variant)
        ->and(spec038Codes($report))->toBe($want, $variant)
        ->and($report->result->state->value)->toBe('Invalid', $variant);
}

it('AC1: an empty or absent exclusions', function (): void {
    spec038AsOracle('exclusions-empty', 'assertion.bmffHash.malformed');
    // c2patool gives no report for the absent key (open question 2); here the same code, fail closed
    expect(is_file(Corpus::fixtures().'/c2patool/bmff-shape/exclusions-absent--0.28.0.error.txt'))->toBeTrue();
    $report = spec038Verify('exclusions-absent');
    expect(spec038Codes($report))->toBe(['assertion.bmffHash.malformed '.SPEC038_HASH])
        ->and($report->result->state->value)->toBe('Invalid');
})->group('SPEC-038');

it('AC2: unsorted or overlapping subsets', function (): void {
    spec038AsOracle('subset-unsorted', 'assertion.bmffHash.malformed');
    spec038AsOracle('subset-overlapping', 'assertion.bmffHash.malformed');
})->group('SPEC-038');

it('AC3: a subset that covers the whole box keeps the box\'s offset', function (): void {
    foreach (['subset-sorted', 'subset-whole-one', 'subset-zero-length'] as $variant) {
        spec038AsOracle($variant, 'assertion.bmffHash.mismatch');
    }
})->group('SPEC-038');

it('AC4: the same subsets, with the digest recomputed, pass', function (): void {
    foreach (['subset-sorted', 'subset-whole-one', 'subset-zero-length', 'subset-partial', 'subset-body-only'] as $shape) {
        $variant = "{$shape}-rehashed";
        $report = spec038Verify($variant);
        expect(spec020Oracle("bmff-shape/{$variant}--0.28.0.json")['validation_state'])->toBe('Trusted', $variant)
            ->and(spec020Oracle("bmff-shape/{$variant}--0.27.22.json")['validation_state'])->toBe('Trusted', $variant)
            ->and(spec038Codes($report))->toBe([], $variant)
            ->and($report->result->state->value)->toBe('Trusted', $variant);
    }
    // the control: the route itself changes nothing
    expect(spec038Verify('unchanged-resigned')->result->state->value)->toBe('Trusted');
})->group('SPEC-038');

it('AC5: the informational code, as 0.29.1 reports it (amendment 3)', function (): void {
    $report = spec020Verify('fixture-signed.mp4');
    // /uuid, /ftyp, /mfra, /free and /skip: none of them is additional (C2PA 2.4 §15.12.2)
    expect(spec038Codes($report, true))->toBe([])
        ->and($report->result->state->value)->toBe('Valid');

    // the rule per path: free and skip at the top level only, whatever else the exclusion says
    foreach (['/ftyp' => false, '/mfra' => false, '/free' => false, '/skip' => false, '/moov/free' => true, '/free[1]' => true, '/mdat' => true, '/wide' => true] as $xpath => $additional) {
        expect(BmffHashCheck::hasAdditionalExclusions([['xpath' => $xpath]]))->toBe($additional, $xpath);
    }
    expect(BmffHashCheck::hasAdditionalExclusions([['xpath' => '/free', 'subset' => [['offset' => 0, 'length' => 4]]]]))->toBeFalse()
        ->and(BmffHashCheck::hasAdditionalExclusions([['xpath' => '/free'], ['xpath' => '/mdat']]))->toBeTrue();

    // across the corpus: exactly the files 0.29.1 reports it on (0.28.0: free and skip too; 0.27.22: none)
    // amendment 3 added mdat-merkle/ and pixel-shape/, which exclude more than free and skip and keep the code
    /** @var array<string, bool> $theirs */
    $theirs = json_decode((string) file_get_contents(Corpus::fixtures().'/c2patool/bmff-shape/corpus-additional-exclusions--0.29.1.json'), true, 512, JSON_THROW_ON_ERROR);
    /** @var array<string, bool> $older */
    $older = json_decode((string) file_get_contents(Corpus::fixtures().'/c2patool/bmff-shape/corpus-additional-exclusions--0.27.22.json'), true, 512, JSON_THROW_ON_ERROR);
    expect(count(array_filter($theirs)))->toBe(4)
        ->and(array_filter($older))->toBe([]);
    foreach ($theirs as $relative => $reported) {
        $stream = fopen(Corpus::fixtures().'/'.$relative, 'rb');
        assert($stream !== false);
        $ours = (new Verifier)->verify($stream, new TrustSettings([], []));
        if ($relative === 'isobmff/size-zero-not-last.mp4') {
            // amendment 2: refused before any hash is read (SPEC-026's box walk), where c2patool reads it anyway
            expect(spec038Has($ours, 'general.error'))->toBeTrue($relative);

            continue;
        }
        if ($relative === 'bmff/xpath-nested.mp4' || $relative === 'c2pa-rs/video1.mp4') {
            // SPEC-071: /a/be is no box a BMFF hash may exclude, nor (amendment 1) an offset table; refused by path before the informational
            expect(spec038Has($ours, 'assertion.bmffHash.mismatch'))->toBeTrue($relative);

            continue;
        }
        expect(spec038Has($ours, 'assertion.bmffHash.additionalExclusionsPresent'))->toBe($reported, $relative);
    }
})->group('SPEC-038');

it('amendment 4: a match names the free and skip boxes it does not cover', function (): void {
    $explain = static function (string $bytes): string {
        $stream = fopen('php://memory', 'w+b');
        assert($stream !== false);
        fwrite($stream, $bytes);
        rewind($stream);
        foreach ((new Verifier)->verify($stream)->result->statuses as $status) {
            if ($status->code === StatusCode::AssertionBmffHashMatch) {
                return $status->explanation;
            }
        }
        throw new RuntimeException('no match');
    };
    $signed = (string) file_get_contents(Corpus::fixtures().'/fixture-signed.mp4');

    // anyone may append one, and c2patool 0.29.1 calls the file valid as well (C2PA 2.4 §15.12.2)
    expect($explain($signed.pack('N', 28).'free'.str_repeat('x', 20)))->toContain('not covered by the signature: 1 free or skip box(es) with 20 bytes of content')
        ->and($explain($signed.pack('N', 12).'skip'.'1234'))->toContain('1 free or skip box(es) with 4 bytes')
        ->and($explain($signed.pack('N', 8).'free'))->not->toContain('not covered')   // nothing in it to say
        ->and($explain($signed))->not->toContain('not covered');
})->group('SPEC-038');

it('amendment 4: a free box the hash covers is not named', function (): void {
    $bytes = file_get_contents(Corpus::fixtures().'/fixture-signed.mp4').pack('N', 28).'free'.str_repeat('x', 20);
    $stream = fopen('php://memory', 'w+b');
    assert($stream !== false);
    fwrite($stream, $bytes);
    rewind($stream);
    $signed = spec074Store('fixture-signed.mp4')->active;
    $assertion = $signed->assertions['c2pa.hash.bmff.v3'];
    $data = $assertion->data;
    assert(is_array($data) && is_array($data['exclusions']));
    // the same assertion without /free, its digest over every other top-level box computed here
    $data['exclusions'] = array_values(array_filter($data['exclusions'], static fn (mixed $e): bool => is_array($e) && $e['xpath'] !== '/free'));
    $hash = hash_init('sha256');
    for ($at = 0; $at < strlen($bytes); $at += $length) {
        $length = (int) hexdec(bin2hex(substr($bytes, $at, 4)));
        if (! in_array(substr($bytes, $at + 4, 4), ['ftyp', 'uuid'], true)) {
            hash_update($hash, pack('J', $at).substr($bytes, $at, $length));
        }
    }
    $data['hash'] = new CborBytes(hash_final($hash, true));
    $class = new ReflectionClass(Manifest::class);
    $manifest = $class->newInstanceWithoutConstructor();
    foreach ($class->getProperties() as $property) {
        $property->setValue($manifest, $property->getName() === 'assertions'
            ? ['c2pa.hash.bmff.v3' => new Assertion($assertion->label, $assertion->box, $data)]
            : $property->getValue($signed));
    }
    $statuses = (new BmffHashCheck)->check($manifest, $stream);

    expect($statuses)->toHaveCount(1)
        ->and($statuses[0]->code)->toBe(StatusCode::AssertionBmffHashMatch)
        ->and($statuses[0]->explanation)->toContain('4 top-level box(es)')
        ->and($statuses[0]->explanation)->not->toContain('not covered');
})->group('SPEC-038');

it('AC6: nothing else moves', function (): void {
    // a guard: the corpus is the drift alarms' (SPEC-013 AC10–AC13) and the before/after run of step 134b;
    // here, c2pa-rs's video1.mp4 (v2, nested exclusions and a subset) kept its verdict under the DigiCert settings,
    // until SPEC-071 amendment 1 refused its excluded offset tables: Invalid, by that refusal alone
    $report = spec020Verify('c2pa-rs/video1.mp4', 'trust/full-plus-digicert-g4.settings.json');
    expect($report->result->state->value)->toBe('Invalid')
        ->and(spec038Codes($report))->toBe(['assertion.bmffHash.mismatch c2pa.assertions/c2pa.hash.bmff.v2']);
})->group('SPEC-038');

it('AC7: the vocabulary grows by two codes, verbatim (amendment 1)', function (): void {
    $case = spec038Case('assertion.bmffHash.additionalExclusionsPresent');
    expect($case?->name)->toBe('AssertionBmffHashAdditionalExclusionsPresent')
        ->and($case?->isInformational())->toBeTrue();
    // amendment 1: the malformed code did not exist either
    $malformed = spec038Case('assertion.bmffHash.malformed');
    expect($malformed?->name)->toBe('AssertionBmffHashMalformed')
        ->and($malformed?->isFailure())->toBeTrue();
    $surface = (array) file(dirname(__DIR__, 2).'/Fixtures/api/public-surface.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    expect(in_array('Report\StatusCode :: const AssertionBmffHashAdditionalExclusionsPresent', $surface, true))->toBeTrue()
        ->and(in_array('Report\StatusCode :: const AssertionBmffHashMalformed', $surface, true))->toBeTrue();
})->group('SPEC-038');

/** The case with this value, or null: a string parameter, so the analyser cannot decide it before the case exists. */
function spec038Case(string $value): ?StatusCode
{
    return StatusCode::tryFrom($value);
}

/** Whether the report carries this code: a string parameter, for the same reason as spec038Case(). */
function spec038Has(VerificationReport $report, string $code): bool
{
    foreach ($report->result->statuses as $status) {
        if ($status->code->value === $code) {
            return true;
        }
    }

    return false;
}
