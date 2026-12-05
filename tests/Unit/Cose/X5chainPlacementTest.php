<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cose\CoseException;
use Provemark\C2paVerifier\Cose\CoseSign1;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\VerificationReport;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-047: where the certificate chain may be. Fixtures from bin/make-chain-constraint-variants.php
 * (step 164) under tests/Fixtures/chain-constraints/, verified with their throw-away root; both
 * c2patool versions' answers under tests/Fixtures/c2patool/chain-constraints/.
 */

function spec047Verify(string $name): VerificationReport
{
    return spec020Verify("chain-constraints/{$name}.png", 'chain-constraints/root.settings.json');
}

/** @return list<string> the explanations of the report's signingCredential.invalid statuses */
function spec047Invalid(VerificationReport $report): array
{
    return array_values(array_map(static fn (ValidationStatus $s): string => $s->explanation, array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => $s->code->value === 'signingCredential.invalid')));
}

/** The oracle's first line, when c2patool refused the file without a report. */
function spec047Refusal(string $name, string $version): string
{
    $path = dirname(__DIR__, 2)."/Fixtures/c2patool/chain-constraints/{$name}--{$version}.error.txt";

    return is_file($path) ? trim((string) file_get_contents($path)) : '';
}

it('AC1: label 33 in the unprotected header is not a chain', function (): void {
    foreach (['0.28.0', '0.27.22'] as $version) {
        expect(spec047Refusal('x5chain-unprotected', $version))->toBe('Error: could not find signing certificate chain in COSE signature', $version);
    }
    $report = spec047Verify('x5chain-unprotected');
    expect($report->result->state->value)->toBe('Invalid')
        ->and(implode(' | ', spec047Invalid($report)))->toContain('no x5chain');
})->group('SPEC-047');

it('AC2: a chain in both headers is refused', function (): void {
    foreach (['0.28.0', '0.27.22'] as $version) {
        expect(spec047Refusal('x5chain-both', $version))->toBe('Error: COSE verifier failure', $version);
    }
    $report = spec047Verify('x5chain-both');
    expect($report->result->state->value)->toBe('Invalid')
        ->and(implode(' | ', spec047Invalid($report)))->toContain('both');
})->group('SPEC-047');

it('AC3: an unprotected chain in a v2 claim is refused', function (): void {
    foreach (['x5chain-text-unprotected', 'x5chain-text-swapped'] as $name) {
        // the recorded difference: both c2patool versions call it Trusted
        expect(spec020Oracle("chain-constraints/{$name}--0.28.0.json")['validation_state'])->toBe('Trusted', $name)
            ->and(spec020Oracle("chain-constraints/{$name}--0.27.22.json")['validation_state'])->toBe('Trusted', $name);
        $report = spec047Verify($name);
        expect($report->result->state->value)->toBe('Invalid', $name)
            ->and(implode(' | ', spec047Invalid($report)))->toContain('protected header')
            ->and(str_contains($report->toJson(), 'Adobe Inc'))->toBeFalse();
    }
})->group('SPEC-047');

it('AC4: a v1 claim keeps the older form', function (): void {
    // a guard, green before and after: the 2022 Adobe file carries its chain unprotected under "x5chain"
    $report = spec020Verify('public-testfiles/adobe-20220124-C.jpg');
    expect($report->result->state->value)->toBe(spec020Oracle('adobe-20220124-C.json')['validation_state'])
        ->and(spec047Invalid($report))->toBe([])
        ->and($report->signatureInfo)->not->toBeNull();
})->group('SPEC-047');

it('AC5: nothing else moves', function (): void {
    // a guard: the protected chain of the plain probe stays Trusted
    expect(spec047Verify('plain')->result->state->value)->toBe('Trusted');
})->group('SPEC-047');

it('AC6: a chain under label 33 in both headers is refused, as C2PA 2.4 §14.5 says; c2patool accepts it (amendment 2)', function (): void {
    $stream = fopen(Corpus::fixtures().'/manifest-probes/x5chain-unprotected-too.png', 'rb');
    if ($stream === false) {
        throw new RuntimeException('cannot open the probe');
    }
    $report = (new Verifier)->verify($stream, TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures().'/manifest-probes/throw-away-root.settings.json')));
    $invalid = array_values(array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => $s->code->value === 'signingCredential.invalid'));

    expect($report->result->state->value)->toBe('Invalid')
        ->and($invalid)->not->toBe([]);
    foreach ($invalid as $status) {
        // the same reason wherever the COSE is read, as for x5chain-both (AC2)
        expect($status->explanation)->toContain('both the protected and the unprotected header');
    }
    $oracle = json_decode((string) file_get_contents(Corpus::fixtures().'/c2patool/manifest-probes/x5chain-unprotected-too--0.28.1.json'), true);
    expect(is_array($oracle) ? $oracle['validation_state'] ?? null : null)->toBe('Trusted');
})->group('SPEC-047');

/*
 * Amendment 3 (C2PA 2.5 §13.2, §13.5; decision S2, form (b)): label 33 and "x5chain" holding the same
 * chain are one credential, label 33 used; different chains under the two labels are two credentials;
 * the same label in both buckets, and an unsigned 33 beside a protected "x5chain", stay refused. Shapes
 * a file cannot carry without a new signature are built here as COSE_Sign1 bytes and read by
 * CoseSign1::fromBytes(), which looks for the chain before anything is verified.
 */

/** A CBOR head: major type and argument, shortest form. */
function spec047a3Head(int $major, int $argument): string
{
    return match (true) {
        $argument < 24 => pack('C', ($major << 5) | $argument),
        $argument < 0x100 => pack('CC', ($major << 5) | 24, $argument),
        $argument < 0x10000 => pack('Cn', ($major << 5) | 25, $argument),
        default => pack('CN', ($major << 5) | 26, $argument),
    };
}

function spec047a3Bytes(string $bytes): string
{
    return spec047a3Head(2, strlen($bytes)).$bytes;
}

/** The DER of one of the probe hierarchy's PEM files, as a one-element x5chain array. */
function spec047a3Chain(string $pem): string
{
    $text = (string) file_get_contents(Corpus::fixtures()."/chain-constraints/{$pem}.pem");
    $der = base64_decode(preg_replace('/-----[^-]+-----|\s/', '', $text) ?? '', true);
    assert(is_string($der));

    return "\x81".spec047a3Bytes($der);
}

/**
 * A COSE_Sign1_Tagged with alg ES256 and these chain entries; each entry [bucket, label, x5chain CBOR].
 *
 * @param  list<array{0: 'protected'|'unprotected', 1: int|string, 2: string}>  $entries
 */
function spec047a3Cose(array $entries): string
{
    // per bucket: the number of entries and their encoded key-value bytes
    $maps = ['protected' => [1, "\x01\x26"], 'unprotected' => [0, '']];
    foreach ($entries as [$bucket, $label, $chain]) {
        $key = is_int($label) ? spec047a3Head(0, $label) : spec047a3Head(3, strlen($label)).$label;
        $maps[$bucket] = [$maps[$bucket][0] + 1, $maps[$bucket][1].$key.$chain];
    }

    return "\xd2\x84".spec047a3Bytes(spec047a3Head(5, $maps['protected'][0]).$maps['protected'][1]).spec047a3Head(5, $maps['unprotected'][0]).$maps['unprotected'][1]."\xf6".spec047a3Bytes(str_repeat("\x01", 64));
}

/** The chain's leaf DER, or the refusal's message. */
function spec047a3Read(string $cose): string
{
    try {
        return CoseSign1::fromBytes($cose)->chain[0]->bytes;
    } catch (CoseException $e) {
        return 'refused: '.$e->status->value.': '.$e->getMessage();
    }
}

it('AC7: the same chain under both labels is one credential (amendment 3)', function (): void {
    $report = spec047Verify('x5chain-same-unprotected');
    $plain = spec047Verify('plain');
    $codes = static fn (VerificationReport $r): array => array_map(static fn (ValidationStatus $s): string => $s->code->value.' '.$s->url, $r->result->statuses);
    expect(spec020Oracle('chain-constraints/x5chain-same-unprotected--0.29.0.json')['validation_state'])->toBe('Trusted')
        ->and($report->result->state->value)->toBe('Trusted')
        ->and($codes($report))->toBe($codes($plain))
        ->and($report->signatureInfo)->toBe($plain->signatureInfo);

    // both labels in the protected header, the same chain: label 33 is read
    $same = spec047a3Read(spec047a3Cose([['protected', 33, spec047a3Chain('plain')], ['protected', 'x5chain', spec047a3Chain('plain')]]));
    expect($same)->not->toStartWith('refused');
})->group('SPEC-047');

it('AC8: a different chain under the other label stays refused (amendment 3)', function (): void {
    // x5chain-both: label 33 protected, another certificate under "x5chain" unprotected; c2patool 0.29.0 trusts it
    expect(spec020Oracle('chain-constraints/x5chain-both--0.29.0.json')['validation_state'])->toBe('Trusted');
    $report = spec047Verify('x5chain-both');
    expect($report->result->state->value)->toBe('Invalid')
        ->and(implode(' | ', spec047Invalid($report)))->toContain('different');

    // both labels in the protected header, different chains: two credentials
    $different = spec047a3Read(spec047a3Cose([['protected', 33, spec047a3Chain('plain')], ['protected', 'x5chain', spec047a3Chain('root')]]));
    expect($different)->toStartWith('refused: signingCredential.invalid')
        ->and($different)->toContain('different');
})->group('SPEC-047');

it('AC9: the same label in both buckets stays refused (amendment 3)', function (): void {
    $same33 = spec047a3Read(spec047a3Cose([['protected', 33, spec047a3Chain('plain')], ['unprotected', 33, spec047a3Chain('plain')]]));
    $sameText = spec047a3Read(spec047a3Cose([['protected', 'x5chain', spec047a3Chain('plain')], ['unprotected', 'x5chain', spec047a3Chain('plain')]]));
    expect($same33)->toStartWith('refused: signingCredential.invalid')
        ->and($sameText)->toStartWith('refused: signingCredential.invalid');
})->group('SPEC-047');

it('AC10: an unsigned 33 never wins (amendment 3)', function (string $other): void {
    $read = spec047a3Read(spec047a3Cose([['protected', 'x5chain', spec047a3Chain('plain')], ['unprotected', 33, spec047a3Chain($other)]]));
    expect($read)->toStartWith('refused: signingCredential.invalid');
})->with(['the same chain' => 'plain', 'another chain' => 'root'])->group('SPEC-047');
