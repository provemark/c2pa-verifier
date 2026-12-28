<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cli\Command;
use Provemark\C2paVerifier\Container\PlainTextManifestStoreExtractor;
use Provemark\C2paVerifier\Cose\MlDsa;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-019: the command line. The oracle for the report is the library
 * itself — stdout must be VerificationReport::toJson() of the same call
 * plus one newline, byte for byte; the oracle for the exit status is the
 * table in the spec (c2patool 0.27.22 measured, with the two named
 * departures: Invalid exits 1 here, an unreadable settings file exits 2).
 * AC1–AC9, AC11 and AC12 run Command::run() in-process on php://memory
 * streams; AC10 runs bin/c2pa-verify as a process, which is allowed in a
 * test and nowhere in src/.
 */

const SPEC019_SETTINGS = 'trust/full-plus-digicert-g4.settings.json';

/** @return array{int, string, string} exit status, stdout, stderr */
function spec019Run(string ...$arguments): array
{
    $out = fopen('php://memory', 'w+b');
    $err = fopen('php://memory', 'w+b');
    if ($out === false || $err === false) {
        throw new RuntimeException('cannot open php://memory');
    }
    $status = (new Command(new Verifier))->run(array_values($arguments), $out, $err);
    rewind($out);
    rewind($err);

    return [$status, (string) stream_get_contents($out), (string) stream_get_contents($err)];
}

function spec019Fixture(string $relative): string
{
    return Corpus::fixtures().'/'.$relative;
}

/** What the library says about the file: the byte-exact expectation for stdout. */
function spec019Expected(string $relative, ?string $settings = null): string
{
    $stream = fopen(spec019Fixture($relative), 'rb');
    if ($stream === false) {
        throw new RuntimeException("cannot open {$relative}");
    }
    $trust = $settings === null ? null : TrustSettings::fromJson((string) file_get_contents(spec019Fixture($settings)));

    return (new Verifier)->verify($stream, $trust)->toJson()."\n";
}

function spec019State(string $json): mixed
{
    /** @var array<string, mixed> $decoded */
    $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

    return $decoded['validation_state'] ?? null;
}

/**
 * Every file of the four corpora as fixture-relative paths, keyed by that path: the own
 * corpus names `public-testfiles/adobe-20220124-C.jpg` as well, and the c2pa-rs corpus
 * carries its own copy of `adobe-20220124-E-clm-CAICAI` under the same name.
 *
 * @return array<string, string> relative path => corpus name
 */
function spec019Corpora(): array
{
    $files = [];
    foreach (SPEC013_CORPUS as $name => $relative) {
        $files[$relative] = (string) $name;
    }
    foreach ([['public-testfiles', SPEC013_PUBLIC_CORPUS], ['c2pa-rs', SPEC013_RS_CORPUS], ['writers', SPEC013_WRITERS_CORPUS]] as [$dir, $names]) {
        foreach ($names as $name) {
            $path = glob(spec019Fixture("{$dir}/{$name}.*"))[0] ?? throw new RuntimeException("no file for {$name}");
            $files["{$dir}/".basename($path)] = $name;
        }
    }

    return $files;
}

// AC1
test('a valid file: the report on stdout, exit 0, stderr empty', function (): void {
    [$status, $out, $err] = spec019Run(spec019Fixture('fixture-signed.png'));

    expect($status)->toBe(0)
        ->and($out)->toBe(spec019Expected('fixture-signed.png'))
        ->and(spec019State($out))->toBe('Valid')
        ->and(str_contains($out, '"signingCredential.untrusted"'))->toBeTrue('without settings the report says untrusted (SPEC-014 amendment 1)')
        ->and($err)->toBe('');
})->group('SPEC-019');

// AC2
test('a trusted file: --settings reaches the verifier, in both spellings and either order', function (): void {
    $file = spec019Fixture('fixture-signed.png');
    $settings = spec019Fixture(SPEC019_SETTINGS);
    $expected = spec019Expected('fixture-signed.png', SPEC019_SETTINGS);
    expect(spec019State($expected))->toBe('Trusted');

    foreach ([
        [$file, '--settings', $settings],
        ['--settings', $settings, $file],
        [$file, "--settings={$settings}"],
        ["--settings={$settings}", $file],
    ] as $arguments) {
        [$status, $out, $err] = spec019Run(...$arguments);
        $label = implode(' ', $arguments);
        expect($status)->toBe(0, $label)
            ->and($out)->toBe($expected, $label)
            ->and($err)->toBe('', $label);
    }
})->group('SPEC-019');

// AC3 — the first departure from c2patool, which exits 0 on an Invalid report
test('an invalid file: the report on stdout, exit 1', function (): void {
    [$status, $out, $err] = spec019Run(spec019Fixture('binding/pixel-changed.png'));

    expect($status)->toBe(1)
        ->and($out)->toBe(spec019Expected('binding/pixel-changed.png'))
        ->and(spec019State($out))->toBe('Invalid')
        ->and(str_contains($out, '"assertion.dataHash.mismatch"'))->toBeTrue()
        ->and($err)->toBe('');
})->group('SPEC-019');

// AC4
test('no manifest: a report with has_manifest false, exit 1', function (): void {
    [$status, $out, $err] = spec019Run(spec019Fixture('fixture-unsigned.png'));

    expect($status)->toBe(1)
        ->and($out)->toBe(spec019Expected('fixture-unsigned.png'))
        ->and(str_contains($out, '"has_manifest": false'))->toBeTrue()
        ->and(spec019State($out))->toBe('Invalid')
        ->and($err)->toBe('');
})->group('SPEC-019');

// AC5
test('not an image: the verifier\'s report, exit 1', function (): void {
    $readme = dirname(__DIR__, 3).'/README.md';
    $stream = fopen($readme, 'rb');
    if ($stream === false) {
        throw new RuntimeException('cannot open README.md');
    }
    $expected = (new Verifier)->verify($stream)->toJson()."\n";

    [$status, $out, $err] = spec019Run($readme);

    expect($status)->toBe(1)
        ->and($out)->toBe($expected)
        ->and(str_contains($out, 'unsupported file type'))->toBeTrue()
        ->and($err)->toBe('');
})->group('SPEC-019');

// AC6
test('a file that cannot be opened: no report, exit 2, PHP\'s reason on stderr', function (): void {
    $missing = spec019Fixture('does-not-exist.png');
    [$status, $out, $err] = spec019Run($missing);

    expect($status)->toBe(2)
        ->and($out)->toBe('')
        ->and(str_starts_with($err, "Error: cannot open {$missing}: "))->toBeTrue($err)
        ->and(str_contains($err, 'No such file or directory'))->toBeTrue($err)
        ->and(substr_count($err, "\n"))->toBe(1)
        ->and(str_ends_with($err, "\n"))->toBeTrue();

    // fopen() on a directory succeeds on macOS and Linux and every read then fails with a notice
    // (measured: "fread(): Read of 8192 bytes failed with errno=21 Is a directory") — the command
    // refuses it before the verifier sees it
    $dir = Corpus::fixtures();
    [$status, $out, $err] = spec019Run($dir);

    expect($status)->toBe(2)
        ->and($out)->toBe('')
        ->and($err)->toBe("Error: cannot open {$dir}: Is a directory\n");
})->group('SPEC-019');

// AC7 — the second departure from c2patool, which ignores a missing settings file (exit 0, untrusted report)
test('settings that cannot be read: no report, exit 2', function (): void {
    $missing = spec019Fixture('trust/does-not-exist.settings.json');
    [$status, $out, $err] = spec019Run(spec019Fixture('fixture-signed.png'), '--settings', $missing);

    expect($status)->toBe(2)
        ->and($out)->toBe('')
        ->and(str_starts_with($err, "Error: cannot read settings {$missing}: "))->toBeTrue($err)
        ->and(str_contains($err, 'No such file or directory'))->toBeTrue($err)
        ->and(str_ends_with($err, "\n"))->toBeTrue();
})->group('SPEC-019');

// AC8
test('settings that are not trust settings: no report, exit 2, SPEC-014\'s message verbatim', function (): void {
    $file = spec019Fixture('fixture-signed.png');

    $readme = dirname(__DIR__, 3).'/README.md';
    [$status, $out, $err] = spec019Run($file, '--settings', $readme);
    expect($status)->toBe(2)
        ->and($out)->toBe('')
        ->and(str_starts_with($err, "Error: settings {$readme}: the trust settings are not valid JSON: "))->toBeTrue($err);

    $unknown = spec019Fixture('trust/unknown-key.settings.json'); // {"foo": 1}
    [$status, $out, $err] = spec019Run($file, '--settings', $unknown);
    expect($status)->toBe(2)
        ->and($out)->toBe('')
        ->and($err)->toBe("Error: settings {$unknown}: unknown top-level key foo in the trust settings (known: trust, verify)\n");
})->group('SPEC-019');

// AC9
test('usage faults: exit 2 with the fault and the usage on stderr; --help: exit 0 with the usage on stdout', function (): void {
    $file = spec019Fixture('fixture-signed.png');
    $usage = 'Usage: c2pa-verify [--settings <path> [--did-document <path>]... [--status-list <url>=<path>]...] [--text] [--ml-dsa] [--] <file>';   // amendment 3: --text; SPEC-092 amendment 3: --ml-dsa; amendment 5: --did-document; amendment 6: --status-list

    foreach ([
        'no arguments' => [],
        'two paths' => [$file, $file],
        '--settings last' => [$file, '--settings'],
        '--bogus' => ['--bogus', $file],
        '-x' => ['-x', $file],
        '--settings twice' => ['--settings', $file, '--settings', $file, $file],
    ] as $case => $arguments) {
        [$status, $out, $err] = spec019Run(...$arguments);
        expect($status)->toBe(2, $case)
            ->and($out)->toBe('', $case)
            ->and(str_starts_with($err, 'Error: '))->toBeTrue("{$case}: {$err}")
            ->and(str_contains($err, $usage))->toBeTrue("{$case}: {$err}");
    }

    foreach ([['--help'], [$file, '--help'], ['--help', '--bogus']] as $arguments) {
        [$status, $out, $err] = spec019Run(...$arguments);
        expect($status)->toBe(0)
            ->and(str_starts_with($out, $usage))->toBeTrue($out)
            ->and($err)->toBe('');
    }

    // "--" ends the options: a file literally named "--settings" (which does not exist)
    [$status, $out, $err] = spec019Run('--', '--settings');
    expect($status)->toBe(2)
        ->and($out)->toBe('')
        ->and(str_starts_with($err, 'Error: cannot open --settings: '))->toBeTrue($err);
})->group('SPEC-019');

// AC10 — the shim, run as a process
test('bin/c2pa-verify is the command: exit 0, 1, 2 and the same bytes', function (): void {
    $bin = dirname(__DIR__, 3).'/bin/c2pa-verify';
    expect(is_file($bin))->toBeTrue("{$bin} exists");

    $run = static function (string ...$arguments) use ($bin): array {
        $process = proc_open([PHP_BINARY, $bin, ...array_values($arguments)], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if ($process === false) {
            throw new RuntimeException('cannot start the process');
        }
        $out = (string) stream_get_contents($pipes[1]);
        $err = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return [proc_close($process), $out, $err];
    };

    [$status, $out, $err] = $run(spec019Fixture('fixture-signed.png'));
    expect($status)->toBe(0)
        ->and($out)->toBe(spec019Expected('fixture-signed.png'))
        ->and($err)->toBe('');

    [$status, $out, $err] = $run(spec019Fixture('binding/pixel-changed.png'), '--settings', spec019Fixture(SPEC019_SETTINGS));
    expect($status)->toBe(1)
        ->and($out)->toBe(spec019Expected('binding/pixel-changed.png', SPEC019_SETTINGS))
        ->and($err)->toBe('');

    $missing = spec019Fixture('does-not-exist.png');
    [$status, $out, $err] = $run($missing);
    expect($status)->toBe(2)
        ->and($out)->toBe('')
        ->and(str_starts_with($err, "Error: cannot open {$missing}: "))->toBeTrue($err);
})->group('SPEC-019');

// AC11 — the drift alarm for the command
test('every corpus file, with and without settings: stdout equals the API, the exit status follows the state, stderr empty', function (): void {
    $files = spec019Corpora();
    expect(count($files))->toBe(22 + 24 + 17 + 7 - 1); // one path named twice (adobe-20220124-C)

    $seen = ['Trusted' => 0, 'Valid' => 0, 'Invalid' => 0];
    foreach ($files as $relative => $name) {
        foreach ([null, SPEC019_SETTINGS] as $settings) {
            $expected = spec019Expected($relative, $settings);
            $arguments = $settings === null ? [spec019Fixture($relative)] : [spec019Fixture($relative), '--settings', spec019Fixture($settings)];
            [$status, $out, $err] = spec019Run(...$arguments);
            $label = $name.($settings === null ? '' : ' (settings)');
            $state = spec019State($out);
            $state = is_string($state) ? $state : 'Invalid';
            // Three places name *now* to the second: an expired signer "checked at now"
            // (SPEC-015), a revocation judged at now (SPEC-030), and an intermediate not
            // valid at now (`ChainCheck`, the Android file). The expectation and the
            // command run one after the other and may straddle a second — seen on CI
            // three times, runs 35714422755, 35838310907 and 50590114000, each on PHP 8.4
            // only while 8.3 and 8.5 passed, which is what a race looks like.
            $mask = static fn (string $text): string => (string) preg_replace(
                ['/expired at \d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z: /', '/the judged time is \d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z/', '/is not valid at \d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z \(valid from/'],
                ['expired at <now>: ', 'the judged time is <now>', 'is not valid at <now> (valid from'],
                $text,
            );
            expect($mask($out))->toBe($mask($expected), $label)
                ->and($status)->toBe(in_array($state, ['Trusted', 'Valid'], true) ? 0 : 1, "{$label}: {$state}")
                ->and($err)->toBe('', $label);
            $seen[$state]++;
        }
    }
    // all three states occur, so the exit-status rule is exercised on every branch
    expect($seen['Trusted'])->toBeGreaterThan(0)
        ->and($seen['Valid'])->toBeGreaterThan(0)
        ->and($seen['Invalid'])->toBeGreaterThan(0);
})->group('SPEC-019');

// AC12
test('nothing but one JSON document on stdout, and no control byte in it', function (): void {
    $variants = [];
    foreach (['jumbf', 'cose', 'binding', 'claim'] as $dir) {
        foreach (glob(spec019Fixture("{$dir}/*.png")) ?: [] as $path) {
            $variants[] = "{$dir}/".basename($path);
        }
    }
    expect(count($variants))->toBeGreaterThan(40);
    // one whose message carries bytes of the file (SPEC-005: a label with a control character, rendered as hex)
    expect(in_array('jumbf/label-control.png', $variants, true))->toBeTrue();

    foreach ($variants as $relative) {
        [$status, $out, $err] = spec019Run(spec019Fixture($relative));
        expect($err)->toBe('', $relative)
            ->and(in_array($status, [0, 1], true))->toBeTrue("{$relative}: {$status}")
            ->and(str_ends_with($out, "\n") && ! str_ends_with($out, "\n\n"))->toBeTrue("{$relative}: exactly one trailing newline")
            ->and(preg_match('/[\x00-\x09\x0B-\x1F\x7F]/', $out))->toBe(0, "{$relative}: a control byte reached stdout");
        $decoded = json_decode($out, true, 512, JSON_THROW_ON_ERROR);
        expect($decoded)->toBeArray($relative);
    }
})->group('SPEC-019');

it('AC13: a file whose assertion holds NaN and Infinity gets its report, exit 1, nothing on stderr (amendment 2, step 247)', function (): void {
    $path = tempnam(sys_get_temp_dir(), 'spec019-');
    assert($path !== false);
    file_put_contents($path, spec247NonFiniteJpeg());
    try {
        [$status, $stdout, $stderr] = spec019Run($path);
    } finally {
        unlink($path);
    }

    expect($status)->toBe(1)
        ->and(spec019State($stdout))->toBe('Invalid')
        ->and($stderr)->toBe('');
})->group('SPEC-019');

/** @return array{int, string, string} exit status, stdout, stderr — the command as the shim makes it, text reader included */
function spec019RunWithText(string ...$arguments): array
{
    $out = fopen('php://memory', 'w+b');
    $err = fopen('php://memory', 'w+b');
    if ($out === false || $err === false) {
        throw new RuntimeException('cannot open php://memory');
    }
    $text = new Verifier(text: new PlainTextManifestStoreExtractor);
    $status = (new Command(new Verifier, $text))->run(array_values($arguments), $out, $err);
    rewind($out);
    rewind($err);

    return [$status, (string) stream_get_contents($out), (string) stream_get_contents($err)];
}

it('AC14: --text reads plain text, and without it a text is unknown (amendment 3, SPEC-060)', function (): void {
    $file = spec019Fixture('fixture-signed.txt');
    $stream = fopen($file, 'rb') ?: throw new RuntimeException('cannot open the fixture');
    $expected = (new Verifier(text: new PlainTextManifestStoreExtractor))->verify($stream)->toJson()."\n";

    [$on, $onOut, $onErr] = spec019RunWithText('--text', $file);
    [$off, $offOut] = spec019RunWithText($file);
    /** @var array<string, mixed> $offReport */
    $offReport = json_decode($offOut, true, 512, JSON_THROW_ON_ERROR);

    expect($on)->toBe(0)
        ->and($onOut)->toBe($expected)
        ->and($onErr)->toBe('')
        ->and(spec019State($onOut))->toBe('Valid')
        ->and($off)->toBe(1)
        ->and($offReport['format'])->toBe('unknown');
})->group('SPEC-019');

it('AC14: --text twice is a usage fault, and a command made without the text reader refuses --text (amendment 3)', function (): void {
    [$twice, , $twiceErr] = spec019RunWithText('--text', '--text', spec019Fixture('fixture-signed.txt'));
    [$without, $withoutOut, $withoutErr] = spec019Run('--text', spec019Fixture('fixture-signed.txt'));

    expect($twice)->toBe(2)
        ->and($twiceErr)->toContain('--text given twice')
        ->and($without)->toBe(2)
        ->and($withoutOut)->toBe('')
        ->and($withoutErr)->toStartWith('Error: --text');
})->group('SPEC-019');

it('AC14: the executable reads plain text with --text (amendment 3)', function (): void {
    $process = proc_open([PHP_BINARY, dirname(__DIR__, 3).'/bin/c2pa-verify', '--text', spec019Fixture('fixture-signed.txt')], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if ($process === false) {
        throw new RuntimeException('cannot start the process');
    }
    $out = (string) stream_get_contents($pipes[1]);
    $err = (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);

    expect(proc_close($process))->toBe(0)
        ->and(spec019State($out))->toBe('Valid')
        ->and($err)->toBe('');
})->group('SPEC-019');

// AC15 (amendment 4)
it('AC15: what the command echoes on stderr reaches the terminal without control characters', function (string ...$arguments): void {
    [$status, $out, $err] = spec019Run(...$arguments);

    expect($status)->toBe(2)
        ->and($out)->toBe('')
        ->and(preg_match('/[\x00-\x09\x0B-\x1F\x7F]|\xC2[\x80-\x9F]|\xE2\x80[\xAA-\xAE]|\xE2\x81[\xA6-\xA9]/', $err))->toBe(0)
        ->and($err)->toContain('\x1B');
})->with([
    '--at' => ['--at', "2026\e[31mRED"],
    'an unknown option' => ["--x\e[2J"],
    'a file that cannot be opened' => ["/nonexistent/\e]0;title\x07x.jpg"],
    'a list that cannot be read' => ['--trust-list', "/nonexistent/\e[31m.pem", spec019Fixture('fixture-signed.jpg')],
    'a settings file that cannot be read' => ['--settings', "/nonexistent/\e[31m.json", spec019Fixture('fixture-signed.jpg')],
])->group('SPEC-019');

it('AC15: bidi overrides and C1 controls are escaped too, and printable text is kept', function (): void {
    [, , $err] = spec019Run("/nonexistent/caf\u{E9}-\u{202E}gpj.exe-\u{9B}31m.jpg");

    expect($err)->toContain('café-')
        ->and($err)->toContain('\u{202E}')
        ->and($err)->toContain('\u{9B}')
        ->and(str_contains($err, "\u{202E}"))->toBeFalse();
})->group('SPEC-019');

// Step 496: amendment 4 promised U+FFFD for bytes that are not UTF-8; mb_scrub() wrote `?`, and no test looked.
it('AC15: bytes that are not UTF-8 are shown as U+FFFD, not as a question mark', function (string ...$arguments): void {
    [$status, , $err] = spec019Run(...$arguments);

    expect($status)->toBe(2)
        ->and(mb_check_encoding($err, 'UTF-8'))->toBeTrue()
        ->and($err)->toContain("caf\u{FFFD}\u{FFFD}x")
        ->and($err)->not->toContain('caf??x');
})->with([
    '--at' => ['--at', "caf\xff\xfex"],
    'an unknown option' => ["--caf\xff\xfex"],
    'a file that cannot be opened' => ["/nonexistent/caf\xff\xfex.jpg"],
])->group('SPEC-019');

it('AC15: the crJSON line for a file without a store reads as text, not as hex', function (): void {
    [, , $err] = spec019Run('--crjson', spec019Fixture('jumbf/not-a-superbox.png'));

    expect($err)->toStartWith('crJSON: no manifest store: general.error: expected a jumb superbox');
})->group('SPEC-019');

// --- SPEC-092 amendment 3: --ml-dsa -------------------------------------------------------------------------------

/** @return array{int, string, string} exit status, stdout, stderr — the command as the shim makes it, all four verifiers */
function spec092RunCli(string ...$arguments): array
{
    $out = fopen('php://memory', 'w+b');
    $err = fopen('php://memory', 'w+b');
    if ($out === false || $err === false) {
        throw new RuntimeException('cannot open php://memory');
    }
    $command = new Command(
        new Verifier,
        new Verifier(text: new PlainTextManifestStoreExtractor),
        new Verifier(mlDsa: true),
        new Verifier(text: new PlainTextManifestStoreExtractor, mlDsa: true),
    );
    $status = $command->run(array_values($arguments), $out, $err);
    rewind($out);
    rewind($err);

    return [$status, (string) stream_get_contents($out), (string) stream_get_contents($err)];
}

it('SPEC-092 amendment 3: --ml-dsa verifies an ML-DSA claim signature; without it the file is Invalid', function (string ...$extra): void {
    $file = spec019Fixture('ml-dsa/mldsa44.png');
    $settings = spec019Fixture('ml-dsa/mldsa44.settings.json');

    [$on, $onOut, $onErr] = spec092RunCli(...[...$extra, '--ml-dsa', '--settings', $settings, $file]);
    [$off, $offOut] = spec092RunCli(...[...$extra, '--settings', $settings, $file]);

    expect($on)->toBe(0)
        ->and(spec019State($onOut))->toBe('Trusted')
        ->and($onErr)->toBe('')
        ->and($off)->toBe(1)
        ->and(spec019State($offOut))->toBe('Invalid');
})->with([
    'alone' => [],
    'with --text' => ['--text'],
])->skip(fn (): bool => ! MlDsa::available(), 'this PHP cannot verify ML-DSA')->group('SPEC-092');

it('SPEC-092 amendment 3: --ml-dsa twice is a usage fault, and a command made without the ML-DSA verifier refuses it', function (): void {
    [$twice, , $twiceErr] = spec092RunCli('--ml-dsa', '--ml-dsa', spec019Fixture('fixture-signed.png'));
    [$without, $withoutOut, $withoutErr] = spec019Run('--ml-dsa', spec019Fixture('fixture-signed.png'));
    [$textOnly, , $textOnlyErr] = spec019RunWithText('--text', '--ml-dsa', spec019Fixture('fixture-signed.png'));

    expect($twice)->toBe(2)
        ->and($twiceErr)->toContain('--ml-dsa given twice')
        ->and($without)->toBe(2)
        ->and($withoutOut)->toBe('')
        ->and($withoutErr)->toStartWith('Error: --ml-dsa')
        ->and($textOnly)->toBe(2)
        ->and($textOnlyErr)->toStartWith('Error: --ml-dsa');
})->group('SPEC-092');

it('SPEC-092 amendment 3: --help names --ml-dsa as C2PA 2.5, not measured against c2patool', function (): void {
    expect(Command::USAGE)->toContain('--ml-dsa')
        ->and(Command::USAGE)->toContain('not measured against c2patool');
})->group('SPEC-092');

it('SPEC-092 amendment 3: the executable verifies ML-DSA with --ml-dsa', function (): void {
    $process = proc_open([PHP_BINARY, dirname(__DIR__, 3).'/bin/c2pa-verify', '--ml-dsa', '--settings', spec019Fixture('ml-dsa/mldsa44.settings.json'), spec019Fixture('ml-dsa/mldsa44.png')], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if ($process === false) {
        throw new RuntimeException('cannot start the process');
    }
    $out = (string) stream_get_contents($pipes[1]);
    $err = (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);

    expect(proc_close($process))->toBe(0)
        ->and(spec019State($out))->toBe('Trusted')
        ->and($err)->toBe('');
})->skip(fn (): bool => ! MlDsa::available(), 'this PHP cannot verify ML-DSA')->group('SPEC-092');
