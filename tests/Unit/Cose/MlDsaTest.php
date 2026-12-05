<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Container\PngManifestStoreExtractor;
use Provemark\C2paVerifier\Cose\ClaimSignatureCheck;
use Provemark\C2paVerifier\Cose\CoseException;
use Provemark\C2paVerifier\Cose\CoseSign1;
use Provemark\C2paVerifier\Cose\MlDsa;
use Provemark\C2paVerifier\Cose\PublicKey;
use Provemark\C2paVerifier\Cose\SignatureVerifier;
use Provemark\C2paVerifier\Jumbf\JumbfParser;
use Provemark\C2paVerifier\Manifest\Manifest;
use Provemark\C2paVerifier\Manifest\ManifestStore;
use Provemark\C2paVerifier\Report\StatusCode;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\Certificate;
use Provemark\C2paVerifier\Trust\CertificateExtensions;
use Provemark\C2paVerifier\Trust\CertificateProfileCheck;
use Provemark\C2paVerifier\Trust\TrustException;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\FragmentedVerifier;
use Provemark\C2paVerifier\Verifier\VerificationReport;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-092: ML-DSA claim signatures (C2PA 2.5 §12.3.1, RFC 9964), off by default. The probes come from
 * bin/make-ml-dsa-variants.php under tests/Fixtures/ml-dsa/; c2patool 0.29.0's answers (algorithm.unsupported
 * on every probe) are under tests/Fixtures/c2patool/ml-dsa/. The arithmetic is checked against Wycheproof's
 * ML-DSA verify vectors (tests/Fixtures/ml-dsa/wycheproof/, Apache-2.0).
 *
 * Where this PHP cannot verify ML-DSA (PHP 8.3, or OpenSSL before 3.5), the criteria that need it are
 * skipped, and AC8 holds the answer to algorithm.unsupported instead.
 */

const SPEC092_PROBES = ['mldsa44', 'mldsa65', 'mldsa87', 'mldsa44-chain', 'alg44-key65'];

function spec092Report(string $probe, bool $mlDsa, bool $withSettings = true): VerificationReport
{
    $stream = fopen(Corpus::fixtures()."/ml-dsa/{$probe}.png", 'rb');
    if ($stream === false) {
        throw new RuntimeException("cannot open {$probe}");
    }
    $settings = $withSettings ? TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures()."/ml-dsa/{$probe}.settings.json")) : null;

    return (new Verifier(mlDsa: $mlDsa))->verify($stream, $settings);
}

/** @return list<string> the active manifest's codes */
function spec092Codes(VerificationReport $report): array
{
    return array_values(array_map(
        static fn (ValidationStatus $s): string => $s->code->value,
        array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => $s->ingredientUri === null),
    ));
}

function spec092Manifest(string $probe): Manifest
{
    $stream = fopen(Corpus::fixtures()."/ml-dsa/{$probe}.png", 'rb');
    if ($stream === false) {
        throw new RuntimeException("cannot open {$probe}");
    }
    $extracted = (new PngManifestStoreExtractor)->extract($stream);
    if ($extracted === null) {
        throw new RuntimeException("no store in {$probe}");
    }

    return ManifestStore::fromTree((new JumbfParser)->parse($extracted->bytes))->active;
}

/** The probe's COSE_Sign1 with another alg, signature or both; the protected bytes, and so the Sig_structure, unchanged. */
function spec092Cose(string $probe, ?int $alg = null, ?string $signature = null): CoseSign1
{
    return spec092With(CoseSign1::fromBytes(spec092Manifest($probe)->signatureBytes()), $alg, $signature);
}

function spec092With(CoseSign1 $c, ?int $alg = null, ?string $signature = null): CoseSign1
{
    return new CoseSign1($c->protectedBytes, $c->protected, $c->unprotected, $signature ?? $c->signature, $alg ?? $c->alg, $c->chain, $c->chainProtected, $c->timestamp, $c->otherHeaders);
}

function spec092Leaf(string $probe): Certificate
{
    return Certificate::fromDer(CoseSign1::fromBytes(spec092Manifest($probe)->signatureBytes())->chain[0]->bytes);
}

/** A SubjectPublicKeyInfo with the given OID content, optional parameters and key. */
function spec092Spki(string $oidContent, string $key, string $parameters = ''): string
{
    $len = static fn (int $n): string => $n < 0x80 ? pack('C', $n) : ($n < 0x100 ? "\x81".pack('C', $n) : "\x82".pack('n', $n));
    $algorithm = "\x06".$len(strlen($oidContent)).$oidContent.$parameters;
    $body = "\x30".$len(strlen($algorithm)).$algorithm."\x03".$len(strlen($key) + 1)."\x00".$key;

    return "\x30".$len(strlen($body)).$body;
}

const SPEC092_OID_65 = "\x60\x86\x48\x01\x65\x03\x04\x03\x12";   // 2.16.840.1.101.3.4.3.18, id-ml-dsa-65

it('AC1: off by default — every probe gives algorithm.unsupported on its claim signature, never claimSignature.validated', function (): void {
    foreach (SPEC092_PROBES as $probe) {
        foreach ([true, false] as $withSettings) {
            // step 570: an OpenSSL before 3.5 has no ML-DSA, so mldsa44-chain's anchor, an ML-DSA root, cannot be read,
            // and the trust settings that hold it are refused as a whole, as any unreadable anchor (CI, 2026-12-04).
            // PHP 8.3 on a newer OpenSSL reads the anchor, though it cannot verify ML-DSA signatures (MlDsa)
            if ($withSettings && $probe === 'mldsa44-chain' && OPENSSL_VERSION_NUMBER < 0x30500000) {
                expect(static fn () => TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures().'/ml-dsa/mldsa44-chain.settings.json')))
                    ->toThrow(TrustException::class, 'could not be read');

                continue;
            }
            $default = spec092Codes((new Verifier)->verify(fopen(Corpus::fixtures()."/ml-dsa/{$probe}.png", 'rb') ?: throw new RuntimeException($probe), $withSettings ? TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures()."/ml-dsa/{$probe}.settings.json")) : null));
            $off = spec092Codes(spec092Report($probe, false, $withSettings));
            expect($default)->toContain('algorithm.unsupported')
                ->and(in_array('claimSignature.validated', $default, true))->toBeFalse($probe)
                ->and($off)->toBe($default, $probe);
        }
        /** @var array{validation_state: string} $oracle */
        $oracle = json_decode((string) file_get_contents(Corpus::fixtures()."/c2patool/ml-dsa/{$probe}--0.29.0.json"), true, 512, JSON_THROW_ON_ERROR);
        expect($oracle['validation_state'])->toBe('Invalid', $probe);
    }
})->group('SPEC-092');

it('AC2: on — ML-DSA-44, -65 and -87 verify: Trusted under the probe root, Valid with signingCredential.untrusted without it', function (): void {
    foreach (['mldsa44', 'mldsa65', 'mldsa87', 'mldsa44-chain'] as $probe) {
        $trusted = spec092Report($probe, true);
        $untrusted = spec092Report($probe, true, false);
        expect($trusted->result->state->value)->toBe('Trusted', $probe)
            ->and(spec092Codes($trusted))->toContain('claimSignature.validated')
            ->and(in_array('algorithm.unsupported', spec092Codes($trusted), true))->toBeFalse($probe)
            ->and($untrusted->result->state->value)->toBe('Valid', $probe)
            ->and(spec092Codes($untrusted))->toContain('claimSignature.validated')
            ->and(spec092Codes($untrusted))->toContain('signingCredential.untrusted');
    }
})->skip(fn (): bool => ! MlDsa::available(), 'this PHP cannot verify ML-DSA (AC8 holds it to algorithm.unsupported)')->group('SPEC-092');

it('AC3: on — every Wycheproof ML-DSA verify case with an empty context gets the expected answer', function (): void {
    $verifier = new SignatureVerifier(mlDsa: true);
    $run = 0;
    foreach ([44 => SignatureVerifier::ML_DSA_44, 65 => SignatureVerifier::ML_DSA_65, 87 => SignatureVerifier::ML_DSA_87] as $set => $alg) {
        /** @var array{testGroups: list<array{publicKeyDer: string, tests: list<array{tcId: int, msg: string, sig: string, result: string, ctx?: string}>}>} $vectors */
        $vectors = json_decode((string) file_get_contents(Corpus::fixtures()."/ml-dsa/wycheproof/mldsa_{$set}_verify_test.json"), true, 512, JSON_THROW_ON_ERROR);
        foreach ($vectors['testGroups'] as $group) {
            try {
                $key = PublicKey::fromSubjectPublicKeyInfo((string) hex2bin($group['publicKeyDer']));
            } catch (CoseException) {
                $key = null;
            }
            foreach ($group['tests'] as $case) {
                if (($case['ctx'] ?? '') !== '') {
                    continue;   // RFC 9964 §5: the context is empty; a non-empty one is not what C2PA signs
                }
                $ours = false;
                if ($key !== null) {
                    try {
                        $ours = $verifier->verifyMlDsa($alg, (string) hex2bin($case['msg']), (string) hex2bin($case['sig']), $key);
                    } catch (CoseException) {
                        $ours = false;
                    }
                }
                expect($ours)->toBe($case['result'] === 'valid', "ML-DSA-{$set} tcId {$case['tcId']}");
                $run++;
            }
        }
    }
    expect($run)->toBe(610);
})->skip(fn (): bool => ! MlDsa::available(), 'this PHP cannot verify ML-DSA (AC8 holds it to algorithm.unsupported)')->group('SPEC-092');

it('AC4: on — one changed claim byte is claimSignature.mismatch, never claimSignature.validated', function (): void {
    foreach (['mldsa44', 'mldsa65', 'mldsa87'] as $probe) {
        $manifest = spec092Manifest($probe);
        $claim = $manifest->claimBytes();
        $claim[20] = chr(ord($claim[20]) ^ 0x01);
        $codes = array_map(static fn (ValidationStatus $s): string => $s->code->value, (new ClaimSignatureCheck(new SignatureVerifier(mlDsa: true)))->checkBytes($manifest->signatureBytes(), $claim, 'self#jumbf=/c2pa/x/c2pa.signature'));
        expect($codes)->toBe(['claimSignature.mismatch'], $probe);
    }
})->skip(fn (): bool => ! MlDsa::available(), 'this PHP cannot verify ML-DSA (AC8 holds it to algorithm.unsupported)')->group('SPEC-092');

it('AC5: on — a key that does not fit the identifier is refused before any arithmetic', function (): void {
    $verifier = new SignatureVerifier(mlDsa: true);
    $claim = spec092Manifest('mldsa65')->claimBytes();
    $cases = [
        'alg −48 over an ML-DSA-65 key (probe)' => [spec092Cose('alg44-key65'), spec092Manifest('alg44-key65')->claimBytes()],
        'alg −49 over an EC P-256 key' => [spec092With(spec092CoseEc(), alg: SignatureVerifier::ML_DSA_65), $claim],
        'ES256 over an ML-DSA-65 key' => [spec092Cose('mldsa65', alg: SignatureVerifier::ES256), $claim],
    ];
    foreach ($cases as $name => [$cose, $claimBytes]) {
        try {
            $verifier->verify($cose, $claimBytes);
            $status = null;
        } catch (CoseException $e) {
            $status = $e->status;
        }
        expect($status)->toBe(StatusCode::SigningCredentialInvalid, $name);
    }
    // the probe through the whole verifier: signingCredential.invalid, and neither mismatch nor validated
    $codes = spec092Codes(spec092Report('alg44-key65', true));
    expect($codes)->toContain('signingCredential.invalid')
        ->and(in_array('claimSignature.mismatch', $codes, true))->toBeFalse()
        ->and(in_array('claimSignature.validated', $codes, true))->toBeFalse();
})->skip(fn (): bool => ! MlDsa::available(), 'this PHP cannot verify ML-DSA (AC8 holds it to algorithm.unsupported)')->group('SPEC-092');

/** An ES256 COSE_Sign1 under an EC P-256 key (SPEC-009's matching pairing probe). */
function spec092CoseEc(): CoseSign1
{
    $stream = fopen(Corpus::fixtures().'/ecdsa-pairing/es256-p256.png', 'rb');
    $extracted = $stream === false ? null : (new PngManifestStoreExtractor)->extract($stream);
    if ($extracted === null) {
        throw new RuntimeException('no store in es256-p256');
    }

    return CoseSign1::fromBytes(ManifestStore::fromTree((new JumbfParser)->parse($extracted->bytes))->active->signatureBytes());
}

it('AC6: a malformed ML-DSA key is signingCredential.invalid — parameters present, one byte short, one byte long', function (): void {
    $good = spec092Spki(SPEC092_OID_65, str_repeat("\x5a", 1952));
    expect(PublicKey::fromSubjectPublicKeyInfo($good)->kind)->toBe(PublicKey::KIND_ML_DSA);
    foreach ([
        'parameters present' => spec092Spki(SPEC092_OID_65, str_repeat("\x5a", 1952), "\x05\x00"),
        'one byte short' => spec092Spki(SPEC092_OID_65, str_repeat("\x5a", 1951)),
        'one byte long' => spec092Spki(SPEC092_OID_65, str_repeat("\x5a", 1953)),
    ] as $name => $spki) {
        try {
            PublicKey::fromSubjectPublicKeyInfo($spki);
            $status = null;
        } catch (CoseException $e) {
            $status = $e->status;
        }
        expect($status)->toBe(StatusCode::SigningCredentialInvalid, $name);
    }
})->skip(fn (): bool => ! MlDsa::available(), 'this PHP cannot read ML-DSA keys')->group('SPEC-092');

it('AC7: on — a signature one byte short or one byte long is claimSignature.mismatch', function (): void {
    $verifier = new SignatureVerifier(mlDsa: true);
    $claim = spec092Manifest('mldsa65')->claimBytes();
    $signature = spec092Cose('mldsa65')->signature;
    expect($verifier->verify(spec092Cose('mldsa65'), $claim))->toBeTrue()
        ->and($verifier->verify(spec092Cose('mldsa65', signature: substr($signature, 0, -1)), $claim))->toBeFalse()
        ->and($verifier->verify(spec092Cose('mldsa65', signature: $signature."\x00"), $claim))->toBeFalse();
})->skip(fn (): bool => ! MlDsa::available(), 'this PHP cannot verify ML-DSA (AC8 holds it to algorithm.unsupported)')->group('SPEC-092');

it('AC8: on, but this PHP cannot — algorithm.unsupported, as with the option off; never claimSignature.validated', function (): void {
    $check = new ClaimSignatureCheck(new SignatureVerifier(mlDsa: true, mlDsaAvailable: false));
    foreach (['mldsa44', 'mldsa65', 'mldsa87'] as $probe) {
        $manifest = spec092Manifest($probe);
        $codes = array_map(static fn (ValidationStatus $s): string => $s->code->value, $check->checkBytes($manifest->signatureBytes(), $manifest->claimBytes(), 'self#jumbf=/c2pa/x/c2pa.signature'));
        expect($codes)->toBe(['algorithm.unsupported'], $probe);
    }
    // the probe itself: only 1 for the good vector and 0 for the bad one counts as available
    foreach ([[1, 0, true], [1, 1, false], [0, 0, false], [-1, 0, false], [1, -1, false], [false, 0, false], [1, false, false]] as [$good, $bad, $expected]) {
        $answers = [$good, $bad];
        expect(MlDsa::probe(static function () use (&$answers): int|false {
            return array_shift($answers) ?? false;
        }))->toBe($expected, json_encode([$good, $bad]) ?: '');
    }
    // and where this PHP really cannot, the whole verifier with the option on says so
    if (! MlDsa::available()) {
        expect(spec092Codes(spec092Report('mldsa65', true)))->toContain('algorithm.unsupported')
            ->and(in_array('claimSignature.validated', spec092Codes(spec092Report('mldsa65', true)), true))->toBeFalse();
    }
})->group('SPEC-092');

it('AC9: the profile accepts an ML-DSA certificate signature only with the option on, and never with parameters', function (): void {
    $leaf = spec092Leaf('mldsa44-chain');
    expect($leaf->signatureAlgorithm)->toBe('ML-DSA-44');
    $messages = static fn (CertificateProfileCheck $profile): string => implode(' | ', array_map(
        static fn (ValidationStatus $s): string => $s->explanation,
        $profile->checkLeaf($leaf, null, null, 'u'),
    ));
    expect($messages(new CertificateProfileCheck))->toContain('signature algorithm ML-DSA-44 is not one of')
        ->and($messages(new CertificateProfileCheck))->toContain('key of type ML-DSA-44')
        ->and($messages(new CertificateProfileCheck(mlDsa: true)))->not->toContain('signature algorithm')
        ->and($messages(new CertificateProfileCheck(mlDsa: true)))->not->toContain('key of type');
    // the outer signatureAlgorithm with a NULL parameter: RFC 9881 §3 says it must be absent
    $der = $leaf->der;
    $oid = "\x06\x09\x60\x86\x48\x01\x65\x03\x04\x03\x11";   // id-ml-dsa-44
    $outer = strrpos($der, "\x30\x0b".$oid);
    expect($outer)->not->toBeFalse();
    $withNull = substr($der, 0, (int) $outer)."\x30\x0d".$oid."\x05\x00".substr($der, (int) $outer + 13);
    // the outer SEQUENCE grows by two bytes: its length is the two bytes after 0x30 0x82
    $withNull = "\x30\x82".pack('n', ((ord($withNull[2]) << 8) | ord($withNull[3])) + 2).substr($withNull, 4);
    $faults = CertificateExtensions::fromDer($withNull)->algorithmFaults();
    expect(implode(' | ', $faults))->toContain('RFC 9881');
    // and the chain probe through the whole verifier: Trusted with the option on (AC2), not without
    expect(spec092Report('mldsa44-chain', false)->result->state->value)->toBe('Invalid');
})->skip(fn (): bool => ! MlDsa::available(), 'this PHP cannot read ML-DSA certificates')->group('SPEC-092');

// --- Amendment 1: the option reaches the ingredient check ----------------------------------------------------

/**
 * mldsa44-ingredient.jpg (bin/make-ml-dsa-ingredient-variant.php): c2pa-rs/CACA.jpg with its ingredient manifest
 * signed with ML-DSA-44 under a throw-away ML-DSA-44 root, and its active manifest with ES256 under a throw-away
 * P-256 root; both roots are anchors.
 *
 * @return array{string, list<string>} the verdict, and the ingredient's codes
 */
function spec092Ingredient(bool $mlDsa): array
{
    $stream = fopen(Corpus::fixtures().'/ml-dsa/mldsa44-ingredient.jpg', 'rb');
    if ($stream === false) {
        throw new RuntimeException('cannot open mldsa44-ingredient.jpg');
    }
    $settings = TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures().'/ml-dsa/mldsa44-ingredient.settings.json'));
    $report = (new Verifier(mlDsa: $mlDsa))->verify($stream, $settings);
    $codes = [];
    foreach ($report->result->statuses as $status) {
        if ($status->ingredientUri !== null) {
            $codes[] = $status->code->value;
        }
    }

    return [$report->result->state->value, $codes];
}

it('amendment 1: off — an ingredient manifest signed with ML-DSA is algorithm.unsupported on the ingredient, and the file Invalid', function (): void {
    // as in AC1 (step 570): an OpenSSL before 3.5 cannot read the ML-DSA root among the anchors, and refuses the settings
    if (OPENSSL_VERSION_NUMBER < 0x30500000) {
        expect(static fn () => spec092Ingredient(false))->toThrow(TrustException::class, 'could not be read');

        return;
    }
    [$state, $codes] = spec092Ingredient(false);

    expect($state)->toBe('Invalid')
        ->and($codes)->toContain('algorithm.unsupported')
        ->and($codes)->not->toContain('signingCredential.trusted');
})->group('SPEC-092');

it('amendment 1: on — the same ingredient manifest verifies, and the file is Trusted', function (): void {
    [$state, $codes] = spec092Ingredient(true);

    expect($state)->toBe('Trusted')
        ->and($codes)->toBe(['ingredient.manifest.validated', 'signingCredential.trusted']);
})->skip(fn (): bool => ! MlDsa::available(), 'this PHP cannot verify ML-DSA (AC8 holds it to algorithm.unsupported)')->group('SPEC-092');

// --- Amendment 2: FragmentedVerifier takes the option ----------------------------------------------------------

/**
 * mldsa44-fragmented-init.mp4 (bin/make-ml-dsa-fragmented-variant.php): bmff-fragmented/init.mp4 with its claim
 * signed with ML-DSA-44 under a throw-away P-256 root, verified with bmff-fragmented/seg_1…5.m4s.
 */
function spec092Fragmented(FragmentedVerifier $verifier): VerificationReport
{
    $init = fopen(Corpus::fixtures().'/ml-dsa/mldsa44-fragmented-init.mp4', 'rb');
    if ($init === false) {
        throw new RuntimeException('cannot open mldsa44-fragmented-init.mp4');
    }
    $fragments = (static function (): Generator {
        foreach (['seg_1.m4s', 'seg_2.m4s', 'seg_3.m4s', 'seg_4.m4s', 'seg_5.m4s'] as $name) {
            $stream = fopen(Corpus::fixtures().'/bmff-fragmented/'.$name, 'rb');
            if ($stream === false) {
                throw new RuntimeException("cannot open {$name}");
            }
            try {
                yield $name => $stream;
            } finally {
                fclose($stream);
            }
        }
    })();

    return $verifier->verify($init, $fragments, TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures().'/ml-dsa/mldsa44-fragmented-init.settings.json')));
}

it('amendment 2: FragmentedVerifier, off by default — an init segment signed with ML-DSA is algorithm.unsupported', function (): void {
    $report = spec092Fragmented(new FragmentedVerifier);

    expect($report->result->state->value)->toBe('Invalid')
        ->and(spec092Codes($report))->toContain('algorithm.unsupported')
        ->and(spec092Codes($report))->not->toContain('claimSignature.validated');
})->group('SPEC-092');

it('amendment 2: FragmentedVerifier(mlDsa: true) — the same stream is Trusted, its merkle tree intact', function (): void {
    $report = spec092Fragmented(new FragmentedVerifier(mlDsa: true));

    expect($report->result->state->value)->toBe('Trusted')
        ->and(spec092Codes($report))->toContain('claimSignature.validated')
        ->and(spec092Codes($report))->toContain('assertion.bmffHash.match');
})->skip(fn (): bool => ! MlDsa::available(), 'this PHP cannot verify ML-DSA (AC8 holds it to algorithm.unsupported)')->group('SPEC-092');

// --- Amendment 3: the explanation says ML-DSA ---------------------------------------------------------------------

it('amendment 3: claimSignature.validated on an ML-DSA signature says it is ML-DSA, turned on, and not measured against c2patool', function (): void {
    $explanation = static function (VerificationReport $report): string {
        foreach ($report->result->statuses as $status) {
            if ($status->code === StatusCode::ClaimSignatureValidated && $status->ingredientUri === null) {
                return $status->explanation;
            }
        }
        throw new RuntimeException('no claimSignature.validated');
    };
    $stream = fopen(Corpus::fixtures().'/fixture-signed.png', 'rb') ?: throw new RuntimeException('cannot open the fixture');
    $es256 = $explanation((new Verifier(mlDsa: true))->verify($stream));

    expect($explanation(spec092Report('mldsa44', true)))->toContain('ML-DSA-44')
        ->and($explanation(spec092Report('mldsa44', true)))->toContain('SPEC-092')
        ->and($explanation(spec092Report('mldsa87', true)))->toContain('ML-DSA-87')
        ->and($es256)->not->toContain('ML-DSA')
        ->and($es256)->toContain('alg -7');
})->skip(fn (): bool => ! MlDsa::available(), 'this PHP cannot verify ML-DSA (AC8 holds it to algorithm.unsupported)')->group('SPEC-092');
