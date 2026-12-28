<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Container\ContainerException;
use Provemark\C2paVerifier\Container\JpegManifestStoreExtractor;
use Provemark\C2paVerifier\Container\ManifestStoreBytes;
use Provemark\C2paVerifier\Container\PngManifestStoreExtractor;
use Provemark\C2paVerifier\Container\WebpManifestStoreExtractor;
use Provemark\C2paVerifier\Cose\ClaimSignatureCheck;
use Provemark\C2paVerifier\Hash\DataHashCheck;
use Provemark\C2paVerifier\Hash\ExclusionAllowance;
use Provemark\C2paVerifier\Hash\ExclusionRegion;
use Provemark\C2paVerifier\Hash\HardBindings;
use Provemark\C2paVerifier\Hash\HashedUriCheck;
use Provemark\C2paVerifier\Jumbf\JumbfParser;
use Provemark\C2paVerifier\Manifest\Manifest;
use Provemark\C2paVerifier\Manifest\ManifestStore;
use Provemark\C2paVerifier\Report\StatusCode;
use Provemark\C2paVerifier\Report\ValidationResult;
use Provemark\C2paVerifier\Report\ValidationState;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Verifier\VerificationReport;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-012: the data-hash check — c2pa.hash.data against the asset,
 * streamed. The oracle JSON is under tests/Fixtures/c2patool/ (fixtures,
 * step 14) and tests/Fixtures/c2patool/variants/ (steps 23 and 26); the
 * variant files under tests/Fixtures/binding/ (steps 23, 24, 26) and
 * tests/Fixtures/jpeg/ (step 02).
 */

const SPEC012_PNG = 'self#jumbf=/c2pa/urn:c2pa:488bf983-c973-465d-a0eb-1597392cc5d0';
const SPEC012_HEX64 = '/[0-9a-f]{64}/';

/**
 * The file opened, its store extracted (with the ranges SPEC-012 adds), its active manifest parsed.
 *
 * @return array{0: Manifest, 1: resource, 2: ManifestStoreBytes}
 */
function spec012Open(string $relative): array
{
    $path = dirname(__DIR__, 2).'/Fixtures/'.$relative;
    $stream = fopen($path, 'rb');
    if ($stream === false) {
        throw new RuntimeException("cannot open {$relative}");
    }
    $extractor = match (pathinfo($path, PATHINFO_EXTENSION)) {
        'jpg' => new JpegManifestStoreExtractor,
        'png' => new PngManifestStoreExtractor,
        'webp' => new WebpManifestStoreExtractor,
        default => throw new RuntimeException("no extractor for {$relative}"),
    };
    $store = $extractor->extract($stream);
    if ($store === null) {
        throw new RuntimeException("no manifest store in {$relative}");
    }
    $manifest = ManifestStore::fromTree((new JumbfParser)->parse($store->bytes))->active;

    return [$manifest, $stream, $store];
}

/** @return list<ValidationStatus> */
function spec012Check(string $relative, ?DataHashCheck $check = null): array
{
    [$manifest, $stream, $store] = spec012Open($relative);

    return ($check ?? new DataHashCheck)->check($manifest, $stream, $store);
}

/** @return array<string, mixed> */
function spec012C2patool(string $name, bool $variant = false): array
{
    $file = dirname(__DIR__, 2).'/Fixtures/c2patool/'.($variant ? 'variants/' : '').$name.'.json';

    /** @var array<string, mixed> */
    return json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
}

/**
 * The code/url pairs of a recorded c2patool list whose code starts with $prefix.
 *
 * @param  array<string, mixed>  $oracle
 * @return list<array{code: string, url: string}>
 */
function spec012OraclePairs(array $oracle, string $kind, string $prefix): array
{
    $list = $kind === 'validation_status' ? $oracle['validation_status'] : (function () use ($oracle, $kind): mixed {
        $results = $oracle['validation_results'];
        assert(is_array($results) && is_array($results['activeManifest']));

        return $results['activeManifest'][$kind];
    })();
    assert(is_array($list));
    $pairs = [];
    foreach ($list as $status) {
        assert(is_array($status) && is_string($status['code']) && is_string($status['url']));
        if (str_starts_with($status['code'], $prefix)) {
            $pairs[] = ['code' => $status['code'], 'url' => $status['url']];
        }
    }

    return $pairs;
}

/** @return list<array{code: string, url: string}> */
function spec012Pairs(ValidationStatus ...$statuses): array
{
    return array_values(array_map(static fn (ValidationStatus $s): array => ['code' => $s->code->value, 'url' => $s->url], $statuses));
}

/**
 * @param  list<ValidationStatus>  $statuses
 * @return list<string>
 */
function spec012Codes(array $statuses): array
{
    return array_map(static fn (ValidationStatus $s): string => $s->code->value, $statuses);
}

/** @return resource */
function spec012Stream(string $path)
{
    $stream = fopen($path, 'rb');
    if ($stream === false) {
        throw new RuntimeException("cannot open {$path}");
    }

    return $stream;
}

it('AC1: the four fixtures: assertion.dataHash.match, and the words are c2patool\'s', function (): void {
    $expectedRanges = [
        'jpg' => ['fixture-signed.jpg', [['start' => 20, 'length' => 94772]]],
        'png' => ['fixture-signed.png', [['start' => 33, 'length' => 46037]]],
        'webp' => ['fixture-signed.webp', [['start' => 312, 'length' => 100643]]],
        'adobe-20220124-C' => ['public-testfiles/adobe-20220124-C.jpg', [['start' => 20, 'length' => 51130]]],
    ];
    foreach ($expectedRanges as $name => [$fixture, $ranges]) {
        [$manifest, $stream, $store] = spec012Open($fixture);
        expect($store->ranges)->toBe($ranges, $name);

        $statuses = (new DataHashCheck)->check($manifest, $stream, $store);
        expect($statuses)->toHaveCount(1, $name)
            ->and($statuses[0]->code)->toBe(StatusCode::AssertionDataHashMatch, $name)
            ->and($statuses[0]->url)->toBe("self#jumbf=/c2pa/{$manifest->label}/c2pa.assertions/c2pa.hash.data", $name);
        expect(spec012Pairs(...$statuses))->toBe(spec012OraclePairs(spec012C2patool($name), 'success', 'assertion.dataHash'), $name);

        $result = ValidationResult::fromStatuses($statuses, ['dataHash']);
        expect($result->state)->toBe(ValidationState::Valid, $name)
            ->and($result->checksPerformed)->toBe(['dataHash'], $name);
    }

    // the WebP pad byte (odd chunk size, offset 100,955) is outside the range and inside the hash: 100,956 − 100,643 = 313 bytes hashed
    [$manifest, $stream, $store] = spec012Open('fixture-signed.webp');
    expect(filesize(dirname(__DIR__, 2).'/Fixtures/fixture-signed.webp'))->toBe(100956)
        ->and($store->ranges[0]['start'] + $store->ranges[0]['length'])->toBe(100955);
    $statuses = (new DataHashCheck)->check($manifest, $stream, $store);
    expect($statuses[0]->explanation)->toContain('313 of 100956 bytes');
    // a non-zero pad byte never reaches this check: SPEC-003 refuses it in the extractor (amendment 3)
    $webp = (string) file_get_contents(dirname(__DIR__, 2).'/Fixtures/fixture-signed.webp');
    $webp[100955] = "\x01";
    $tmp = tempnam(sys_get_temp_dir(), 'spec012-webp');
    file_put_contents($tmp, $webp);
    $stream = spec012Stream($tmp);
    try {
        expect(fn () => (new WebpManifestStoreExtractor)->extract($stream))->toThrow(ContainerException::class, 'pad byte at offset 100955 is 01, not 00');
    } finally {
        unlink($tmp);
    }
})->group('SPEC-012');

it('AC2: one changed pixel byte: assertion.dataHash.mismatch, as c2patool', function (): void {
    foreach (['binding/pixel-changed.png', 'binding/pixel-changed.jpg', 'binding/bytes-appended.png', 'binding/bytes-appended.jpg'] as $variant) {
        $statuses = spec012Check($variant);
        expect(spec012Codes($statuses))->toBe(['assertion.dataHash.mismatch'], $variant)
            ->and($statuses[0]->url)->toEndWith('/c2pa.assertions/c2pa.hash.data', $variant)
            ->and(preg_match_all(SPEC012_HEX64, $statuses[0]->explanation))->toBe(2, $variant)
            ->and(ValidationResult::fromStatuses($statuses, ['dataHash'])->state)->toBe(ValidationState::Invalid, $variant);
    }

    $statuses = spec012Check('binding/pixel-changed.png');
    expect(spec012Pairs(...$statuses))->toBe(spec012OraclePairs(spec012C2patool('pixel-changed', true), 'validation_status', 'assertion.dataHash'));
})->group('SPEC-012');

it('AC3: the store\'s exclusion holds the store and nothing else', function (): void {
    foreach (['binding/bytes-inserted-before-store.png', 'binding/exclusion-shifted.png', 'binding/exclusion-past-end.png'] as $variant) {
        $statuses = spec012Check($variant);
        expect(spec012Codes($statuses))->toBe(['assertion.dataHash.mismatch'], $variant)
            ->and($statuses[0]->explanation)->not->toMatch(SPEC012_HEX64, "{$variant}: not hashed")
            ->and($statuses[0]->explanation)->toContain('exclusion')
            ->and(ValidationResult::fromStatuses($statuses, ['dataHash'])->state)->toBe(ValidationState::Invalid, $variant);
    }
    // the store moved by 16 bytes: the message names where it is and where the exclusion is
    $moved = spec012Check('binding/bytes-inserted-before-store.png');
    expect($moved[0]->explanation)->toContain('49')->toContain('33');

    // the gap JPEG: two pieces, no single range can hold only the store
    [$manifest, $stream, $store] = spec012Open('jpeg/gap-between-pieces.jpg');
    expect($store->ranges)->toBe([['start' => 20, 'length' => 64012], ['start' => 64050, 'length' => 30760]]);
    $statuses = (new DataHashCheck)->check($manifest, $stream, $store);
    expect(spec012Codes($statuses))->toBe(['assertion.dataHash.mismatch'])
        ->and($statuses[0]->explanation)->toContain('64050')
        ->and($statuses[0]->explanation)->not->toMatch(SPEC012_HEX64);

    // amendment 7 (reverses 5): Truepic excludes SOI and the EXIF segment in the same range as the store.
    // C2PA 2.4 VAL-ASSE-0043/0044: that range may hold only the store and padding, so this is a mismatch,
    // and the file is not hashed. c2patool 0.27.22 recorded a match here; 0.28.0 gives the mismatch (step 108).
    $truepic = 'public-testfiles/truepic-20230212-camera.jpg';
    $statuses = spec012Check($truepic);
    expect(spec012Codes($statuses))->toBe(['assertion.dataHash.mismatch'])
        ->and($statuses[0]->explanation)->toContain('13617')
        ->and($statuses[0]->explanation)->not->toMatch(SPEC012_HEX64)
        ->and(ValidationResult::fromStatuses($statuses, ['dataHash'])->state)->toBe(ValidationState::Invalid);
    $oracle = spec012C2patool('public-testfiles/truepic-20230212-camera');
    expect(spec012OraclePairs($oracle, 'success', 'assertion.dataHash'))->toHaveCount(1);

    // the step-108 tamper, rebuilt in memory: the EXIF capture date 2023 → 2019, six bytes, nothing on disk
    $bytes = (string) file_get_contents(dirname(__DIR__, 2).'/Fixtures/'.$truepic);
    foreach ([202, 616, 636] as $offset) {
        expect(substr($bytes, $offset, 4))->toBe('2023');
        $bytes = substr_replace($bytes, '2019', $offset, 4);
    }
    $changed = fopen('php://memory', 'w+b');
    assert($changed !== false);
    fwrite($changed, $bytes);
    rewind($changed);
    $store = (new JpegManifestStoreExtractor)->extract($changed);
    assert($store !== null);
    $manifest = ManifestStore::fromTree((new JumbfParser)->parse($store->bytes))->active;
    $statuses = (new DataHashCheck)->check($manifest, $changed, $store);
    expect(spec012Codes($statuses))->toBe(['assertion.dataHash.mismatch'])
        ->and($statuses[0]->explanation)->toContain('13617')
        ->and(ValidationResult::fromStatuses($statuses, ['dataHash'])->state)->toBe(ValidationState::Invalid);
})->group('SPEC-012');

/** SPEC-069: an allowance that permits exactly [46500, 64], the range binding/exclusion-extra.png adds over IDAT data. */
function spec012AllowExtra(): ExclusionAllowance
{
    return new class implements ExclusionAllowance
    {
        public function format(): string
        {
            return 'PNG';
        }

        public function rule(): string
        {
            return 'a test allows [46500, 64]';
        }

        public function unsigned(): string
        {
            return 'what they hold (Exif or XMP metadata such as a GPS position or a capture time) is not verified';
        }

        public function regions($stream): array
        {
            return [new ExclusionRegion(46500, 64, 'a test region', true)];
        }
    };
}

it('AC4: additional exclusions are honoured and reported where the format allows them (SPEC-069)', function (): void {
    // SPEC-012 amendment 11: PNG allows no exclusion beyond the store, so by default the extra range is a mismatch
    $refused = spec012Check('binding/exclusion-extra.png');
    expect(spec012Codes($refused))->toBe(['assertion.dataHash.mismatch'])
        ->and($refused[0]->explanation)->toContain('[46500, 64]');

    [$manifest, $stream, $store] = spec012Open('binding/exclusion-extra.png');
    $statuses = (new DataHashCheck)->check($manifest, $stream, $store, allowance: spec012AllowExtra());
    expect(spec012Codes($statuses))->toBe(['assertion.dataHash.match', 'assertion.dataHash.additionalExclusionsPresent'])
        ->and($statuses[0]->url)->toBe(SPEC012_PNG.'/c2pa.assertions/c2pa.hash.data')
        ->and($statuses[1]->url)->toBe(SPEC012_PNG.'/c2pa.assertions/c2pa.hash.data')
        ->and($statuses[1]->explanation)->toContain('46500');
    foreach (StatusCode::cases() as $code) {
        if (str_starts_with($code->value, 'timeStamp.') || $code === StatusCode::IngredientUnknownProvenance || str_starts_with($code->value, 'signingCredential.ocsp.') || $code === StatusCode::IngredientClaimSignatureValidated || $code === StatusCode::AssertionBmffHashAdditionalExclusionsPresent || $code === StatusCode::AssertionBoxesHashAdditionalExclusionsPresent || str_starts_with($code->value, 'cawg.x509.') || in_array($code->value, ['cawg.identity.trusted', 'cawg.identity.well-formed', 'cawg.identity.credential_revoked'], true)) {
            continue;   // SPEC-017's four informational of its own, SPEC-020's one, SPEC-030's two, SPEC-035's one, SPEC-038's one, SPEC-090's one, and SPEC-096's codes (their kinds in X509StatusCodeTest)
        }
        expect($code->isInformational())->toBe($code === StatusCode::AssertionDataHashAdditionalExclusionsPresent, $code->value);
    }

    $result = ValidationResult::fromStatuses($statuses, ['dataHash']);
    expect($result->state)->toBe(ValidationState::Valid);
    $array = $result->toArray();
    $oracle = spec012C2patool('exclusion-extra', true);
    // c2patool lists an informational under activeManifest.informational only, never under validation_status — and omits the key when it would be empty (measured, steps 26 and 30; SPEC-013 amendment 3)
    expect($array)->not->toHaveKey('validation_status')
        ->and(spec012OraclePairs($oracle, 'validation_status', 'assertion.dataHash'))->toBe([]);
    // our toArray() has c2patool's shape, so the same reader serves both sides
    expect(spec012OraclePairs($array, 'informational', 'assertion.dataHash'))->toBe(spec012OraclePairs($oracle, 'informational', 'assertion.dataHash'))
        ->and(spec012OraclePairs($array, 'success', 'assertion.dataHash'))->toBe(spec012OraclePairs($oracle, 'success', 'assertion.dataHash'));

    // the same file under SPEC-011 and SPEC-010: hashed URIs match, only the signature fails
    [$manifest] = spec012Open('binding/exclusion-extra.png');
    expect(spec012Codes((new HashedUriCheck)->check($manifest)))->each->toBe('assertion.hashedURI.match');
    expect((new ClaimSignatureCheck)->check($manifest)[0]->code)->toBe(StatusCode::ClaimSignatureMismatch);
})->group('SPEC-012');

it('AC5: overlapping exclusions: assertion.dataHash.malformed', function (): void {
    $statuses = spec012Check('binding/exclusions-overlap.png');
    expect(spec012Codes($statuses))->toBe(['assertion.dataHash.malformed'])
        ->and($statuses[0]->explanation)->toContain('256')->toContain('33')->toContain('overlap')
        ->and($statuses[0]->explanation)->not->toMatch(SPEC012_HEX64)
        ->and(ValidationResult::fromStatuses($statuses, ['dataHash'])->state)->toBe(ValidationState::Invalid);
    // c2patool: .mismatch plus the informational — the divergence step 23 recorded
    expect(spec012OraclePairs(spec012C2patool('exclusions-overlap', true), 'validation_status', 'assertion.dataHash'))
        ->toBe([['code' => 'assertion.dataHash.mismatch', 'url' => SPEC012_PNG.'/c2pa.assertions/c2pa.hash.data']]);

    // sorted first: under an allowance for the extra range it is exclusion-extra's answer; by default a mismatch (SPEC-069)
    [$manifest, $stream, $store] = spec012Open('binding/exclusions-unsorted.png');
    expect(spec012Codes((new DataHashCheck)->check($manifest, $stream, $store, allowance: spec012AllowExtra())))->toBe(['assertion.dataHash.match', 'assertion.dataHash.additionalExclusionsPresent'])
        ->and(spec012Codes(spec012Check('binding/exclusions-unsorted.png')))->toBe(['assertion.dataHash.mismatch']);
})->group('SPEC-012');

it('AC6: shape faults: malformed, and a missing hash is a mismatch', function (): void {
    $missing = spec012Check('binding/hash-missing.png');
    expect(spec012Codes($missing))->toBe(['assertion.dataHash.mismatch'])
        ->and($missing[0]->explanation)->toContain('no hash')
        ->and($missing[0]->explanation)->not->toMatch(SPEC012_HEX64);

    foreach ([
        'binding/exclusions-not-list.png' => 'exclusions',
        'binding/exclusion-start-negative.png' => 'start',
        'binding/exclusion-length-text.png' => 'length',
        'binding/hash-as-text.png' => 'hash',
        'binding/exclusions-too-many.png' => '1025',
    ] as $variant => $word) {
        $statuses = spec012Check($variant);
        expect(spec012Codes($statuses))->toBe(['assertion.dataHash.malformed'], $variant)
            ->and($statuses[0]->explanation)->toContain($word)
            ->and($statuses[0]->explanation)->not->toMatch(SPEC012_HEX64, $variant)
            ->and(ValidationResult::fromStatuses($statuses, ['dataHash'])->state)->toBe(ValidationState::Invalid, $variant);
    }
    // the bound is the check's, not the file's: with a wider one the 1,025 ranges are read, and the store's exclusion is then found missing
    expect(spec012Codes(spec012Check('binding/exclusions-too-many.png', new DataHashCheck(maxExclusions: 2048))))
        ->toBe(['assertion.dataHash.mismatch']);
})->group('SPEC-012');

it('AC7: the algorithm: the assertion\'s, else the claim\'s, else unsupported', function (): void {
    $sha1 = spec012Check('binding/alg-sha1.png');
    expect(spec012Codes($sha1))->toBe(['algorithm.unsupported'])
        ->and($sha1[0]->explanation)->toContain('sha1')
        ->and($sha1[0]->explanation)->not->toMatch(SPEC012_HEX64);

    [$manifest, $stream, $store] = spec012Open('binding/alg-missing.png');
    expect($manifest->assertions['c2pa.hash.data']->data)->not->toHaveKey('alg')
        ->and($manifest->claim->alg)->toBe('sha256');
    expect(spec012Codes((new DataHashCheck)->check($manifest, $stream, $store)))->toBe(['assertion.dataHash.match']);

    // step 431: neither the assertion nor the claim names one: unsupported, never a default (C2PA 2.4 §15.4.1)
    [$manifest, $stream, $store] = spec012Open('binding/alg-missing-everywhere.png');
    expect($manifest->assertions['c2pa.hash.data']->data)->not->toHaveKey('alg')
        ->and($manifest->claim->alg)->toBeNull();
    $none = (new DataHashCheck)->check($manifest, $stream, $store);
    expect(spec012Codes($none))->toBe(['algorithm.unsupported'])
        ->and($none[0]->url)->toBe(SPEC012_PNG.'/c2pa.assertions/c2pa.hash.data');

    [$manifest, $stream, $store] = spec012Open('binding/alg-sha384.png');
    assert(is_array($manifest->assertions['c2pa.hash.data']->data));
    expect($manifest->assertions['c2pa.hash.data']->data['alg'])->toBe('sha384');
    expect(spec012Codes((new DataHashCheck)->check($manifest, $stream, $store)))->toBe(['assertion.dataHash.match']);
    expect(spec012OraclePairs(spec012C2patool('alg-sha384', true), 'success', 'assertion.dataHash'))
        ->toBe([['code' => 'assertion.dataHash.match', 'url' => SPEC012_PNG.'/c2pa.assertions/c2pa.hash.data']]);
})->group('SPEC-012');

it('AC8: exactly one hard binding', function (): void {
    $none = spec012Check('binding/hard-binding-missing.png');
    expect(spec012Codes($none))->toBe(['claim.hardBindings.missing'])
        ->and($none[0]->url)->toBe(SPEC012_PNG);

    $bmff = spec012Check('binding/hard-binding-bmff.png');
    // SPEC-012 amendment 6: M8 is finished and this binding is verified, by
    // BmffHashCheck — Verifier routes a manifest carrying one there and never here.
    // Asked directly, this check still answers rather than falling silent.
    expect(spec012Codes($bmff))->toBe(['general.error'])
        ->and($bmff[0]->explanation)->toContain('c2pa.hash.bmff.v2')->toContain('BmffHashCheck');

    $two = spec012Check('binding/hard-bindings-two.png');
    expect(spec012Codes($two))->toBe(['assertion.multipleHardBindings'])
        ->and($two[0]->url)->toBe(SPEC012_PNG)
        ->and(spec012Pairs(...$two))->toBe(spec012OraclePairs(spec012C2patool('hard-bindings-two', true), 'validation_status', 'assertion.multiple'));

    foreach ([$none, $bmff, $two] as $statuses) {
        expect($statuses[0]->explanation)->not->toMatch(SPEC012_HEX64)
            ->and(ValidationResult::fromStatuses($statuses, ['dataHash'])->state)->toBe(ValidationState::Invalid);
    }
})->group('SPEC-012');

it('AC13: a box hash is refused by name, by the check and through the verifier (amendment 12)', function (): void {
    // C2PA 2.4 §18.6's c2pa.hash.boxes is not verified here: refused, never judged, until a spec of its own reads it
    $url = SPEC012_PNG.'/c2pa.assertions/c2pa.hash.boxes';
    $statuses = spec012Check('binding/hard-binding-boxes.png');
    expect(spec012Codes($statuses))->toBe(['general.error'])
        ->and($statuses[0]->url)->toBe($url)
        ->and($statuses[0]->explanation)->toContain('c2pa.hash.boxes');

    $stream = fopen(dirname(__DIR__, 2).'/Fixtures/binding/hard-binding-boxes.png', 'rb');
    assert($stream !== false);
    $report = (new Verifier)->verify($stream)->toArray();
    $results = $report['validation_results'];
    assert(is_array($results) && is_array($results['activeManifest']));
    $all = [];
    foreach (['success', 'informational', 'failure'] as $kind) {
        $entries = $results['activeManifest'][$kind] ?? [];
        assert(is_array($entries));
        foreach ($entries as $entry) {
            assert(is_array($entry));
            $all[] = [$kind, $entry['code'], $entry['url'] ?? null];
        }
    }
    expect($report['validation_state'])->toBe('Invalid')
        ->and($all)->toContain(['failure', 'general.error', $url])
        ->and(array_column($all, 1))->not->toContain('assertion.dataHash.match')
        ->and(array_column($all, 1))->not->toContain('claim.hardBindings.missing');
})->group('SPEC-012');

it('AC9: streamed, not slurped', function (): void {
    $tmp = tempnam(sys_get_temp_dir(), 'spec012-big');
    $out = fopen($tmp, 'wb');
    assert($out !== false);
    fwrite($out, (string) file_get_contents(dirname(__DIR__, 2).'/Fixtures/fixture-signed.png'));
    $chunk = str_repeat("\xa5", 1024 * 1024);
    for ($i = 0; $i < 48; $i++) {
        fwrite($out, $chunk);
    }
    fclose($out);
    unset($chunk);
    expect(filesize($tmp))->toBeGreaterThan(48 * 1024 * 1024);

    $stream = spec012Stream($tmp);
    $store = (new PngManifestStoreExtractor)->extract($stream);
    assert($store !== null);
    $manifest = ManifestStore::fromTree((new JumbfParser)->parse($store->bytes))->active;

    $before = memory_get_peak_usage();
    $statuses = (new DataHashCheck)->check($manifest, $stream, $store);
    $grown = memory_get_peak_usage() - $before;
    unlink($tmp);

    expect(spec012Codes($statuses))->toBe(['assertion.dataHash.mismatch'])
        ->and($grown)->toBeLessThan(4 * 1024 * 1024, sprintf('peak memory grew by %d bytes', $grown));
})->group('SPEC-012');

it('AC10: the codes are verbatim, and informational is a third kind', function (): void {
    // SPEC-012's twenty-one; SPEC-014 added the two of the signing credential's trust (its AC10 asserts the twenty-three)
    $values = array_map(static fn (StatusCode $c): string => $c->value, StatusCode::cases());
    foreach ([
        'algorithm.unsupported',
        'assertion.dataHash.additionalExclusionsPresent', 'assertion.dataHash.malformed', 'assertion.dataHash.match', 'assertion.dataHash.mismatch',
        'assertion.hashedURI.match', 'assertion.hashedURI.mismatch',
        'assertion.json.invalid', 'assertion.missing', 'assertion.multipleHardBindings', 'assertion.undeclared',
        'claim.cbor.invalid', 'claim.hardBindings.missing', 'claim.malformed', 'claim.missing', 'claim.multiple',
        'claimSignature.mismatch', 'claimSignature.missing', 'claimSignature.validated',
        'general.error', 'signingCredential.invalid',
    ] as $value) {
        expect($values)->toContain($value);
    }
    $successes = [StatusCode::ClaimSignatureValidated, StatusCode::AssertionHashedUriMatch, StatusCode::AssertionDataHashMatch, StatusCode::AssertionBmffHashMatch, StatusCode::ClaimSignatureInsideValidity, StatusCode::AssertionAlternativeContentRepresentationMatch, StatusCode::AssertionBoxesHashMatch, StatusCode::AssertionMultiAssetHashMatch, StatusCode::CawgIcaCredentialValid, StatusCode::CawgIcaTimeStampValidated, StatusCode::CawgIcaCredentialNotRevoked];   // SPEC-065 added the sixth, SPEC-090 the seventh, SPEC-094 the eighth, SPEC-095 amendment 4 the ninth, amendment 13 the last; the fourth added by SPEC-027, the fifth by SPEC-039
    foreach (StatusCode::cases() as $code) {
        if (in_array($code, [StatusCode::SigningCredentialTrusted, StatusCode::SigningCredentialUntrusted], true)
            || str_starts_with($code->value, 'timeStamp.') || str_starts_with($code->value, 'ingredient.')
            || str_starts_with($code->value, 'signingCredential.ocsp.') || str_starts_with($code->value, 'cawg.x509.') || in_array($code->value, ['cawg.identity.trusted', 'cawg.identity.well-formed', 'cawg.identity.credential_revoked'], true)) {
            continue;   // SPEC-014's, SPEC-017's, SPEC-020's, SPEC-030's and SPEC-096's
        }
        // SPEC-038 added the BMFF twin of this spec's informational code, SPEC-090 the box-hash one
        $informational = in_array($code, [StatusCode::AssertionDataHashAdditionalExclusionsPresent, StatusCode::AssertionBmffHashAdditionalExclusionsPresent, StatusCode::AssertionBoxesHashAdditionalExclusionsPresent], true);
        expect($code->isInformational())->toBe($informational, $code->value)
            ->and($code->isSuccess())->toBe(in_array($code, $successes, true), $code->value)
            ->and($code->isFailure())->toBe(! $informational && ! in_array($code, $successes, true), $code->value);
    }

    $url = SPEC012_PNG.'/c2pa.assertions/c2pa.hash.data';
    $match = new ValidationStatus(StatusCode::AssertionDataHashMatch, $url, 'ok');
    $info = new ValidationStatus(StatusCode::AssertionDataHashAdditionalExclusionsPresent, $url, 'extra');
    expect(ValidationResult::fromStatuses([$match, $info], ['dataHash'])->state)->toBe(ValidationState::Valid)
        ->and(ValidationResult::fromStatuses([$info], ['dataHash'])->state)->toBe(ValidationState::Invalid);
})->group('SPEC-012');

/** @return array{list<string>, list<string>} the active manifest's failure and success codes, sorted */
function spec247Codes(VerificationReport $report): array
{
    $codes = [[], []];
    foreach ($report->result->statuses as $status) {
        if ($status->ingredientUri === null) {
            $codes[$status->code->isFailure() ? 0 : 1][] = $status->code->value;
        }
    }
    sort($codes[0]);
    sort($codes[1]);

    return $codes;
}

/** @return array{list<string>, list<string>} the oracle's active-manifest failure and success codes, sorted */
function spec247OracleCodes(string $name, string $version): array
{
    $results = spec020Oracle("hash-instance/{$name}--{$version}.json")['validation_results'];
    assert(is_array($results) && is_array($results['activeManifest']));
    $codes = [[], []];
    foreach (['failure' => 0, 'success' => 1] as $kind => $i) {
        foreach ((array) ($results['activeManifest'][$kind] ?? []) as $entry) {
            assert(is_array($entry) && is_string($entry['code']));
            $codes[$i][] = $entry['code'];
        }
        sort($codes[$i]);
    }

    return $codes;
}

it('AC11: a hard binding is known by its base label: c2pa.hash.data__1 alone is verified, as c2patool verifies it (amendment 9, step 247)', function (): void {
    [$failures, $successes] = spec247Codes(spec020Verify('binding/hard-binding-instance.png'));
    foreach (['0.27.22', '0.28.1'] as $version) {
        expect(spec247OracleCodes('hard-binding-instance', $version)[0])->toBe(['claimSignature.mismatch', 'signingCredential.untrusted'], $version)
            ->and(spec247OracleCodes('hard-binding-instance', $version)[1])->toContain('assertion.dataHash.match');
    }

    expect($failures)->toBe(['claimSignature.mismatch', 'signingCredential.untrusted'])
        ->and($successes)->toContain('assertion.dataHash.match');
})->group('SPEC-012');

it('AC11: c2pa.hash.data beside c2pa.hash.data__1 is two hard bindings, as c2patool says (amendment 9, step 247)', function (): void {
    [$failures] = spec247Codes(spec020Verify('binding/hard-bindings-instance-two.png'));
    foreach (['0.27.22', '0.28.1'] as $version) {
        expect(spec247OracleCodes('hard-bindings-instance-two', $version)[0])->toContain('assertion.multipleHardBindings');
    }

    // as AC8 for two boxes of one label: multipleHardBindings alone, no data hash run (c2patool runs both)
    expect($failures)->toBe(['assertion.multipleHardBindings', 'claimSignature.mismatch', 'signingCredential.untrusted']);
})->group('SPEC-012');

it('AC11: c2pa.hash.data beside c2pa.hash.bmff.v2 is two hard bindings, counted before either check runs (amendment 9, step 432)', function (): void {
    // c2patool 0.28.1 and 0.28.3 refuse the file: the bmff box carries a data hash's fields ("missing field `xpath`")
    [$failures] = spec247Codes(spec020Verify('binding/hard-bindings-mixed.png'));

    expect($failures)->toBe(['assertion.multipleHardBindings', 'claimSignature.mismatch', 'signingCredential.untrusted']);
})->group('SPEC-012');

it('AC6, AC7, AC11: an alg that is not text, a hash of the wrong length, every hard binding of the table (C2PA 2.4 §18.4, §18.5.1; step 439)', function (): void {
    // a byte-for-byte edit of alg-sha384.png's data hash; the check reads the decoded assertion, not its hashed URI
    $patched = static function (string $from, string $to): array {
        $bytes = (string) file_get_contents(dirname(__DIR__, 2).'/Fixtures/binding/alg-sha384.png');
        expect(substr_count($bytes, $from))->toBe(1);
        $stream = fopen('php://memory', 'w+b');
        assert($stream !== false);
        $bytes = str_replace($from, $to, $bytes);
        // the caBX chunk's CRC, recomputed over its type and data (the chunk starts at offset 33)
        $header = unpack('Nlength', substr($bytes, 33, 4));
        if ($header === false || ! is_int($header['length'] ?? null)) {
            throw new RuntimeException('no caBX chunk at offset 33');
        }
        $length = $header['length'];
        $bytes = substr_replace($bytes, pack('N', crc32(substr($bytes, 37, 4 + $length))), 41 + $length, 4);
        fwrite($stream, $bytes);
        rewind($stream);
        $store = (new PngManifestStoreExtractor)->extract($stream);
        assert($store !== null);

        return (new DataHashCheck)->check(ManifestStore::fromTree((new JumbfParser)->parse($store->bytes))->active, $stream, $store);
    };

    // "sha384" as a byte string: malformed, never read as an algorithm name
    $bytes = $patched("\x63alg\x66sha384", "\x63alg\x46sha384");
    expect(spec012Codes($bytes))->toBe(['assertion.dataHash.malformed'])
        ->and($bytes[0]->explanation)->toContain('alg is Provemark\\C2paVerifier\\Cbor\\CborBytes, not text');
    // sha256 named over a 48-byte hash: the length is refused before a byte is hashed
    $short = $patched("\x63alg\x66sha384", "\x63alg\x66sha256");
    expect(spec012Codes($short))->toBe(['assertion.dataHash.mismatch'])
        ->and($short[0]->explanation)->toBe('c2pa.hash.data carries a 48-byte hash, but sha256 produces 32 bytes');

    // §18.4: the standard hard bindings, an instance of each included; the removed c2pa.hash.bmff still counts
    foreach (['c2pa.hash.data', 'c2pa.hash.boxes', 'c2pa.hash.collection.data', 'c2pa.hash.bmff', 'c2pa.hash.bmff.v2', 'c2pa.hash.bmff.v3'] as $label) {
        expect(HardBindings::isHardBinding($label))->toBeTrue($label)
            ->and(HardBindings::isHardBinding($label.'__1'))->toBeTrue($label.'__1');
    }
    foreach (['c2pa.hash.database', 'c2pa.hash.boxesx', 'c2pa.soft-binding', 'c2pa.thumbnail.claim'] as $label) {
        expect(HardBindings::isHardBinding($label))->toBeFalse($label);
    }
})->group('SPEC-012');
