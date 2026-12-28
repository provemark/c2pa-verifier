<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cawg\IcaCredentialCheck;
use Provemark\C2paVerifier\Cbor\CborBytes;
use Provemark\C2paVerifier\Cbor\CborTag;
use Provemark\C2paVerifier\Report\StatusCode;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\IdentityReport;
use Provemark\C2paVerifier\Verifier\IdentityReports;
use Provemark\C2paVerifier\Verifier\SignatureInfo;
use Provemark\C2paVerifier\Verifier\VerificationReport;
use Provemark\C2paVerifier\Verifier\VerifiedIdentity;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-097 (step 661): the content of a CAWG identity assertion in the JSON report, as c2patool 0.29.1 shows it.
 * AC1, AC3 and AC4 for the identity claims aggregation credential: its data is the verifiable credential, a failing
 * one too; what cannot be read stays as SPEC-007 renders it. Run-time files of bin/make-ica-variants.php; c2pa-rs's
 * files under tests/Fixtures/cawg-identity/. Step 662: AC2–AC4 for X.509 (bin/make-x509-identity-variants.php).
 */

/** Inside every certificate's validity, and a day or more after any file's making */
const SPEC097_AT = '2030-01-01T00:00:00Z';

function spec097Report(string $relative, ?string $settings): VerificationReport
{
    $stream = fopen(Corpus::fixtures().'/'.$relative, 'rb');
    assert($stream !== false);

    return (new Verifier)->verify(
        $stream,
        $settings === null ? null : TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures().'/'.$settings)),
        new DateTimeImmutable(SPEC097_AT),
    );
}

/**
 * The data of the active manifest's assertion $label in a report as JSON gives it.
 *
 * @param  array<string, mixed>  $json  a report decoded as arrays
 */
function spec097Data(array $json, string $label = 'cawg.identity'): mixed
{
    $active = $json['active_manifest'] ?? null;
    $manifests = $json['manifests'] ?? null;
    assert(is_string($active) && is_array($manifests) && is_array($manifests[$active] ?? null));
    $assertions = $manifests[$active]['assertions'] ?? null;
    assert(is_array($assertions));
    foreach ($assertions as $assertion) {
        if (is_array($assertion) && ($assertion['label'] ?? null) === $label) {
            return $assertion['data'] ?? null;
        }
    }

    throw new RuntimeException("no {$label}");
}

/** @return array<string, mixed> */
function spec097Ours(VerificationReport $report): array
{
    $json = json_decode($report->toJson(), true, 512, JSON_THROW_ON_ERROR);
    assert(is_array($json));

    /** @var array<string, mixed> $json */
    return $json;
}

/** c2patool's data for the active manifest's cawg.identity. */
function spec097OracleData(string $file): mixed
{
    $json = json_decode((string) file_get_contents(Corpus::fixtures()."/c2patool/ica/{$file}--ica-listed--0.29.1.json"), true, 512, JSON_THROW_ON_ERROR);
    assert(is_array($json));
    /** @var array<string, mixed> $json */

    return spec097Data($json);
}

/** $value with every map's keys sorted, at every depth */
function spec097Sorted(mixed $value): mixed
{
    if (! is_array($value)) {
        return $value;
    }
    if (! array_is_list($value)) {
        ksort($value);
    }

    return array_map(spec097Sorted(...), $value);
}

/**
 * A credential as shown here put in c2pa-rs's form (SPEC-097 amendment 1): the first credentialSubject's members
 * beside the others, keys sorted, each c2paAsset hash as byte values.
 *
 * @param  array<string, mixed>  $credential
 */
function spec097InC2paRsForm(array $credential): mixed
{
    $subject = $credential['credentialSubject'] ?? null;
    unset($credential['credentialSubject']);
    $subject = is_array($subject) && array_is_list($subject) ? ($subject[0] ?? []) : $subject;
    assert(is_array($subject));
    $flat = $credential + $subject;
    $asset = $flat['c2paAsset'] ?? null;
    assert(is_array($asset) && is_array($asset['referenced_assertions'] ?? null));
    $references = [];
    foreach ($asset['referenced_assertions'] as $reference) {
        assert(is_array($reference) && is_string($reference['hash'] ?? null));
        $reference['hash'] = array_map('ord', str_split((string) base64_decode($reference['hash'], true)));
        $references[] = $reference;
    }
    $asset['referenced_assertions'] = $references;
    $flat['c2paAsset'] = $asset;

    return spec097Sorted($flat);
}

/** A small definite-length CBOR encoder for the test's own COSE_Sign1. */
function spec097Cbor(mixed $value): string
{
    $head = static fn (int $major, int $n): string => match (true) {
        $n < 24 => pack('C', $major << 5 | $n),
        $n < 0x100 => pack('CC', $major << 5 | 24, $n),
        $n < 0x10000 => pack('Cn', $major << 5 | 25, $n),
        default => pack('CN', $major << 5 | 26, $n),
    };

    return match (true) {
        $value === null => "\xF6",
        is_int($value) && $value >= 0 => $head(0, $value),
        is_int($value) => $head(1, -1 - $value),
        is_string($value) => $head(3, strlen($value)).$value,
        $value instanceof CborBytes => $head(2, strlen($value->bytes)).$value->bytes,
        $value instanceof CborTag => $head(6, $value->number).spec097Cbor($value->value),
        is_array($value) && array_is_list($value) && $value !== [] => $head(4, count($value)).implode('', array_map(spec097Cbor(...), $value)),
        is_array($value) => $head(5, count($value)).implode('', array_map(static fn (int|string $k, mixed $v): string => spec097Cbor($k).spec097Cbor($v), array_keys($value), $value)),
        default => throw new RuntimeException('cannot encode'),
    };
}

/**
 * An identity assertion's data, decoded, whose signature is $signature, of $sigType.
 *
 * @return array<string, mixed>
 */
function spec097IcaData(string $signature, string $sigType = 'cawg.identity_claims_aggregation'): array
{
    return [
        'signer_payload' => ['referenced_assertions' => [['url' => 'self#jumbf=c2pa.assertions/c2pa.hash.data', 'hash' => new CborBytes(str_repeat("\1", 32))]], 'sig_type' => $sigType],
        'signature' => new CborBytes($signature),
        'pad1' => new CborBytes(''),
    ];
}

/** A COSE_Sign1_Tagged with $payload (null: detached) under a protected header of alg EdDSA. */
function spec097Cose(?string $payload): string
{
    return spec097Cbor(new CborTag(18, [new CborBytes(spec097Cbor([1 => -8, 3 => 'application/vc'])), [], $payload === null ? null : new CborBytes($payload), new CborBytes(str_repeat("\0", 64))]));
}

it('AC1 (amendment 1): the credential is shown as signed; in c2pa-rs\'s form its content is c2patool\'s', function (): void {
    $data = spec097Data(spec097Ours(spec097Report('ica/ica-ed25519.png', 'ica/ica-listed.settings.json')));
    assert(is_array($data));
    /** @var array<string, mixed> $data */
    expect(array_keys($data))->toBe(['@context', 'type', 'issuer', 'validFrom', 'credentialSubject'])
        ->and(array_key_exists('signature', $data))->toBeFalse()
        ->and(spec097InC2paRsForm($data))->toBe(spec097OracleData('ica-ed25519.png'));
})->group('SPEC-097');

it('AC1 (amendment 1): an ES256 credential that c2patool shows raw is shown here', function (): void {
    $data = spec097Data(spec097Ours(spec097Report('ica/ica-es256.jpg', 'ica/ica-listed.settings.json')));
    $theirs = spec097OracleData('ica-es256.jpg');

    expect(is_array($data) ? array_keys($data) : [])->toContain('credentialSubject')->toContain('issuer')
        ->and(is_array($theirs) ? array_keys($theirs) : [])->toContain('signature')->toContain('signer_payload');
})->group('SPEC-097');

it('AC1: the credential\'s members keep its order and its values, the JSON object of the payload as decoded', function (): void {
    $report = spec097Report('ica/ica-ed25519.png', 'ica/ica-listed.settings.json');
    $raw = $report->store?->active->assertions['cawg.identity']->data;
    $ica = IcaCredentialCheck::credentialOf($raw);
    assert($ica !== null);
    $cose = IcaCredentialCheck::coseSign1($ica[1]);
    assert(is_array($cose) && $cose[1] instanceof CborBytes);

    expect(spec097Data(spec097Ours($report)))->toBe(json_decode($cose[1]->bytes, true, 512, JSON_THROW_ON_ERROR));
})->group('SPEC-097');

it('AC3: an identity that fails is shown too, its failure on the assertion beside it', function (string $file, string $code): void {
    $report = spec097Report("ica/{$file}", 'ica/ica-listed.settings.json');
    $codes = array_map(static fn (ValidationStatus $s): string => $s->code->value, $report->result->statuses);

    $data = spec097Data(spec097Ours($report));
    assert(is_array($data));
    /** @var array<string, mixed> $data */
    expect(spec097InC2paRsForm($data))->toBe(spec097OracleData($file))
        ->and($codes)->toContain($code)
        ->and($report->result->state->value)->toBe('Invalid');
})->with([
    'a pixel changed' => ['ica-ed25519-pixel.png', 'assertion.dataHash.mismatch'],
    'the credential\'s signature broken' => ['ica-ed25519-credential-signature.png', 'cawg.ica.signature_mismatch'],
])->group('SPEC-097');

it('AC4: an identity that is not the map of §5.2, or of an unknown sig_type, is rendered as before', function (string $file): void {
    $report = spec097Report("cawg-identity/validation_method/{$file}", null);
    $store = $report->store?->toArray();
    assert(is_array($store));
    /** @var array<string, mixed> $store */
    $before = spec097Data($store);

    expect(spec097Data(spec097Ours($report)))->toBe(json_decode((string) json_encode($before), true));
})->with(['malformed_cbor.jpg', 'invalid_sig_type.jpg'])->group('SPEC-097');

it('AC4: a signature that is not a COSE_Sign1, a detached payload, one that is not a JSON object, or one too large is not shown', function (string $signature): void {
    expect(IcaCredentialCheck::shownCredential(spec097IcaData($signature)))->toBeNull();
})->with([
    'not CBOR' => ['not CBOR at all'],
    'not tagged 18' => [spec097Cbor([1, 2, 3, 4])],
    'a detached payload' => [spec097Cose(null)],
    'a JSON array' => [spec097Cose('[1, 2, 3]')],
    'not JSON' => [spec097Cose('{"issuer": ')],
    'over MAX_CREDENTIAL_BYTES' => [spec097Cose('{"x": "'.str_repeat('a', IcaCredentialCheck::MAX_CREDENTIAL_BYTES).'"}')],
    'deeper than MAX_DEPTH' => [spec097Cose(str_repeat('{"a":', IcaCredentialCheck::MAX_DEPTH + 1).'1'.str_repeat('}', IcaCredentialCheck::MAX_DEPTH + 1))],
])->group('SPEC-097');

it('AC4: a JSON object as payload is shown, whatever it holds; the checks, not the rendering, judge it', function (): void {
    $shown = IcaCredentialCheck::shownCredential(spec097IcaData(spec097Cose('{"b": 1, "a": {}, "c": []}')));

    expect($shown)->toBeInstanceOf(stdClass::class)
        ->and(json_encode($shown))->toBe('{"b":1,"a":{},"c":[]}');
})->group('SPEC-097');

it('AC4: an X.509 identity is not an identity claims aggregation credential: not shown as one', function (): void {
    $data = spec097IcaData(spec097Cose('{"issuer": "did:example:1"}'), 'cawg.x509.cose');

    expect(IcaCredentialCheck::shownCredential($data))->toBeNull();
})->group('SPEC-097');

it('AC1: every identity is shown, an instance label and one in an ingredient\'s manifest included', function (): void {
    $two = spec097Ours(spec097Report('ica/ica-two.png', 'ica/ica-listed.settings.json'));
    $ingredient = spec097Ours(spec097Report('ica/ica-update-ingredient.png', 'ica/ica-listed.settings.json'));
    $shown = static function (array $json): array {
        $labels = [];
        $manifests = $json['manifests'] ?? [];
        foreach (is_array($manifests) ? $manifests : [] as $label => $manifest) {
            foreach (is_array($manifest) && is_array($manifest['assertions'] ?? null) ? $manifest['assertions'] : [] as $assertion) {
                if (is_array($assertion) && is_string($assertion['label'] ?? null) && str_starts_with($assertion['label'], 'cawg.identity')) {
                    $labels[] = ($label === ($json['active_manifest'] ?? null) ? 'active ' : 'ingredient ').$assertion['label'].' '.(is_array($assertion['data'] ?? null) && array_key_exists('credentialSubject', $assertion['data']) ? 'credential' : 'raw');
                }
            }
        }
        sort($labels);

        return $labels;
    };

    expect($shown($two))->toBe(['active cawg.identity credential', 'active cawg.identity__1 credential'])
        ->and($shown($ingredient))->toBe(['ingredient cawg.identity credential']);
})->group('SPEC-097');

// ---------------------------------------------------------------------------
// Step 662: X.509 (AC2, AC3, AC4)

/** c2patool's data for the active manifest's cawg.identity in an x509 file, under x509-cawg.settings.json. */
function spec097X509Oracle(string $file): mixed
{
    $json = json_decode((string) file_get_contents(Corpus::fixtures()."/c2patool/x509/{$file}--x509-cawg--0.29.1.json"), true, 512, JSON_THROW_ON_ERROR);
    assert(is_array($json));
    /** @var array<string, mixed> $json */

    return spec097Data($json);
}

/**
 * X.509 data as shown here in c2patool's form: signer_payload's hashes as byte values, keys sorted (SPEC-097 Q2:
 * the order is ours, the comparison by member).
 *
 * @param  array<string, mixed>  $data
 */
function spec097X509InC2patoolForm(array $data): mixed
{
    $payload = $data['signer_payload'] ?? null;
    assert(is_array($payload) && is_array($payload['referenced_assertions'] ?? null));
    $references = [];
    foreach ($payload['referenced_assertions'] as $reference) {
        assert(is_array($reference) && is_string($reference['hash'] ?? null));
        $reference['hash'] = array_map('ord', str_split((string) base64_decode($reference['hash'], true)));
        $references[] = $reference;
    }
    $payload['referenced_assertions'] = $references;
    $data['signer_payload'] = $payload;

    return spec097Sorted($data);
}

it('AC2: an X.509 identity is shown as signature_info and signer_payload; by member as c2patool shows it', function (string $file): void {
    $data = spec097Data(spec097Ours(spec097Report("x509/{$file}", 'x509/x509-cawg.settings.json')));
    assert(is_array($data));
    /** @var array<string, mixed> $data */
    expect(array_keys($data))->toBe(['signature_info', 'signer_payload'])
        ->and(is_array($data['signature_info']) ? array_keys($data['signature_info']) : [])->toBe(['alg', 'issuer', 'common_name', 'cert_serial_number'])
        ->and(spec097X509InC2patoolForm($data))->toBe(spec097Sorted(spec097X509Oracle($file)));
})->with(['x509-es256.png', 'x509-ed25519.png', 'x509-es256.jpg'])->group('SPEC-097');

it('AC2: signature_info is the identity\'s own leaf, not the claim signer\'s', function (): void {
    $json = spec097Ours(spec097Report('x509/x509-es256.png', 'x509/x509-cawg.settings.json'));
    $data = spec097Data($json);
    $active = $json['active_manifest'] ?? null;
    $manifests = $json['manifests'] ?? null;
    assert(is_array($data) && is_array($data['signature_info']) && is_string($active) && is_array($manifests) && is_array($manifests[$active] ?? null) && is_array($manifests[$active]['signature_info'] ?? null));

    expect($data['signature_info']['common_name'])->toBe('Named Actor (x509 identity, P-256)')
        ->and($manifests[$active]['signature_info']['common_name'])->toBe('Signer (x509 identity)');
})->group('SPEC-097');

it('AC3 (amendment 2): an X.509 identity that fails is shown too, where c2patool shows it raw; its failure beside it', function (string $file, string $code): void {
    $report = spec097Report("x509/{$file}", 'x509/x509-cawg.settings.json');
    $data = spec097Data(spec097Ours($report));
    $theirs = spec097X509Oracle($file);
    $codes = array_map(static fn (ValidationStatus $s): string => $s->code->value, $report->result->statuses);

    expect(is_array($data) ? array_keys($data) : [])->toBe(['signature_info', 'signer_payload'])
        ->and(is_array($theirs) ? array_keys($theirs) : [])->toContain('signature')
        ->and($codes)->toContain($code)
        ->and($report->result->state->value)->toBe('Invalid');
})->with([
    'its signature broken' => ['x509-es256-signature.png', 'cawg.x509.signature.mismatch'],
    'signer_payload changed after signing' => ['x509-es256-payload.png', 'cawg.x509.signature.mismatch'],
])->group('SPEC-097');

it('AC3: an X.509 identity on changed content is shown, as c2patool shows it', function (): void {
    $report = spec097Report('x509/x509-es256-pixel.png', 'x509/x509-cawg.settings.json');
    $data = spec097Data(spec097Ours($report));
    assert(is_array($data));
    /** @var array<string, mixed> $data */
    expect(spec097X509InC2patoolForm($data))->toBe(spec097Sorted(spec097X509Oracle('x509-es256-pixel.png')))
        ->and($report->result->state->value)->toBe('Invalid');
})->group('SPEC-097');

it('AC4: an X.509 signature that is not a COSE_Sign1, or whose leaf cannot be read, is rendered as before', function (string $signature): void {
    $data = spec097IcaData($signature, 'cawg.x509.cose');

    expect(SignatureInfo::ofIdentity($data))->toBeNull();
})->with([
    'not CBOR' => ['not CBOR at all'],
    'no x5chain' => [spec097Cose('payload')],
    'a leaf that is not a certificate' => [spec097Cbor(new CborTag(18, [new CborBytes(spec097Cbor([1 => -7, 33 => new CborBytes('not DER')])), [], null, new CborBytes(str_repeat("\0", 64))]))],
])->group('SPEC-097');

it('AC4: an identity claims aggregation credential is not shown as X.509', function (): void {
    expect(SignatureInfo::ofIdentity(spec097IcaData(spec097Cose('{"issuer": "did:example:1"}'))))->toBeNull();
})->group('SPEC-097');

it('AC4: a sound X.509 signature under another sig_type is not shown as X.509', function (): void {
    $store = Corpus::manifestStore('x509/x509-es256.png');
    assert($store !== null);
    $data = $store->active->assertions['cawg.identity']->data;
    assert(is_array($data) && is_array($data['signer_payload'] ?? null));
    $other = $data;
    $payload = $data['signer_payload'];
    $payload['sig_type'] = 'cawg.identity_claims_aggregation';
    $other['signer_payload'] = $payload;

    expect(SignatureInfo::ofIdentity($data))->not->toBeNull()
        ->and(SignatureInfo::ofIdentity($other))->toBeNull();
})->group('SPEC-097');

it('AC2: showing an identity changes its data only; the manifest around it is as rendered before', function (string $file, string $settings): void {
    $report = spec097Report($file, $settings);
    $json = spec097Ours($report);
    $store = $report->store;
    assert($store !== null);
    $before = $store->toArray();
    $blank = static function (mixed $manifests): mixed {
        if (! is_array($manifests)) {
            return $manifests;
        }
        foreach ($manifests as $label => $manifest) {
            if (! is_array($manifest)) {
                continue;
            }
            unset($manifest['signature_info']);
            $assertions = is_array($manifest['assertions'] ?? null) ? $manifest['assertions'] : [];
            foreach ($assertions as $i => $assertion) {
                if (is_array($assertion) && str_starts_with(is_string($assertion['label'] ?? null) ? $assertion['label'] : '', 'cawg.identity')) {
                    $assertion['data'] = null;
                    $assertions[$i] = $assertion;
                }
            }
            $manifest['assertions'] = $assertions;
            $manifests[$label] = $manifest;
        }

        return $manifests;
    };

    expect($blank($json['manifests'] ?? null))->toBe($blank($before['manifests']));
})->with([
    'X.509' => ['x509/x509-es256.png', 'x509/x509-cawg.settings.json'],
    'ICA' => ['ica/ica-ed25519.png', 'ica/ica-listed.settings.json'],
])->group('SPEC-097');

// ---------------------------------------------------------------------------
// Step 663: identities() (AC5, AC6; amendment 3)

/** @return list<string> each identity as "manifest label sigType state" with the manifest as active/other */
function spec097Listed(VerificationReport $report): array
{
    $active = $report->store?->active->label;

    return array_map(static fn (IdentityReport $i): string => ($i->manifest === $active ? 'active' : 'other').' '.$i->label.' '.$i->sigType.' '.$i->state->value, $report->identities());
}

it('AC5: an identity claims aggregation credential\'s state follows its codes and the C2PA validation', function (string $file, ?string $settings, string $state): void {
    expect(spec097Listed(spec097Report("ica/{$file}", $settings)))->toBe(["active cawg.identity cawg.identity_claims_aggregation {$state}"]);
})->with([
    'credential_valid' => ['ica-ed25519.png', 'ica/ica-listed.settings.json', 'Trusted'],
    'only an issuer not listed' => ['ica-ed25519.png', null, 'Valid'],
    'the content changed, issuer listed' => ['ica-ed25519-pixel.png', 'ica/ica-listed.settings.json', 'Invalid'],
    'the content changed, only an issuer not listed among its codes' => ['ica-ed25519-pixel.png', null, 'Invalid'],
    'its signature broken' => ['ica-ed25519-credential-signature.png', 'ica/ica-listed.settings.json', 'Invalid'],
])->group('SPEC-097');

it('AC5 (amendment 3): an X.509 identity\'s state follows its outcome; an untrusted certificate alone is Valid', function (string $file, string $settings, string $state): void {
    expect(spec097Listed(spec097Report("x509/{$file}", $settings)))->toBe(["active cawg.identity cawg.x509.cose {$state}"]);
})->with([
    'trusted' => ['x509-es256.png', 'x509/x509-cawg.settings.json', 'Trusted'],
    'well-formed, the certificate untrusted' => ['x509-es256.png', 'x509/x509-none.settings.json', 'Valid'],
    'its signature broken' => ['x509-es256-signature.png', 'x509/x509-cawg.settings.json', 'Invalid'],
    'the content changed' => ['x509-es256-pixel.png', 'x509/x509-cawg.settings.json', 'Invalid'],
])->group('SPEC-097');

it('AC5: every identity, in the order checked: two in one manifest, one in an ingredient\'s', function (): void {
    expect(spec097Listed(spec097Report('ica/ica-two.png', 'ica/ica-listed.settings.json')))->toBe([
        'active cawg.identity cawg.identity_claims_aggregation Trusted',
        'active cawg.identity__1 cawg.identity_claims_aggregation Trusted',
    ])->and(spec097Listed(spec097Report('ica/ica-update-ingredient.png', 'ica/ica-listed.settings.json')))->toBe([
        'other cawg.identity cawg.identity_claims_aggregation Trusted',
    ]);
})->group('SPEC-097');

it('AC5: an identity claims aggregation credential\'s content: issuer, dates, each verified identity', function (): void {
    $report = spec097Report('ica/ica-ed25519.png', 'ica/ica-listed.settings.json');
    $identity = $report->identities()[0] ?? null;
    $credential = spec097Data(spec097Ours($report));
    assert($identity instanceof IdentityReport && is_array($credential));

    expect($identity->manifest)->toBe($report->store?->active->label)
        ->and($identity->roles)->toBe([])
        ->and($identity->issuer)->toBe($credential['issuer'])
        ->and($identity->issuer)->toStartWith('did:jwk:')
        ->and($identity->validFrom)->toBe('2025-12-20T00:00:00Z')
        ->and($identity->validUntil)->toBeNull()
        ->and([$identity->commonName, $identity->serialNumber])->toBe([null, null])
        ->and($identity->verifiedIdentities)->toEqual([new VerifiedIdentity(
            'cawg.web_site', null, null, null, 'https://example.org/', '2025-12-19T00:00:00Z', null, 'https://example.org/provider', 'Throw-away provider (FOR TESTING ONLY)',
        )]);
})->group('SPEC-097');

it('AC5: an X.509 identity\'s content: its roles and its own leaf', function (): void {
    $report = spec097Report('x509/x509-es256.png', 'x509/x509-cawg.settings.json');
    $identity = $report->identities()[0] ?? null;
    $data = spec097Data(spec097Ours($report));
    assert($identity instanceof IdentityReport && is_array($data) && is_array($data['signature_info']));

    expect($identity->roles)->toBe(['cawg.creator'])
        ->and($identity->commonName)->toBe('Named Actor (x509 identity, P-256)')
        ->and([$identity->issuer, $identity->commonName, $identity->serialNumber])->toBe([$data['signature_info']['issuer'], $data['signature_info']['common_name'], $data['signature_info']['cert_serial_number']])
        ->and([$identity->validFrom, $identity->validUntil, $identity->verifiedIdentities])->toBe([null, null, []]);
})->group('SPEC-097');

it('AC5: a verified identity\'s members that are not text are null, never cast', function (): void {
    $credential = json_decode('{"issuer":{"id":"did:example:issuer"},"validFrom":1,"credentialSubject":{"verifiedIdentities":[{"type":"cawg.social_media","name":"N","username":7,"provider":{"id":"https://p.example/","name":["x"]}},"not an object"]}}', false, 512, JSON_THROW_ON_ERROR);

    expect(IdentityReports::verifiedOf($credential))->toEqual([new VerifiedIdentity('cawg.social_media', 'N', null, null, null, null, null, 'https://p.example/', null)])
        ->and(IdentityReports::issuerOf($credential))->toBe('did:example:issuer');
})->group('SPEC-097');

it('AC6: no identity, and no manifest, give an empty list', function (string $file): void {
    expect(spec097Report($file, null)->identities())->toBe([]);
})->with(['fixture-signed.png', 'fixture-unsigned.png'])->group('SPEC-097');

it('AC6 (amendment 3): an identity not read is listed Invalid, with nothing but which assertion it is', function (string $file, string $sigType): void {
    $report = spec097Report("cawg-identity/validation_method/{$file}", null);
    $identity = $report->identities()[0] ?? null;
    assert($identity instanceof IdentityReport);

    expect(count($report->identities()))->toBe(1)
        ->and([$identity->label, $identity->sigType, $identity->state->value])->toBe(['cawg.identity', $sigType, 'Invalid'])
        ->and([$identity->roles, $identity->issuer, $identity->commonName, $identity->serialNumber, $identity->validFrom, $identity->validUntil, $identity->verifiedIdentities])
        ->toBe([[], null, null, null, null, null, []]);
})->with([
    'its CBOR malformed' => ['malformed_cbor.jpg', ''],
    'an unknown sig_type' => ['invalid_sig_type.jpg', 'INVALID.identity.naive_credential'],
])->group('SPEC-097');

it('AC5: the state rests on the outcome code, never on the absence of failures alone', function (string $file, array $codes, string $state): void {
    $store = Corpus::manifestStore($file);
    assert($store !== null);
    $statuses = [];
    foreach ($codes as $code) {
        assert($code instanceof StatusCode);
        $statuses[] = new ValidationStatus($code, 'self#jumbf=c2pa.assertions/cawg.identity', 'given');
    }

    expect(IdentityReports::of('m', 'cawg.identity', $store->active->assertions['cawg.identity']->data, $statuses, false)->state->value)->toBe($state);
})->with([
    'ICA, no code at all' => ['ica/ica-ed25519.png', [], 'Invalid'],
    'ICA, credential_valid and trusted' => ['ica/ica-ed25519.png', [StatusCode::CawgIcaCredentialValid, StatusCode::CawgIdentityTrusted], 'Trusted'],
    'ICA, credential_valid without the outcome (SPEC-095 amendment 28)' => ['ica/ica-ed25519.png', [StatusCode::CawgIcaCredentialValid], 'Invalid'],
    'ICA, an untrusted issuer, well-formed' => ['ica/ica-ed25519.png', [StatusCode::CawgIcaUntrustedIssuer, StatusCode::CawgIdentityWellFormed], 'Valid'],
    'ICA, an untrusted issuer without well-formed' => ['ica/ica-ed25519.png', [StatusCode::CawgIcaUntrustedIssuer], 'Invalid'],
    'ICA, trusted beside a failure' => ['ica/ica-ed25519.png', [StatusCode::CawgIcaCredentialValid, StatusCode::CawgIdentityTrusted, StatusCode::CawgIcaSignatureMismatch], 'Invalid'],
    'ICA, an untrusted issuer and another failure' => ['ica/ica-ed25519.png', [StatusCode::CawgIcaUntrustedIssuer, StatusCode::CawgIcaSignatureMismatch], 'Invalid'],
    'X.509, no code at all' => ['x509/x509-es256.png', [], 'Invalid'],
    'X.509, an untrusted certificate without well-formed' => ['x509/x509-es256.png', [StatusCode::CawgX509CredentialUntrusted], 'Invalid'],
    'X.509, an untrusted certificate, well-formed' => ['x509/x509-es256.png', [StatusCode::CawgX509CredentialUntrusted, StatusCode::CawgIdentityWellFormed], 'Valid'],
    'X.509, well-formed and no failure' => ['x509/x509-es256.png', [StatusCode::CawgIdentityWellFormed], 'Valid'],
    'X.509, an ICA issuer not listed' => ['x509/x509-es256.png', [StatusCode::CawgIcaUntrustedIssuer, StatusCode::CawgIdentityWellFormed], 'Invalid'],
])->group('SPEC-097');

it('AC1 (amendment 4): a credential holding a number past a float\'s range is not shown decoded, so the report still encodes', function (): void {
    // 1e400 is valid JSON (RFC 8259 §6 sets no range) and decodes to INF, which json_encode refuses
    foreach (['{"a":1e400}', '{"a":-1e400}', '{"x":{"y":[1,2,1E999]}}'] as $credential) {
        expect(IcaCredentialCheck::shownCredential(spec097IcaData(spec097Cose($credential))))->toBeNull();
    }
    $shown = IcaCredentialCheck::shownCredential(spec097IcaData(spec097Cose('{"a":1e300,"b":12345678901234567890}')));

    expect($shown)->toBeInstanceOf(stdClass::class)
        ->and(json_encode($shown))->toBeString();
})->group('SPEC-097');
