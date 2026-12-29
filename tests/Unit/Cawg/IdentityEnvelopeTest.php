<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cawg\CawgException;
use Provemark\C2paVerifier\Cawg\IdentityAssertion;
use Provemark\C2paVerifier\Cawg\IdentityEnvelopeCheck;
use Provemark\C2paVerifier\Cbor\CborBytes;
use Provemark\C2paVerifier\Manifest\HashedUri;
use Provemark\C2paVerifier\Manifest\Manifest;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Verifier\VerificationReport;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-095 AC7 and amendment 1: the envelope of a CAWG identity assertion (CAWG Identity Assertion 1.2 §5.1,
 * §5.1.1, §5.2, §6.2, §7.1), checked whatever the sig_type, its codes beside today's general.error. The files are
 * c2pa-rs's (tests/Fixtures/cawg-identity/, step 620); c2patool 0.29.1's answers are under
 * tests/Fixtures/c2patool/cawg-identity/.
 */

const SPEC095_ENVELOPE = 'cawg-identity/validation_method/';
const SPEC095_SUCCESS = 'cawg-identity/claim_aggregation/ica_validation/success.jpg';

function spec095EnvelopeReport(string $relative): VerificationReport
{
    $stream = fopen(Corpus::fixtures().'/'.$relative, 'rb');
    assert($stream !== false);

    return (new Verifier)->verify($stream);
}

/**
 * The cawg.identity.* codes of a report, sorted, once each.
 *
 * @return list<string>
 */
function spec095EnvelopeCodes(VerificationReport $report): array
{
    $codes = array_values(array_unique(array_filter(
        array_map(static fn (ValidationStatus $s): string => $s->code->value, $report->result->statuses),
        // the envelope's codes; the outcome (trusted, well-formed) is SPEC-096's, since step 646
        static fn (string $code): bool => str_starts_with($code, 'cawg.identity.') && ! in_array($code, ['cawg.identity.trusted', 'cawg.identity.well-formed'], true),
    )));
    sort($codes);

    return $codes;
}

/**
 * The cawg.identity.* failure codes c2patool 0.29.1 gave for a file, sorted, once each.
 *
 * @return list<string>
 */
function spec095EnvelopeOracle(string $relative): array
{
    $json = (string) file_get_contents(Corpus::fixtures().'/c2patool/'.substr($relative, 0, -4).'--0.29.1.json');
    $oracle = json_decode($json, true, 64, JSON_THROW_ON_ERROR);
    assert(is_array($oracle));
    $results = $oracle['validation_results'] ?? null;
    $active = is_array($results) ? ($results['activeManifest'] ?? null) : null;
    $failures = is_array($active) ? ($active['failure'] ?? []) : [];
    $codes = [];
    foreach (is_array($failures) ? $failures : [] as $entry) {
        $code = is_array($entry) ? ($entry['code'] ?? null) : null;
        if (is_string($code) && str_starts_with($code, 'cawg.identity.')) {
            $codes[] = $code;
        }
    }
    $codes = array_values(array_unique($codes));
    sort($codes);

    return $codes;
}

/**
 * A well-formed identity assertion, as decoded, referencing $references (by default a data hash of 32 bytes of 01).
 *
 * @param  list<array<string, mixed>>|null  $references
 * @return array{signer_payload: array{referenced_assertions: list<array<string, mixed>>, sig_type: string, role?: list<string>}, signature: CborBytes, pad1: CborBytes, pad2?: CborBytes, other_stuff?: string}
 */
function spec095EnvelopeData(?array $references = null): array
{
    return [
        'signer_payload' => [
            'referenced_assertions' => $references ?? [['url' => 'self#jumbf=c2pa.assertions/c2pa.hash.data', 'hash' => new CborBytes(str_repeat("\x01", 32))]],
            'sig_type' => 'cawg.identity_claims_aggregation',
        ],
        'signature' => new CborBytes('sig'),
        'pad1' => new CborBytes("\0\0\0"),
    ];
}

/** The hash success.jpg's claim records for one of its assertions. */
function spec095EnvelopeClaimHash(string $url): CborBytes
{
    foreach (spec095EnvelopeManifest(SPEC095_SUCCESS)->claim->createdAssertions as $uri) {
        if ($uri->url === $url) {
            return $uri->hash;
        }
    }

    throw new RuntimeException("success.jpg's claim has no {$url}");
}

/** $manifest with the claim's entry for $url given $alg (absent when null), everything else as it is. */
function spec095EnvelopeWithAlg(Manifest $manifest, string $url, ?string $alg): Manifest
{
    $claim = new ReflectionClass($manifest->claim);
    $copy = $claim->newInstanceWithoutConstructor();
    foreach ($claim->getProperties() as $property) {
        $value = $property->getValue($manifest->claim);
        if ($property->getName() === 'createdAssertions' && is_array($value)) {
            $value = array_map(static fn (mixed $uri): mixed => $uri instanceof HashedUri && $uri->url === $url ? new HashedUri($uri->url, $uri->hash, $alg) : $uri, $value);
        }
        $property->setValue($copy, $value);
    }
    $class = new ReflectionClass($manifest);
    $twin = $class->newInstanceWithoutConstructor();
    foreach ($class->getProperties() as $property) {
        $property->setValue($twin, $property->getName() === 'claim' ? $copy : $property->getValue($manifest));
    }

    return $twin;
}

function spec095EnvelopeManifest(string $relative): Manifest
{
    $store = Corpus::manifestStore($relative) ?? throw new RuntimeException("no store in {$relative}");

    return $store->active;
}

/**
 * The envelope check on the active manifest of $relative with $data in place of its identity assertion.
 *
 * @return list<string>
 */
function spec095EnvelopeOn(string $relative, mixed $data): array
{
    $codes = array_map(static fn (ValidationStatus $s): string => $s->code->value, (new IdentityEnvelopeCheck)->check(spec095EnvelopeManifest($relative), 'cawg.identity', $data));
    sort($codes);

    return $codes;
}

// ---------------------------------------------------------------------------
// AC7 on c2pa-rs's files

it('AC7: each envelope failure in c2pa-rs\'s files is named as c2patool 0.29.1 names it', function (string $file, string $code): void {
    $report = spec095EnvelopeReport(SPEC095_ENVELOPE.$file);
    $codes = spec095EnvelopeCodes($report);

    expect($codes)->toBe([$code])
        ->and($codes)->toBe(spec095EnvelopeOracle(SPEC095_ENVELOPE.$file));
})->with([
    'no hard binding' => ['no_hard_binding.jpg', 'cawg.identity.hard_binding_missing'],
    'a reference twice' => ['duplicate_assertion_reference.jpg', 'cawg.identity.assertion.duplicate'],
    'a reference not in the claim' => ['extra_assertion_claim_v1.jpg', 'cawg.identity.assertion.mismatch'],
    'a byte in pad1' => ['pad1_invalid.jpg', 'cawg.identity.pad.invalid'],
    'a byte in pad2' => ['pad2_invalid.jpg', 'cawg.identity.pad.invalid'],
])->group('SPEC-095');

it('AC7: a map that is not the identity assertion is cbor.invalid (amendment 1, (e))', function (): void {
    expect(spec095EnvelopeCodes(spec095EnvelopeReport(SPEC095_ENVELOPE.'malformed_cbor.jpg')))->toBe(['cawg.identity.cbor.invalid']);
})->group('SPEC-095');

it('AC7: a sound envelope, and one with a key of its own, raise nothing', function (string $relative): void {
    expect(spec095EnvelopeCodes(spec095EnvelopeReport($relative)))->toBe([])
        ->and(spec095EnvelopeOracle($relative))->toBe([]);
})->with([SPEC095_SUCCESS, SPEC095_ENVELOPE.'extra_field.jpg'])->group('SPEC-095');

it('AC7: the codes sit on the identity assertion, and the file is Invalid (amendment 1; the refusal beside them until SPEC-096, step 646)', function (): void {
    $report = spec095EnvelopeReport(SPEC095_ENVELOPE.'pad1_invalid.jpg');
    $url = sprintf('self#jumbf=/c2pa/%s/c2pa.assertions/cawg.identity', spec095EnvelopeManifest(SPEC095_ENVELOPE.'pad1_invalid.jpg')->label);
    $at = array_map(static fn (ValidationStatus $s): string => "{$s->code->value} {$s->url}", $report->result->statuses);

    expect($at)->toContain("cawg.identity.pad.invalid {$url}")
        ->and($at)->not->toContain("general.error {$url}")
        ->and($report->result->state->value)->toBe('Invalid');
})->group('SPEC-095');

// ---------------------------------------------------------------------------
// AC7 on the check itself, with the real claims of c2pa-rs's files

it('AC7: a reference whose hash differs from the claim\'s is a mismatch', function (): void {
    $data = spec095EnvelopeData();

    expect(spec095EnvelopeOn(SPEC095_SUCCESS, $data))->toBe(['cawg.identity.assertion.mismatch']);
})->group('SPEC-095');

it('AC7: the claim\'s own hash matches, written relative or absolute', function (): void {
    $label = spec095EnvelopeManifest(SPEC095_SUCCESS)->label;
    $hash = spec095EnvelopeClaimHash('self#jumbf=c2pa.assertions/c2pa.hash.data');

    expect(spec095EnvelopeOn(SPEC095_SUCCESS, spec095EnvelopeData([['url' => 'self#jumbf=c2pa.assertions/c2pa.hash.data', 'hash' => $hash]])))->toBe([])
        ->and(spec095EnvelopeOn(SPEC095_SUCCESS, spec095EnvelopeData([['url' => "self#jumbf=/c2pa/{$label}/c2pa.assertions/c2pa.hash.data", 'hash' => $hash]])))->toBe([])
        ->and(spec095EnvelopeOn(SPEC095_SUCCESS, spec095EnvelopeManifest(SPEC095_SUCCESS)->assertions['cawg.identity']->data))->toBe([]);
})->group('SPEC-095');

it('AC7 (amendment 18): an alg not as the claim writes it is a mismatch, its url and hash matching (CAWG 1.4 §5.1.1)', function (?string $claimAlg, ?string $referenceAlg): void {
    $url = 'self#jumbf=c2pa.assertions/c2pa.hash.data';
    $manifest = spec095EnvelopeManifest(SPEC095_SUCCESS);
    $reference = ['url' => $url, 'hash' => spec095EnvelopeClaimHash($url)];
    if ($referenceAlg !== null) {
        $reference['alg'] = $referenceAlg;
    }
    $claimed = spec095EnvelopeWithAlg($manifest, $url, $claimAlg);
    $statuses = (new IdentityEnvelopeCheck)->check($claimed, 'cawg.identity', spec095EnvelopeData([$reference]));

    expect(array_map(static fn (ValidationStatus $s): string => $s->code->value, $statuses))->toBe(['cawg.identity.assertion.mismatch'])
        ->and($statuses[0]->explanation)->toContain('alg');
})->with([
    'alg in the reference only, the claim\'s own algorithm' => [null, 'sha256'],
    'alg in the claim only' => ['sha256', null],
    'two different algs' => ['sha256', 'sha384'],
])->group('SPEC-095');

it('AC7 (amendment 18): an alg the same on both sides, or absent on both, matches', function (?string $alg): void {
    $url = 'self#jumbf=c2pa.assertions/c2pa.hash.data';
    $reference = ['url' => $url, 'hash' => spec095EnvelopeClaimHash($url)];
    if ($alg !== null) {
        $reference['alg'] = $alg;
    }
    $claimed = spec095EnvelopeWithAlg(spec095EnvelopeManifest(SPEC095_SUCCESS), $url, $alg);

    expect((new IdentityEnvelopeCheck)->check($claimed, 'cawg.identity', spec095EnvelopeData([$reference])))->toBe([]);
})->with(['both sha256' => ['sha256'], 'both absent' => [null]])->group('SPEC-095');

it('AC7: the same assertion written relative and absolute is a duplicate', function (): void {
    $label = spec095EnvelopeManifest(SPEC095_SUCCESS)->label;
    $hash = spec095EnvelopeClaimHash('self#jumbf=c2pa.assertions/c2pa.hash.data');

    expect(spec095EnvelopeOn(SPEC095_SUCCESS, spec095EnvelopeData([
        ['url' => 'self#jumbf=c2pa.assertions/c2pa.hash.data', 'hash' => $hash],
        ['url' => "self#jumbf=/c2pa/{$label}/c2pa.assertions/c2pa.hash.data", 'hash' => $hash],
    ])))->toBe(['cawg.identity.assertion.duplicate']);
})->group('SPEC-095');

it('AC7: no reference at all misses the hard binding, as c2pa-rs names it on purpose (amendment 12); a non-binding reference alone does too', function (): void {
    $other = ['url' => 'self#jumbf=c2pa.assertions/org.test.assertion', 'hash' => spec095EnvelopeClaimHash('self#jumbf=c2pa.assertions/org.test.assertion')];

    expect(spec095EnvelopeOn(SPEC095_SUCCESS, spec095EnvelopeData([])))->toBe(['cawg.identity.hard_binding_missing'])
        ->and(spec095EnvelopeOn(SPEC095_SUCCESS, spec095EnvelopeData([$other])))->toBe(['cawg.identity.hard_binding_missing']);
})->group('SPEC-095');

it('AC7: every failure is reported, each code once', function (): void {
    $wrong = ['url' => 'self#jumbf=c2pa.assertions/org.test.assertion', 'hash' => new CborBytes(str_repeat("\x02", 32))];
    $data = spec095EnvelopeData([$wrong, $wrong]);
    $data['pad1'] = new CborBytes("\0\x01");
    $data['pad2'] = new CborBytes("\x01");

    expect(spec095EnvelopeOn(SPEC095_SUCCESS, $data))->toBe([
        'cawg.identity.assertion.duplicate',
        'cawg.identity.assertion.mismatch',
        'cawg.identity.hard_binding_missing',
        'cawg.identity.pad.invalid',
    ]);
})->group('SPEC-095');

it('AC7: a shape that is not the map stops the check at cbor.invalid', function (): void {
    expect(spec095EnvelopeOn(SPEC095_SUCCESS, ['signature' => new CborBytes('')]))->toBe(['cawg.identity.cbor.invalid']);
})->group('SPEC-095');

// ---------------------------------------------------------------------------
// AC7 (e): the shape, amendment 1

it('AC7: the shape of §5.2 is read, and a key of its own is ignored', function (): void {
    $data = spec095EnvelopeData([
        ['url' => 'self#jumbf=c2pa.assertions/c2pa.hash.data', 'hash' => new CborBytes('h')],
        ['url' => 'self#jumbf=c2pa.assertions/x', 'hash' => new CborBytes('h'), 'alg' => 'sha256'],
    ]);
    $data['other_stuff'] = 'ignored';
    $data['pad2'] = new CborBytes("\0");
    $data['signer_payload']['role'] = ['cawg.creator'];
    $assertion = IdentityAssertion::fromData($data);

    expect($assertion->sigType)->toBe('cawg.identity_claims_aggregation')
        ->and($assertion->roles)->toBe(['cawg.creator'])
        ->and(count($assertion->referencedAssertions))->toBe(2)
        ->and($assertion->referencedAssertions[1]->alg)->toBe('sha256')
        ->and($assertion->referencedAssertions[0]->alg)->toBeNull()
        ->and($assertion->signature)->toBe('sig')
        ->and($assertion->pad1)->toBe("\0\0\0")
        ->and($assertion->pad2)->toBe("\0")
        ->and(IdentityAssertion::fromData(spec095EnvelopeData())->pad2)->toBeNull()
        ->and(IdentityAssertion::fromData(spec095EnvelopeData())->roles)->toBe([]);
})->group('SPEC-095');

it('AC7: anything else is not the identity assertion (cbor.invalid)', function (Closure $break): void {
    $data = $break(spec095EnvelopeData());

    expect(static fn () => IdentityAssertion::fromData($data))->toThrow(CawgException::class);
})->with([
    'not a map' => [static fn (array $d): mixed => 'text'],
    'a list' => [static fn (array $d): mixed => [1, 2]],
    'no signer_payload' => [static function (array $d): array {
        unset($d['signer_payload']);

        return $d;
    }],
    'signer_payload not a map' => [static function (array $d): array {
        $d['signer_payload'] = 'x';

        return $d;
    }],
    'no referenced_assertions' => [static function (array $d): array {
        assert(is_array($d['signer_payload']));
        unset($d['signer_payload']['referenced_assertions']);

        return $d;
    }],
    'referenced_assertions a map' => [static function (array $d): array {
        assert(is_array($d['signer_payload']));
        $d['signer_payload']['referenced_assertions'] = ['a' => 1];

        return $d;
    }],
    'a reference without url' => [static function (array $d): array {
        assert(is_array($d['signer_payload']));
        $d['signer_payload']['referenced_assertions'] = [['hash' => new CborBytes('h')]];

        return $d;
    }],
    'a reference with a hash as text' => [static function (array $d): array {
        assert(is_array($d['signer_payload']));
        $d['signer_payload']['referenced_assertions'] = [['url' => 'u', 'hash' => 'h']];

        return $d;
    }],
    'a reference with an alg not text' => [static function (array $d): array {
        assert(is_array($d['signer_payload']));
        $d['signer_payload']['referenced_assertions'] = [['url' => 'u', 'hash' => new CborBytes('h'), 'alg' => 1]];

        return $d;
    }],
    'no sig_type' => [static function (array $d): array {
        assert(is_array($d['signer_payload']));
        unset($d['signer_payload']['sig_type']);

        return $d;
    }],
    'a sig_type not text' => [static function (array $d): array {
        assert(is_array($d['signer_payload']));
        $d['signer_payload']['sig_type'] = new CborBytes('x');

        return $d;
    }],
    'a role not a list' => [static function (array $d): array {
        assert(is_array($d['signer_payload']));
        $d['signer_payload']['role'] = 'cawg.creator';

        return $d;
    }],
    'a role not text' => [static function (array $d): array {
        assert(is_array($d['signer_payload']));
        $d['signer_payload']['role'] = [1];

        return $d;
    }],
    'no signature' => [static function (array $d): array {
        unset($d['signature']);

        return $d;
    }],
    'a signature as text' => [static function (array $d): array {
        $d['signature'] = 'sig';

        return $d;
    }],
    'no pad1' => [static function (array $d): array {
        unset($d['pad1']);

        return $d;
    }],
    'a pad1 as text' => [static function (array $d): array {
        $d['pad1'] = '';

        return $d;
    }],
    'a pad2 as text' => [static function (array $d): array {
        $d['pad2'] = '';

        return $d;
    }],
])->group('SPEC-095');

it('AC7 (amendment 12): a minimum of the CDDL of §5.2 broken is not the identity assertion (cbor.invalid)', function (Closure $break): void {
    $data = $break(spec095EnvelopeData());

    expect(static fn () => IdentityAssertion::fromData($data))->toThrow(CawgException::class)
        ->and(spec095EnvelopeOn(SPEC095_SUCCESS, $data))->toBe(['cawg.identity.cbor.invalid']);
})->with([
    'sig_type empty (.size (1..))' => [static function (array $d): array {
        assert(is_array($d['signer_payload']));
        $d['signer_payload']['sig_type'] = '';

        return $d;
    }],
    'role empty ([1* …])' => [static function (array $d): array {
        assert(is_array($d['signer_payload']));
        $d['signer_payload']['role'] = [];

        return $d;
    }],
    'role null' => [static function (array $d): array {
        assert(is_array($d['signer_payload']));
        $d['signer_payload']['role'] = null;

        return $d;
    }],
    'a role empty (.size (1..))' => [static function (array $d): array {
        assert(is_array($d['signer_payload']));
        $d['signer_payload']['role'] = ['cawg.creator', ''];

        return $d;
    }],
    'pad2 null (bstr)' => [static function (array $d): array {
        $d['pad2'] = null;

        return $d;
    }],
])->group('SPEC-095');

it('AC7 (amendments 12 and 42): a role of one character and no role at all are the shape; an empty one is not', function (): void {
    $one = spec095EnvelopeData();
    $one['signer_payload']['role'] = ['a.b'];
    $short = spec095EnvelopeData();
    $short['signer_payload']['role'] = ['x'];
    $empty = spec095EnvelopeData();
    $empty['signer_payload']['role'] = [''];

    expect(IdentityAssertion::fromData($one)->roles)->toBe(['a.b'])
        ->and(IdentityAssertion::fromData($short)->roles)->toBe(['x'])
        ->and(IdentityAssertion::fromData(spec095EnvelopeData())->roles)->toBe([])
        ->and(static fn () => IdentityAssertion::fromData($empty))->toThrow(CawgException::class, 'one byte at least');
})->group('SPEC-095');

it('AC7 (amendment 31): a URL from the file is shown printable in every explanation, bounded', function (): void {
    $hostile = "self#jumbf=c2pa.assertions/\x1b[31mred\x07".str_repeat('a', 400);
    $data = spec095EnvelopeData([
        ['url' => $hostile, 'hash' => new CborBytes(str_repeat("\x01", 32))],
        ['url' => $hostile, 'hash' => new CborBytes(str_repeat("\x01", 32))],
        ['url' => "self#jumbf=c2pa.assertions/c2pa.hash.\x1bboxes", 'hash' => new CborBytes(str_repeat("\x01", 32))],
    ]);
    $statuses = (new IdentityEnvelopeCheck)->check(spec095EnvelopeManifest(SPEC095_SUCCESS), 'cawg.identity', $data);
    $text = implode("\n", array_map(static fn (ValidationStatus $s): string => (string) $s->explanation, $statuses));

    expect($statuses)->not->toBe([])
        ->and(preg_match('/[^\x20-\x7E\n]/', str_replace(['…', '§'], '', $text)))->toBe(0)   // our own § and … aside
        ->and($text)->toContain('?[31mred?')
        ->and(strlen($text))->toBeLessThan(2400);
})->group('SPEC-095');
