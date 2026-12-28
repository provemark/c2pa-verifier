<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cli\Command;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-019 amendment 7 (step 673): every file the caller names to the command is read with a bound. A device such as
 * /dev/zero has no size to check first; read whole, it exhausted PHP's memory and ended the command with a fatal
 * error (exit 255, measured before the fix with memory_limit 128M), for --settings, --trust-list, --did-document and
 * --status-list alike. Now each is a usage or read error, exit 2, naming the bound.
 */

/** @return array{0: int, 1: string} the exit code and stderr */
function spec019BoundedRun(string ...$arguments): array
{
    $out = fopen('php://memory', 'w+b');
    $err = fopen('php://memory', 'w+b');
    if ($out === false || $err === false) {
        throw new RuntimeException('cannot open php://memory');
    }
    $status = (new Command(new Verifier))->run(array_values($arguments), $out, $err);
    rewind($err);

    return [$status, (string) stream_get_contents($err)];
}

it('AC9 (amendment 7): a device named for a file the command reads is refused at its bound', function (array $options, string $named): void {
    $arguments = array_values(array_filter($options, is_string(...)));
    [$status, $err] = spec019BoundedRun(...[...$arguments, Corpus::fixtures().'/ica/ica-ed25519.png']);

    expect($status)->toBe(2)
        ->and($err)->toContain($named)
        ->and($err)->toContain('bytes this command reads');
})->with(static fn (): array => [
    'settings' => [['--settings', '/dev/zero'], 'over the 16777216 bytes'],
    'trust list' => [['--trust-list', '/dev/zero'], 'over the 16777216 bytes'],
    'DID document' => [['--settings', Corpus::fixtures().'/ica/ica-listed.settings.json', '--did-document', '/dev/zero'], 'over the 65536 bytes'],
    'status list' => [['--settings', Corpus::fixtures().'/ica/ica-listed.settings.json', '--status-list', 'https://example.org/status/1=/dev/zero'], 'over the 1048576 bytes'],
])->skip(! is_readable('/dev/zero'), 'no /dev/zero on this system')->group('SPEC-019');

it('AC9 (amendment 7): a file within the bound is read as before (the control)', function (): void {
    [$status] = spec019BoundedRun('--settings', Corpus::fixtures().'/ica/ica-listed.settings.json', Corpus::fixtures().'/ica/ica-ed25519.png');

    expect($status)->toBe(0);
})->group('SPEC-019');
