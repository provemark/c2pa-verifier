<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Container\ContainerException;
use Provemark\C2paVerifier\Container\FormatDetector;
use Provemark\C2paVerifier\Container\ManifestStoreBytes;
use Provemark\C2paVerifier\Container\TiffManifestStoreExtractor;
use Provemark\C2paVerifier\Hash\DataHashCheck;
use Provemark\C2paVerifier\Hash\TiffExclusionAllowance;
use Provemark\C2paVerifier\Jumbf\JumbfParser;
use Provemark\C2paVerifier\Manifest\ManifestStore;
use Provemark\C2paVerifier\Report\StatusCode;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-093: TIFF — tag 52545 in the IFD chain (C2PA 2.4 §A.3.6, 2.5
 * §14.5.2.7), the count field as the one exclusion beyond the store (2.4
 * §18.5.5). The fixtures and variants were made in step 598
 * (bin/make-tiff-variants.php) and read with c2patool 0.29.0 and 0.28.1
 * (tests/Fixtures/tiff/README.md); the recordings are under
 * tests/Fixtures/c2patool/tiff/.
 */

function spec093File(string $relative): string
{
    return (string) file_get_contents(dirname(__DIR__, 2).'/Fixtures/'.$relative);
}

/** @return resource */
function spec093Stream(string $bytes)
{
    $stream = fopen('php://memory', 'r+b');
    if ($stream === false) {
        throw new RuntimeException('cannot open php://memory');
    }
    fwrite($stream, $bytes);
    rewind($stream);

    return $stream;
}

/**
 * @param  array<string, mixed>  $tree
 * @return list<string> the active manifest's codes of one kind, sorted
 */
function spec093Codes(array $tree, string $kind): array
{
    $results = $tree['validation_results'] ?? [];
    assert(is_array($results));
    $active = $results['activeManifest'] ?? [];
    assert(is_array($active));
    $entries = $active[$kind] ?? [];
    assert(is_array($entries));
    $codes = [];
    foreach ($entries as $entry) {
        assert(is_array($entry) && is_string($entry['code']));
        $codes[] = $entry['code'];
    }
    sort($codes);

    return $codes;
}

/**
 * The verifier's report on a fixture, as a tree; with the test roots when $trusted.
 *
 * @return array<string, mixed>
 */
function spec093Verify(string $relative, bool $trusted = false): array
{
    $settings = $trusted ? TrustSettings::fromJson(spec093File('trust/full.settings.json')) : null;
    $report = (new Verifier)->verify(spec093Stream(spec093File($relative)), $settings);
    /** @var array<string, mixed> $tree */
    $tree = $report->toArray();
    $tree['@hasManifest'] = $report->hasManifest;

    return $tree;
}

/** The extractor's fault on a fixture, or null when it threw none. */
function spec093Fault(string $relative): ?ContainerException
{
    try {
        (new TiffManifestStoreExtractor)->extract(spec093Stream(spec093File($relative)));
    } catch (ContainerException $e) {
        return $e;
    }

    return null;
}

/**
 * The data-hash statuses of the verifier's report on a fixture.
 *
 * @return list<ValidationStatus>
 */
function spec093DataHash(string $relative): array
{
    $report = (new Verifier)->verify(spec093Stream(spec093File($relative)));

    return array_values(array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => str_starts_with($s->code->value, 'assertion.dataHash.')));
}

/**
 * A little-endian classic TIFF with one gray strip of $pixels zero bytes at
 * offset 8, $store after it, then IFD0: written to a temporary file in pieces,
 * never held whole.
 */
function spec093LargeTiff(int $width, int $height, string $store): string
{
    $path = tempnam(sys_get_temp_dir(), 'spec093');
    assert(is_string($path));
    $out = fopen($path, 'wb');
    assert($out !== false);
    $pixels = $width * $height;
    $storeAt = 8 + $pixels;
    $ifdAt = $storeAt + strlen($store) + (strlen($store) % 2);
    fwrite($out, 'II*'."\0".pack('V', $ifdAt));
    $chunk = str_repeat("\0", 1024 * 1024);
    for ($left = $pixels; $left > 0; $left -= strlen($chunk)) {
        fwrite($out, $left >= strlen($chunk) ? $chunk : substr($chunk, 0, $left));
    }
    fwrite($out, $store.(strlen($store) % 2 === 1 ? "\0" : ''));
    $entries = [
        [256, 4, 1, $width], [257, 4, 1, $height], [259, 3, 1, 1], [262, 3, 1, 1],
        [273, 4, 1, 8], [277, 3, 1, 1], [278, 4, 1, $height], [279, 4, 1, $pixels],
        [0xCD41, 7, strlen($store), $storeAt],
    ];
    $ifd = pack('v', count($entries));
    foreach ($entries as [$tag, $type, $count, $value]) {
        $ifd .= pack('vvV', $tag, $type, $count).($type === 3 ? pack('vv', $value, 0) : pack('V', $value));
    }
    fwrite($out, $ifd.pack('V', 0));
    fclose($out);

    return $path;
}

/** Counts the bytes read through it, from a file named after the scheme. */
final class Spec093CountingStream
{
    public static int $read = 0;

    /** @var resource|null */
    public $context;

    /** @var resource */
    private $inner;

    public function stream_open(string $path, string $mode, int $options, ?string &$opened): bool
    {
        $inner = fopen(substr($path, strlen('spec093count://')), 'rb');
        if ($inner === false) {
            return false;
        }
        $this->inner = $inner;

        return true;
    }

    public function stream_read(int $count): string|false
    {
        if ($count < 1) {
            return '';
        }
        $bytes = fread($this->inner, $count);
        self::$read += $bytes === false ? 0 : strlen($bytes);

        return $bytes;
    }

    public function stream_seek(int $offset, int $whence): bool
    {
        return fseek($this->inner, $offset, $whence) === 0;
    }

    public function stream_tell(): int
    {
        return (int) ftell($this->inner);
    }

    public function stream_eof(): bool
    {
        return feof($this->inner);
    }

    /** @return array<int|string, int>|false */
    public function stream_stat(): array|false
    {
        return fstat($this->inner);
    }
}

it('AC1: the fixture yields the store, byte-exact, with the store as its range', function (): void {
    $store = (new TiffManifestStoreExtractor)->extract(spec093Stream(spec093File('fixture-signed.tif')));

    expect($store)->not->toBeNull()
        ->and(strlen((string) $store?->bytes))->toBe(3523)
        ->and(substr((string) $store?->bytes, 0, 8))->toBe("\x00\x00\x0d\xc3jumb")
        ->and(hash('sha256', (string) $store?->bytes))->toBe('d521c47ae726ff434c4ab9dc2301e50c940cb535b96e6dadb1566d43b19e20ac')
        ->and($store?->ranges)->toBe([['start' => 1110, 'length' => 3523]]);
})->group('SPEC-093');

it('AC2: every layout c2patool writes is read', function (string $relative, int $start, string $sha256): void {
    $store = (new TiffManifestStoreExtractor)->extract(spec093Stream(spec093File($relative)));

    expect($store?->ranges)->toBe([['start' => $start, 'length' => 3523]])
        ->and(hash('sha256', (string) $store?->bytes))->toBe($sha256);
})->with([
    'big-endian' => ['tiff/be.tif', 1110, 'd22de6fc2a7ed0a590a0711abb490532cd88447310b5a3f4a3f039bbe576c8c2'],
    'BigTIFF' => ['tiff/big.tif', 1316, 'c09f83010178094311968480c313e2035c877a9b6f50093beb6d67f2893b127e'],
    'three pages' => ['tiff/multi.tif', 2846, '9162963516e985887f5a94eb893e2b2af2e22d4946ceb7940504bb158dd38c1b'],
    'BigTIFF, three pages' => ['tiff/big-multi.tif', 3124, '031881f801b9973b7a855034626fd58b1d4384a62fd6262e3c497238630b4fa2'],
])->group('SPEC-093');

it('AC2: every layout c2patool writes verifies as c2patool 0.29.0 says', function (string $relative): void {
    $tree = spec093Verify($relative);

    // tests/Fixtures/tiff/README.md: Valid, signingCredential.untrusted (big.tif is AC8)
    expect($tree['format'])->toBe('tiff')
        ->and($tree['validation_state'])->toBe('Valid')
        ->and(spec093Codes($tree, 'failure'))->toBe(['signingCredential.untrusted']);
})->with(['tiff/be.tif', 'tiff/multi.tif', 'tiff/big-multi.tif'])->group('SPEC-093');

it('AC3: no tag 52545 is no manifest', function (string $relative): void {
    $tree = spec093Verify($relative);

    expect((new TiffManifestStoreExtractor)->extract(spec093Stream(spec093File($relative))))->toBeNull()
        ->and($tree['format'])->toBe('tiff')
        ->and($tree['@hasManifest'])->toBeFalse()
        ->and(spec093Codes($tree, 'failure'))->toBe([]);
})->with(['fixture-unsigned.tif', 'tiff/multi-unsigned.tif', 'tiff/unsigned-be.tif', 'tiff/unsigned-big.tif', 'tiff/unsigned-big-multi.tif'])->group('SPEC-093');

it('AC4: the last IFD, else the first; nowhere else', function (): void {
    $first = spec093Verify('tiff/store-in-first.tif');
    $middle = spec093Verify('tiff/store-in-middle.tif');

    expect((new TiffManifestStoreExtractor)->extract(spec093Stream(spec093File('tiff/store-in-first.tif'))))->not->toBeNull()
        ->and($first['@hasManifest'])->toBeTrue()
        ->and($first['validation_state'])->toBe('Invalid')
        ->and(spec093Codes($first, 'failure'))->toContain('assertion.dataHash.mismatch')
        ->and(spec093Codes($first, 'failure'))->not->toContain('general.error')
        ->and((new TiffManifestStoreExtractor)->extract(spec093Stream(spec093File('tiff/store-in-middle.tif'))))->toBeNull()
        ->and($middle['format'])->toBe('tiff')
        ->and($middle['@hasManifest'])->toBeFalse();
})->group('SPEC-093');

it('AC5: two stores are an error (stricter than c2pa-rs, named)', function (string $relative, string $where): void {
    $fault = spec093Fault($relative);
    $tree = spec093Verify($relative);

    expect($fault?->getMessage())->toContain('52545')->toContain($where)
        ->and($tree['format'])->toBe('tiff')
        ->and($tree['@hasManifest'])->toBeTrue()
        ->and($tree['validation_state'])->toBe('Invalid')
        ->and(spec093Codes($tree, 'failure'))->toBe(['general.error']);
})->with([
    'in the first and the last IFD' => ['tiff/two-tags.tif', 'IFD 3'],
    'twice in one IFD' => ['tiff/two-in-one-ifd.tif', 'IFD 0'],
])->group('SPEC-093');

it('AC6: a malformed entry or chain is an error', function (string $relative, bool $reached): void {
    $tree = spec093Verify($relative);

    expect(spec093Fault($relative))->toBeInstanceOf(ContainerException::class)
        ->and($tree['format'])->toBe('tiff')
        ->and($tree['validation_state'])->toBe('Invalid')
        ->and(spec093Codes($tree, 'failure'))->toBe(['general.error'])
        ->and($tree['@hasManifest'])->toBe($reached);
})->with([
    'type BYTE' => ['tiff/type-1.tif', true],
    'count + 1' => ['tiff/count-plus-1.tif', true],     // c2patool: Invalid, assertion.dataHash.mismatch
    'count - 1' => ['tiff/count-minus-1.tif', true],
    'offset past the end' => ['tiff/offset-past-end.tif', true],
    'not JUMBF' => ['tiff/not-jumbf.tif', true],
    'an IFD cycle' => ['tiff/ifd-cycle.tif', false],
    'an IFD past the end' => ['tiff/ifd-past-end.tif', false],
    'a BigTIFF offset size of 4' => ['tiff/bad-bigtiff-header.tif', false],
])->group('SPEC-093');

it('AC7: what the hash judges is read and left to the hash, as c2patool says', function (string $relative): void {
    $tree = spec093Verify($relative);

    expect((new TiffManifestStoreExtractor)->extract(spec093Stream(spec093File($relative))))->not->toBeNull()
        ->and($tree['format'])->toBe('tiff')
        ->and($tree['validation_state'])->toBe('Invalid')
        ->and(spec093Codes($tree, 'success'))->toContain('claimSignature.validated')
        ->and(spec093Codes($tree, 'failure'))->toContain('assertion.dataHash.mismatch')
        ->and(spec093Codes($tree, 'failure'))->not->toContain('general.error');
})->with(['tiff/flip-image.tif', 'tiff/trailing-bytes.tif', 'tiff/store-not-last.tif'])->group('SPEC-093');

it('AC8: the count-field exclusion is allowed, as c2patool writes it', function (string $relative): void {
    $statuses = spec093DataHash($relative);

    expect(array_map(static fn (ValidationStatus $s): StatusCode => $s->code, $statuses))->toBe([StatusCode::AssertionDataHashMatch, StatusCode::AssertionDataHashAdditionalExclusionsPresent]);
})->with(['fixture-signed.tif', 'tiff/be.tif', 'tiff/multi.tif', 'tiff/big-multi.tif'])->group('SPEC-093');

it('AC8: a BigTIFF exclusion that misses the count field is refused (stricter than c2patool, named)', function (): void {
    $tree = spec093Verify('tiff/big.tif');
    $statuses = spec093DataHash('tiff/big.tif');

    // c2patool 0.29.0 and 0.28.1: Valid, signingCredential.untrusted (contentauth/c2pa-rs issue 3181)
    expect($tree['validation_state'])->toBe('Invalid')
        ->and(spec093Codes($tree, 'failure'))->toContain('assertion.dataHash.mismatch')
        ->and($statuses)->toHaveCount(1)
        ->and($statuses[0]->explanation)->toContain('[1244, 8]')
        ->and($statuses[0]->explanation)->toContain('not allowed where it lies')
        ->and($statuses[0]->explanation)->toContain('TIFF');
})->group('SPEC-093');

it('AC8 (amendment 1): beyond the store only the count field may be excluded, built in the test', function (int $start, bool $allowed): void {
    $file = spec093File('fixture-signed.tif');
    $bytes = substr($file, 1110, 3523);
    // c2pa.hash.data's first exclusion as c2patool wrote it: {"start": 1098, "length": 4}
    $signed = "\xa2\x65start\x19\x04\x4a\x66length\x04";
    $at = strpos($bytes, $signed);
    expect($at)->toBeInt()
        ->and(substr_count($bytes, $signed))->toBe(1)
        ->and($bytes)->toContain("\x63alg\x66sha256");
    assert(is_int($at));
    $bytes = substr_replace($bytes, "\xa2\x65start\x19".pack('n', $start)."\x66length\x04", $at, strlen($signed));
    // the hash recomputed over what the exclusions leave, so only the rule can refuse
    $hashed = substr($file, 0, $start).substr($file, $start + 4, 1110 - $start - 4).substr($file, 1110 + 3523);
    $key = "\x64hash\x58\x20";
    $h = strpos($bytes, $key, $at);
    assert(is_int($h));
    $bytes = substr_replace($bytes, hash('sha256', $hashed, true), $h + strlen($key), 32);
    $store = new ManifestStoreBytes($bytes, [['start' => 1110, 'length' => 3523]]);
    $manifest = ManifestStore::fromTree((new JumbfParser)->parse($bytes))->active;

    $statuses = (new DataHashCheck)->check($manifest, spec093Stream($file), $store, allowance: new TiffExclusionAllowance);

    if ($allowed) {
        expect(array_map(static fn (ValidationStatus $s): StatusCode => $s->code, $statuses))->toBe([StatusCode::AssertionDataHashMatch, StatusCode::AssertionDataHashAdditionalExclusionsPresent]);
    } else {
        expect($statuses)->toHaveCount(1)
            ->and($statuses[0]->code)->toBe(StatusCode::AssertionDataHashMismatch)
            ->and($statuses[0]->explanation)->toContain(sprintf('[%d, 4]', $start))
            ->and($statuses[0]->explanation)->toContain('not allowed where it lies')
            ->and($statuses[0]->explanation)->toContain('TIFF');
    }
})->with([
    '(i) the value-offset field' => [1102, false],
    '(ii) four bytes of pixel data' => [300, false],
    '(iii) the count field' => [1098, true],
])->group('SPEC-093');

it('AC9: a flipped byte in the entry or the store is caught', function (): void {
    $count = spec093Verify('tiff/flip-count.tif');
    $offset = spec093Verify('tiff/flip-offset.tif');
    $store = spec093Verify('tiff/flip-store.tif');

    expect($count['validation_state'])->toBe('Invalid')
        ->and(spec093Codes($count, 'failure'))->toBe(['general.error'])
        ->and($offset['validation_state'])->toBe('Invalid')
        ->and(spec093Codes($offset, 'failure'))->toBe(['general.error'])
        ->and($store['validation_state'])->toBe('Invalid')
        ->and(spec093Codes($store, 'failure'))->toContain('assertion.hashedURI.mismatch');
})->group('SPEC-093');

it('AC10: the bounds apply before memory is spent', function (): void {
    $max = TiffManifestStoreExtractor::MAX_IFDS;
    // a chain of empty IFDs, each pointing at the next
    $chain = 'II*'."\0".pack('V', 8);
    for ($i = 0; $i <= $max; $i++) {
        $chain .= pack('v', 0).pack('V', 8 + 6 * ($i + 1));
    }
    $chain .= pack('v', 0).pack('V', 0);
    $entries = TiffManifestStoreExtractor::MAX_ENTRIES + 1;
    $classic = 'II*'."\0".pack('V', 8).pack('v', $entries);
    $big = 'II+'."\0".pack('v', 8).pack('v', 0).pack('P', 16).pack('P', $entries);

    $faults = [];
    foreach (['chain' => $chain, 'classic' => $classic, 'big' => $big] as $name => $bytes) {
        try {
            (new TiffManifestStoreExtractor)->extract(spec093Stream($bytes));
        } catch (ContainerException $e) {
            $faults[$name] = $e->getMessage();
        }
    }
    $store = null;
    try {
        (new TiffManifestStoreExtractor(1024))->extract(spec093Stream(spec093File('fixture-signed.tif')));
    } catch (ContainerException $e) {
        $store = $e->getMessage();
    }

    expect($faults['chain'] ?? null)->toContain((string) $max)
        ->and($faults['classic'] ?? null)->toContain((string) TiffManifestStoreExtractor::MAX_ENTRIES)
        ->and($faults['big'] ?? null)->toContain((string) TiffManifestStoreExtractor::MAX_ENTRIES)
        ->and($store)->toContain('1024')
        ->and(TiffManifestStoreExtractor::DEFAULT_MAX_STORE_LENGTH)->toBe(16 * 1024 * 1024);
})->group('SPEC-093');

it('AC10: the extractor reads the header, the IFDs and the store, not the image', function (): void {
    $store = substr(spec093File('fixture-signed.tif'), 1110, 3523);
    $path = spec093LargeTiff(2048, 4096, $store);   // 8 MiB of pixels
    if (! in_array('spec093count', stream_get_wrappers(), true)) {
        stream_wrapper_register('spec093count', Spec093CountingStream::class);
    }
    Spec093CountingStream::$read = 0;
    try {
        $stream = fopen('spec093count://'.$path, 'rb');
        assert($stream !== false);
        $read = (new TiffManifestStoreExtractor)->extract($stream);
        fclose($stream);
    } finally {
        unlink($path);
    }

    expect($read?->bytes)->toBe($store)
        ->and(Spec093CountingStream::$read)->toBeLessThan(256 * 1024);
})->group('SPEC-093');

it('AC11: a large file is streamed', function (): void {
    $store = substr(spec093File('fixture-signed.tif'), 1110, 3523);
    $path = spec093LargeTiff(10240, 10240, $store);   // 100 MiB of pixels
    try {
        $stream = fopen($path, 'rb');
        assert($stream !== false);
        $before = memory_get_usage();
        memory_reset_peak_usage();
        $report = (new Verifier)->verify($stream);
        $held = memory_get_peak_usage() - $before;
        fclose($stream);
    } finally {
        unlink($path);
    }

    expect($report->format)->toBe('tiff')
        ->and($report->hasManifest)->toBeTrue()
        ->and($held)->toBeLessThan(16 * 1024 * 1024);
})->group('SPEC-093');

it('AC12: detection: the four TIFF signatures are tiff, nothing else is guessed', function (): void {
    $detector = new FormatDetector;
    $bigEndianBig = 'MM'."\0+".pack('n', 8).pack('n', 0).pack('J', 0);
    $unknown = (new Verifier)->verify(spec093Stream('II*'."\x01".str_repeat("\0", 12)));

    expect($detector->detect(spec093Stream(spec093File('fixture-signed.tif'))))->toBe('tiff')
        ->and($detector->detect(spec093Stream(spec093File('tiff/be.tif'))))->toBe('tiff')
        ->and($detector->detect(spec093Stream(spec093File('tiff/big.tif'))))->toBe('tiff')
        ->and($detector->detect(spec093Stream($bigEndianBig)))->toBe('tiff')
        ->and($detector->detect(spec093Stream(spec093File('fixture-signed.png'))))->toBe('png')
        ->and($detector->detect(spec093Stream('II*'."\x01".str_repeat("\0", 12))))->toBeNull()
        ->and(implode(' ', array_map(static fn ($s): string => $s->explanation, $unknown->result->statuses)))->toContain('TIFF');
})->group('SPEC-093');

it('AC13: the signed fixture verifies as c2patool 0.29.0 and 0.28.1 say', function (string $recorded, bool $trusted): void {
    /** @var array<string, mixed> $oracle */
    $oracle = json_decode(spec093File("c2patool/tiff/{$recorded}.json"), true, 512, JSON_THROW_ON_ERROR);
    $ours = spec093Verify('fixture-signed.tif', $trusted);

    expect($ours['format'])->toBe('tiff')
        ->and($ours['validation_state'])->toBe($trusted ? 'Trusted' : 'Valid')
        ->and($ours['validation_state'])->toBe($oracle['validation_state'])
        ->and(spec093Codes($ours, 'success'))->toBe(spec093Codes($oracle, 'success'))
        ->and(spec093Codes($ours, 'failure'))->toBe(spec093Codes($oracle, 'failure'));
})->with([
    '0.29.0' => ['fixture-signed', false],
    '0.29.0 trusted' => ['fixture-signed.trusted', true],
    '0.28.1' => ['fixture-signed.0.28.1', false],
    '0.28.1 trusted' => ['fixture-signed.0.28.1.trusted', true],
])->group('SPEC-093');

it('AC6 (amendment 2 A): an entry count that reads as negative is a fault, not a crash', function (): void {
    // a BigTIFF whose IFD declares 2^64 - 1 entries
    $bytes = 'II+'."\0".pack('v', 8).pack('v', 0).pack('P', 16).str_repeat("\xFF", 8).str_repeat("\0", 64);
    $fault = null;
    try {
        (new TiffManifestStoreExtractor)->extract(spec093Stream($bytes));
    } catch (ContainerException $e) {
        $fault = $e;
    }
    $report = (new Verifier)->verify(spec093Stream($bytes));
    /** @var array<string, mixed> $tree */
    $tree = $report->toArray();

    expect($fault)->toBeInstanceOf(ContainerException::class)
        ->and($report->format)->toBe('tiff')
        ->and($report->hasManifest)->toBeFalse()
        ->and($tree['validation_state'])->toBe('Invalid')
        ->and(spec093Codes($tree, 'failure'))->toBe(['general.error']);
})->group('SPEC-093');

it('AC6 (amendment 2 C): a store small enough to sit in the entry is named', function (): void {
    // a BigTIFF with one entry, tag 52545, type 7, count 8, its value field holding the 8 bytes themselves
    $bytes = 'II+'."\0".pack('v', 8).pack('v', 0).pack('P', 16)
        .pack('P', 1).pack('vv', 0xCD41, 7).pack('P', 8)."\x00\x00\x00\x08jumb".pack('P', 0);
    $fault = null;
    try {
        (new TiffManifestStoreExtractor)->extract(spec093Stream($bytes));
    } catch (ContainerException $e) {
        $fault = $e->getMessage();
    }

    expect($fault)->toContain('inline');
})->group('SPEC-093');

it('AC10 (amendment 2 B): IFDs may not overlap, and the walk costs no more than the file', function (): void {
    // 4,096 IFDs 4 bytes apart, each declaring 4,096 entries over the same bytes (the review's file)
    $ifds = TiffManifestStoreExtractor::MAX_IFDS;
    $entries = TiffManifestStoreExtractor::MAX_ENTRIES;
    $bytes = str_repeat("\0", 8 + 4 * ($ifds - 1) + 2 + 12 * $entries + 4);
    $bytes = substr_replace($bytes, 'II*'."\0".pack('V', 8), 0, 8);
    for ($k = 0; $k < $ifds; $k++) {
        $bytes = substr_replace($bytes, pack('v', $entries), 8 + 4 * $k, 2);
        $bytes = substr_replace($bytes, pack('V', $k < $ifds - 1 ? 8 + 4 * ($k + 1) : 0), 8 + 4 * $k + 2 + 12 * $entries, 4);
    }
    $started = hrtime(true);
    $fault = null;
    try {
        (new TiffManifestStoreExtractor)->extract(spec093Stream($bytes));
    } catch (ContainerException $e) {
        $fault = $e->getMessage();
    }
    $seconds = (hrtime(true) - $started) / 1e9;

    expect($fault)->toContain('overlaps')
        ->and($seconds)->toBeLessThan(0.5);
})->group('SPEC-093');

it('AC10 (amendment 3): the walk keeps no more than the two IFDs it reads', function (): void {
    // 200 classic IFDs, each holding 4,096 entries of tag 52545 (the second review's file, 9.8 MB)
    $ifds = 200;
    $entries = TiffManifestStoreExtractor::MAX_ENTRIES;
    $size = 2 + 12 * $entries + 4;
    $stream = fopen('php://temp', 'w+b');
    assert($stream !== false);
    fwrite($stream, 'II*'."\0".pack('V', 8));
    $body = str_repeat(pack('vvVV', 0xCD41, 7, 100, 0), $entries);
    for ($k = 0; $k < $ifds; $k++) {
        $at = 8 + $size * $k;
        fwrite($stream, pack('v', $entries).$body.pack('V', $k === $ifds - 1 ? 0 : $at + $size));
    }
    unset($body);
    rewind($stream);
    gc_collect_cycles();
    $before = memory_get_usage();
    memory_reset_peak_usage();
    $report = (new Verifier)->verify($stream);
    $grown = memory_get_peak_usage() - $before;
    /** @var array<string, mixed> $tree */
    $tree = $report->toArray();

    expect($grown)->toBeLessThan(16 * 1024 * 1024)
        ->and($report->format)->toBe('tiff')
        ->and($tree['validation_state'])->toBe('Invalid')
        ->and(spec093Codes($tree, 'failure'))->toBe(['general.error']);
})->group('SPEC-093');
