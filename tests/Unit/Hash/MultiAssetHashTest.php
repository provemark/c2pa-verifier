<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Report\StatusCode;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\FragmentedVerifier;
use Provemark\C2paVerifier\Verifier\VerificationReport;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-094: the multi-asset hash (C2PA 2.4 §15.12.4, §18.9). The probes are bin/make-multi-asset-variants.php's,
 * under tests/Fixtures/multi-asset/: a small image and two text parts, the last one optional and taken off the
 * file, signed under a throw-away root. The Pixel 10 file's variants are made here, from its bytes.
 * c2patool 0.29.1's answers are under tests/Fixtures/c2patool/multi-asset/.
 */

const SPEC094_PIXEL = 'writers/google-20250919-pixel10-npld-picnic-table.jpg';
const SPEC094_PIXEL_FIRST = 5806823;   // its first part's length
const SPEC094_PIXEL_SECOND = 30623;    // its second part's length, the optional one
const SPEC094_LAST = 48;               // the length of the probes' last part
const SPEC094_MATCH = 'assertion.multiAssetHash.match';
const SPEC094_MALFORMED = 'assertion.multiAssetHash.malformed';
const SPEC094_MISSING = 'assertion.multiAssetHash.missingPart';
const SPEC094_MISMATCH = 'assertion.multiAssetHash.mismatch';

function spec094Report(string $bytes, string $settings): VerificationReport
{
    $stream = fopen('php://temp', 'w+b');
    assert($stream !== false);
    fwrite($stream, $bytes);
    rewind($stream);

    return (new Verifier)->verify($stream, TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures().'/multi-asset/'.$settings)));
}

function spec094Probe(string $name): VerificationReport
{
    $file = Corpus::fixtures().'/multi-asset/'.$name.(str_starts_with($name, 'png-') ? '.png' : '.jpg');
    expect(is_file($file))->toBeTrue($file);

    return spec094Report((string) file_get_contents($file), 'probe-root.settings.json');
}

function spec094Pixel(Closure $change): VerificationReport
{
    /** @var string $bytes */
    $bytes = $change((string) file_get_contents(Corpus::fixtures().'/'.SPEC094_PIXEL));

    return spec094Report($bytes, 'google-pixel.settings.json');
}

/**
 * The codes of the asset's binding: the hard binding's and the multi-asset hash's, informational ones aside.
 *
 * @return list<string>
 */
function spec094Codes(VerificationReport $report): array
{
    $out = [];
    foreach ($report->result->statuses as $status) {
        if (preg_match('/^assertion\.(dataHash|multiAssetHash|multipleHardBindings)|^claim\.hardBindings/', $status->code->value) === 1 && ! $status->code->isInformational()) {
            $out[] = $status->code->value;
        }
    }

    return $out;
}

function spec094Status(VerificationReport $report, string $code): ValidationStatus
{
    foreach ($report->result->statuses as $status) {
        if ($status->code->value === $code) {
            return $status;
        }
    }
    throw new RuntimeException("the report has no {$code}: ".implode(', ', spec094Codes($report)));
}

/** @return array{state: string, codes: list<string>}|null the recorded answer, null when c2patool gave no report */
function spec094Oracle(string $name): ?array
{
    $base = Corpus::fixtures()."/c2patool/multi-asset/{$name}--0.29.1";
    if (is_file($base.'.error.txt')) {
        return null;
    }
    $report = spec020Oracle("multi-asset/{$name}--0.29.1.json");
    $codes = [];
    $results = is_array($report['validation_results'] ?? null) ? $report['validation_results'] : [];
    $active = is_array($results['activeManifest'] ?? null) ? $results['activeManifest'] : [];
    foreach (['success', 'failure'] as $kind) {
        foreach (is_array($active[$kind] ?? null) ? $active[$kind] : [] as $entry) {
            if (is_array($entry) && is_string($entry['code'] ?? null) && preg_match('/^assertion\.(dataHash|multiAssetHash|multipleHardBindings)/', $entry['code']) === 1) {
                $codes[] = $entry['code'];
            }
        }
    }
    $state = $report['validation_state'] ?? null;

    return ['state' => is_string($state) ? $state : '', 'codes' => $codes];
}

function spec094Case(string $value): ?StatusCode
{
    foreach (StatusCode::cases() as $case) {
        if ($case->value === $value) {
            return $case;
        }
    }

    return null;
}

function spec094Flip(string $bytes, int $at): string
{
    return substr_replace($bytes, chr(ord($bytes[$at]) ^ 1), $at, 1);
}

it('AC1: the optional part removed', function (): void {
    $report = spec094Pixel(static fn (string $b): string => substr($b, 0, SPEC094_PIXEL_FIRST));

    expect(spec094Codes($report))->toBe([SPEC094_MATCH])
        ->and($report->result->state->value)->toBe('Trusted')
        ->and($report->result->checksPerformed)->toContain('multiAssetHash')
        ->and(spec094Oracle('pixel-optional-missing'))->toBe(['state' => 'Trusted', 'codes' => [SPEC094_MATCH]]);
    $status = spec094Status($report, SPEC094_MATCH);
    expect($status->url)->toEndWith('/c2pa.assertions/c2pa.hash.multi-asset')
        // open question 2: the missing part is named, by place and length
        ->and($status->explanation)->toContain(sprintf('[%d, %d]', SPEC094_PIXEL_FIRST, SPEC094_PIXEL_SECOND));
    // the hard binding's informational stays
    expect(spec094Status($report, 'assertion.dataHash.additionalExclusionsPresent')->code->isInformational())->toBeTrue();
})->group('SPEC-094');

it('AC1: the same in a probe of three parts, in a PNG, with a relative reference and at the limit of 64 parts', function (string $name): void {
    $report = spec094Probe($name);
    $size = filesize(Corpus::fixtures().'/multi-asset/'.$name.(str_starts_with($name, 'png-') ? '.png' : '.jpg'));

    expect(spec094Codes($report))->toBe([SPEC094_MATCH])
        ->and($report->result->state->value)->toBe('Trusted')
        ->and(spec094Status($report, SPEC094_MATCH)->explanation)->toContain(sprintf('[%d, %d]', $size, SPEC094_LAST))
        ->and(spec094Oracle($name))->toBe(['state' => 'Trusted', 'codes' => [SPEC094_MATCH]]);
})->with(['optional-missing', 'png-optional-missing', 'reference-relative', 'parts-64', 'image-in-two'])->group('SPEC-094');

it('AC2: the file as signed does not change', function (): void {
    foreach ([spec094Pixel(static fn (string $b): string => $b), spec094Probe('complete'), spec094Probe('png-complete'), spec094Probe('update-complete')] as $report) {
        expect(spec094Codes($report))->toBe(['assertion.dataHash.match'])
            ->and($report->result->state->value)->toBe('Trusted')
            ->and(in_array('multiAssetHash', $report->result->checksPerformed, true))->toBeFalse();
    }
})->group('SPEC-094');

it('AC3, AC4: what is there must be what was signed, and nothing may be added', function (string $oracle, Closure $change, string $code): void {
    $report = spec094Pixel($change);

    expect(spec094Codes($report))->toBe([$code])
        ->and($report->result->state->value)->toBe('Invalid')
        ->and(spec094Oracle($oracle))->toBe(['state' => 'Invalid', 'codes' => [$code]]);
})->with([
    'the optional part cut in half' => ['pixel-optional-cut', static fn (string $b): string => substr($b, 0, SPEC094_PIXEL_FIRST + 15311), SPEC094_MISMATCH],
    'a byte of the optional part changed' => ['pixel-optional-changed', static fn (string $b): string => spec094Flip($b, SPEC094_PIXEL_FIRST + 15311), SPEC094_MISMATCH],
    'removed, and a byte of the image changed' => ['pixel-missing-and-image-changed', static fn (string $b): string => spec094Flip(substr($b, 0, SPEC094_PIXEL_FIRST), SPEC094_PIXEL_FIRST - 5000), SPEC094_MISMATCH],
    'removed, and ten other bytes in its place' => ['pixel-missing-and-replaced', static fn (string $b): string => substr($b, 0, SPEC094_PIXEL_FIRST).str_repeat('x', 10), SPEC094_MISMATCH],
    'one byte after the last part' => ['pixel-appended', static fn (string $b): string => $b.'x', SPEC094_MALFORMED],
])->group('SPEC-094');

it('AC5, AC6, AC7, AC9: a list that does not hold', function (string $name, string $code): void {
    $report = spec094Probe($name);

    expect(spec094Codes($report))->toBe([$code])
        ->and($report->result->state->value)->toBe('Invalid')
        ->and($report->result->checksPerformed)->toContain('multiAssetHash');
})->with([
    // AC5
    ['required-missing', SPEC094_MISSING], ['optional-absent-field', SPEC094_MISSING],
    // AC6, the list
    ['no-parts', SPEC094_MALFORMED], ['parts-empty', SPEC094_MALFORMED], ['parts-not-a-list', SPEC094_MALFORMED], ['parts-65', SPEC094_MALFORMED],
    ['part-not-a-map', SPEC094_MALFORMED], ['no-location', SPEC094_MALFORMED], ['no-hash-assertion', SPEC094_MALFORMED],
    ['no-offset', SPEC094_MALFORMED], ['no-length', SPEC094_MALFORMED], ['negative-offset', SPEC094_MALFORMED], ['negative-length', SPEC094_MALFORMED],
    ['text-length', SPEC094_MALFORMED], ['location-extra-field', SPEC094_MALFORMED], ['sum-too-large', SPEC094_MALFORMED], ['optional-not-a-bool', SPEC094_MALFORMED],
    ['first-not-at-zero', SPEC094_MALFORMED], ['gap', SPEC094_MALFORMED], ['overlap', SPEC094_MALFORMED], ['out-of-order', SPEC094_MALFORMED],
    ['unlisted-tail', SPEC094_MALFORMED], ['two-lists', SPEC094_MALFORMED],
    // the list is read whole before a byte of the file is hashed: the gap is found, not the wrong hash before it
    ['wrong-hash-then-gap', SPEC094_MALFORMED],
    // AC6, the reference
    ['reference-other-manifest', SPEC094_MALFORMED], ['reference-absent', SPEC094_MALFORMED], ['reference-not-in-claim', SPEC094_MALFORMED], ['reference-whole-file-hash', SPEC094_MALFORMED],
    // AC7
    ['reference-hash-wrong', SPEC094_MISMATCH], ['reference-hash-wrong-missing', SPEC094_MISMATCH], ['part-hash-wrong', SPEC094_MISMATCH],
    ['exclusion-wider-than-store', SPEC094_MISMATCH], ['exclusion-in-image', SPEC094_MISMATCH], ['exclusion-in-second-part', SPEC094_MISMATCH],
    ['exclusion-of-whole-part', SPEC094_MISMATCH], ['part-of-length-zero', SPEC094_MISMATCH],
    // where the image's own part may leave bytes out, the second part may not; and the store lies whole in one part
    ['exclusion-at-exif-place', SPEC094_MISMATCH], ['store-in-two-parts', SPEC094_MISMATCH],
    // AC8, amendment 1: under an update manifest the signed places no longer fit
    ['update', SPEC094_MISMATCH],
    // AC9
    ['bmff-box-locator', SPEC094_MALFORMED], ['both-locators', SPEC094_MALFORMED], ['boxes-part', SPEC094_MALFORMED],
])->group('SPEC-094');

it('AC8: only after a mismatch, and only a list the claim makes', function (string $name, array $codes): void {
    $report = spec094Probe($name);

    expect(spec094Codes($report))->toBe($codes)
        ->and($report->result->state->value)->toBe('Invalid')
        ->and(in_array('multiAssetHash', $report->result->checksPerformed, true))->toBeFalse();
})->with([
    ['binding-malformed', ['assertion.dataHash.malformed']],
    ['binding-missing', ['claim.hardBindings.missing']],
    ['binding-doubled', ['assertion.multipleHardBindings']],
    ['list-gathered', ['assertion.dataHash.mismatch']],
    ['no-list-in-claim', ['assertion.dataHash.mismatch']],
])->group('SPEC-094');

it('AC8: never for a stream of several files, whose fragments the list does not cover', function (): void {
    $open = static function (string $bytes) {
        $stream = fopen('php://temp', 'w+b');
        assert($stream !== false);
        fwrite($stream, $bytes);
        rewind($stream);

        return $stream;
    };
    $init = (string) file_get_contents(Corpus::fixtures().'/multi-asset/optional-missing.jpg');
    $settings = TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures().'/multi-asset/probe-root.settings.json'));
    $report = (new FragmentedVerifier)->verify($open($init), ['one.m4s' => $open('not signed')], $settings);

    expect(spec094Codes($report))->toBe(['assertion.dataHash.mismatch'])
        ->and($report->result->state->value)->toBe('Invalid')
        ->and(in_array('multiAssetHash', $report->result->checksPerformed, true))->toBeFalse();
})->group('SPEC-094');

it('AC8: a list that is not the one the signer saw is not read', function (): void {
    $bytes = (string) file_get_contents(Corpus::fixtures().'/multi-asset/optional-missing.jpg');
    $at = strpos($bytes, 'hoptional');   // the first part's field name, inside the list
    assert($at !== false);
    $report = spec094Report(spec094Flip($bytes, $at + 3), 'probe-root.settings.json');

    expect(spec094Codes($report))->toBe(['assertion.dataHash.mismatch'])
        ->and($report->result->state->value)->toBe('Invalid')
        ->and(spec094Status($report, 'assertion.hashedURI.mismatch')->url)->toEndWith('/c2pa.hash.multi-asset');
})->group('SPEC-094');

it('the hash of a part is no hard binding: the complete file has one', function (): void {
    // c2patool 0.29.1 (step 613): Trusted, assertion.dataHash.match; here it was multipleHardBindings
    $last = 'SPEC-094: the last part, which may be left out. ';
    expect(strlen($last))->toBe(SPEC094_LAST);
    $report = spec094Report(file_get_contents(Corpus::fixtures().'/multi-asset/boxes-part.jpg').$last, 'probe-root.settings.json');

    expect(spec094Codes($report))->toBe(['assertion.dataHash.match'])
        ->and($report->result->state->value)->toBe('Trusted');
})->group('SPEC-094');

it('AC1: bytes left out of a part that is there are named', function (): void {
    $report = spec094Pixel(static fn (string $b): string => substr($b, 0, SPEC094_PIXEL_FIRST));

    expect(spec094Status($report, SPEC094_MATCH)->explanation)->toContain('part 0:')->toContain('not covered by the signature');
})->group('SPEC-094');

it('AC3, AC7: the explanation names the fault', function (): void {
    $cut = spec094Pixel(static fn (string $b): string => substr($b, 0, SPEC094_PIXEL_FIRST + 15311));

    expect(spec094Status($cut, SPEC094_MISMATCH)->explanation)->toContain('is cut')
        ->and(spec094Status(spec094Probe('store-in-two-parts'), SPEC094_MISMATCH)->explanation)->toContain('no part holds the manifest store');
})->group('SPEC-094');

it('amendment 5: a match says that the hard binding failed, and why', function (): void {
    expect(spec094Status(spec094Probe('optional-missing'), SPEC094_MATCH)->explanation)
        ->toContain('the hard binding itself failed (assertion.dataHash.mismatch: data hash does not match');
})->group('SPEC-094');

it('AC9: a form that is not read says so', function (string $name, string $form): void {
    expect(spec094Status(spec094Probe($name), SPEC094_MALFORMED)->explanation)->toContain('not supported by this verifier')->toContain($form);
})->with([['bmff-box-locator', 'bmffBox'], ['boxes-part', 'c2pa.hash.boxes.part']])->group('SPEC-094');

it('AC10: the vocabulary grows by four codes, verbatim', function (): void {
    $surface = (array) file(dirname(__DIR__, 2).'/Fixtures/api/public-surface.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ([SPEC094_MATCH => 'AssertionMultiAssetHashMatch', SPEC094_MALFORMED => 'AssertionMultiAssetHashMalformed', SPEC094_MISSING => 'AssertionMultiAssetHashMissingPart', SPEC094_MISMATCH => 'AssertionMultiAssetHashMismatch'] as $value => $case) {
        $code = spec094Case($value);
        expect($code?->name)->toBe($case)
            ->and($code?->isFailure())->toBe($value !== SPEC094_MATCH)
            ->and($code?->isInformational())->toBeFalse()
            ->and(in_array("Report\\StatusCode :: const {$case}", $surface, true))->toBeTrue($case);
    }
})->group('SPEC-094');

it('agrees with c2patool 0.29.1 on every probe, the named ones aside', function (): void {
    // stricter here, each for the reason SPEC-094 gives: bytes nobody signed (SPEC-068, SPEC-069), or a bound on the list
    $stricter = ['exclusion-in-image', 'exclusion-in-second-part', 'exclusion-of-whole-part', 'exclusion-at-exif-place', 'parts-65', 'sum-too-large', 'store-in-two-parts'];
    // the same verdict under another code: c2patool hashes beside a doubled binding, and stops at the first of two faults
    $otherCode = ['binding-doubled', 'wrong-hash-then-gap'];
    $files = glob(Corpus::fixtures().'/multi-asset/*.{jpg,png}', GLOB_BRACE);
    expect($files)->toHaveCount(55);
    foreach ($files === false ? [] : $files as $file) {
        $name = pathinfo($file, PATHINFO_FILENAME);
        $report = spec094Probe($name);
        $oracle = spec094Oracle($name);
        if ($oracle === null || in_array($name, $stricter, true)) {
            expect($report->result->state->value)->toBe('Invalid', $name)
                ->and($oracle['state'] ?? 'Trusted')->toBe('Trusted', $name);

            continue;
        }
        expect($report->result->state->value)->toBe($oracle['state'], $name);
        in_array($name, $otherCode, true)
            ? expect(spec094Codes($report))->not->toBe($oracle['codes'], $name)
            : expect(spec094Codes($report))->toBe($oracle['codes'], $name);
    }
})->group('SPEC-094');
