<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cawg\BitstringStatusList;
use Provemark\C2paVerifier\Cawg\DidJwk;
use Provemark\C2paVerifier\Cawg\IdentityEnvelopeCheck;
use Provemark\C2paVerifier\Cawg\X509IdentityCheck;
use Provemark\C2paVerifier\Cbor\CborBytes;
use Provemark\C2paVerifier\Cbor\CborTag;
use Provemark\C2paVerifier\Container\PngManifestStoreExtractor;
use Provemark\C2paVerifier\Cose\CoseSign1;
use Provemark\C2paVerifier\Jumbf\JumbfParser;
use Provemark\C2paVerifier\Manifest\Manifest;
use Provemark\C2paVerifier\Manifest\ManifestStore;
use Provemark\C2paVerifier\Report\StatusCode;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\Certificate;
use Provemark\C2paVerifier\Trust\OcspCheck;
use Provemark\C2paVerifier\Trust\OcspMemo;
use Provemark\C2paVerifier\Trust\TrustSettings;

/*
 * SPEC-095 amendment 41 (step 697): what a check keeps between calls is keyed on what it was worked out from, not
 * on a name that only happens to be unique today. A manifest's claim entries and hard bindings are kept per
 * Manifest object, not per label: two stores can hold manifests of one label (a file and its altered copy). A
 * status list read is kept per issuer key, not per "were there keys": the keys of an issuer can differ between
 * callers (a did:web document given at run time). And the memos of step 695 (SPEC-066 amendment 4, SPEC-096
 * amendment 17) hold for one list of the store's responses and one settings object: another list, of the same
 * length too, or other settings, start them again.
 */

const SPEC095_CK_JUNK = "\x30\x03\x0a\x01\x06";   // an OCSPResponse of status 6, unauthorized: no answer

const SPEC095_CK_LIST = 'https://example.org/status/ck';
const SPEC095_CK_AT = 1_766_145_600;   // 2025-12-19T12:00:00Z

/** The active manifest of $bytes, a manifest store. */
function spec095CkManifest(string $bytes): Manifest
{
    return ManifestStore::fromTree((new JumbfParser)->parse($bytes))->active;
}

function spec095CkStore(string $file): ManifestStore
{
    $stream = fopen(Corpus::fixtures().'/'.$file, 'rb');
    assert($stream !== false);
    $extracted = (new PngManifestStoreExtractor)->extract($stream);
    assert($extracted !== null);

    return ManifestStore::fromTree((new JumbfParser)->parse($extracted->bytes));
}

/** The first response stapled in the rVals of $file's identity. */
function spec095CkStapled(string $file): string
{
    $signature = X509IdentityCheck::signatureOf(spec095CkStore($file)->active->assertions['cawg.identity']->data);
    assert($signature !== null);
    $rVals = CoseSign1::fromBytes($signature)->unprotected['rVals'] ?? null;
    assert(is_array($rVals) && is_array($rVals['ocspVals']) && $rVals['ocspVals'][0] instanceof CborBytes);

    return $rVals['ocspVals'][0]->bytes;
}

/** @param  list<ValidationStatus>  $statuses */
function spec095CkCodes(array $statuses): string
{
    return implode(',', array_map(static fn (ValidationStatus $s): string => $s->code->value, $statuses));
}

/** A small CBOR encoder for the test's own COSE_Sign1. */
function spec095CkCbor(mixed $value): string
{
    $head = static fn (int $major, int $n): string => match (true) {
        $n < 24 => pack('C', $major << 5 | $n),
        $n < 0x100 => pack('CC', $major << 5 | 24, $n),
        $n < 0x10000 => pack('Cn', $major << 5 | 25, $n),
        default => pack('CN', $major << 5 | 26, $n),
    };

    return match (true) {
        is_int($value) => $value >= 0 ? $head(0, $value) : $head(1, -1 - $value),
        is_string($value) => $head(3, strlen($value)).$value,
        $value instanceof CborBytes => $head(2, strlen($value->bytes)).$value->bytes,
        $value instanceof CborTag => $head(6, $value->number).spec095CkCbor($value->value),
        is_array($value) && array_is_list($value) => $head(4, count($value)).implode('', array_map(spec095CkCbor(...), $value)),
        is_array($value) => $head(5, count($value)).implode('', array_map(static fn (int|string $k, mixed $v): string => spec095CkCbor($k).spec095CkCbor($v), array_keys($value), $value)),
        default => throw new RuntimeException('cannot encode '.get_debug_type($value)),
    };
}

/** @return array{0: string, 1: non-empty-string} an Ed25519 did:jwk's identifier part and its secret key */
function spec095CkKey(): array
{
    $pair = sodium_crypto_sign_keypair();
    $jwk = (string) json_encode(['kty' => 'OKP', 'crv' => 'Ed25519', 'x' => rtrim(strtr(base64_encode(sodium_crypto_sign_publickey($pair)), '+/', '-_'), '=')]);

    return [rtrim(strtr(base64_encode($jwk), '+/', '-_'), '='), sodium_crypto_sign_secretkey($pair)];
}

it('amendment 41: one envelope check over two stores whose manifests share a label judges each by its own claim', function (): void {
    $stream = fopen(Corpus::fixtures().'/x509/x509-es256.png', 'rb');
    assert($stream !== false);
    $extracted = (new PngManifestStoreExtractor)->extract($stream);
    assert($extracted !== null);
    $sound = spec095CkManifest($extracted->bytes);
    // the copy: one byte of the claim's hash of c2pa.hash.data flipped, inside the claim only, so that the
    // identity's reference to it no longer matches; the label stays
    $entry = null;
    foreach ($sound->claim->createdAssertions as $uri) {
        if (str_ends_with($uri->url, 'c2pa.hash.data')) {
            $entry = $uri->hash->bytes;
        }
    }
    assert(is_string($entry));
    $claimAt = strpos($extracted->bytes, $sound->claimBytes());
    assert($claimAt !== false);
    $hashAt = strpos($sound->claimBytes(), $entry);
    assert($hashAt !== false);
    $copyBytes = $extracted->bytes;
    $copyBytes[$claimAt + $hashAt] = chr(ord($copyBytes[$claimAt + $hashAt]) ^ 0x01);
    $copy = spec095CkManifest($copyBytes);
    expect($copy->label)->toBe($sound->label);

    $alone = spec095CkCodes((new IdentityEnvelopeCheck)->check($copy, 'cawg.identity', $copy->assertions['cawg.identity']->data));
    $shared = new IdentityEnvelopeCheck;
    $shared->check($sound, 'cawg.identity', $sound->assertions['cawg.identity']->data);
    $after = spec095CkCodes($shared->check($copy, 'cawg.identity', $copy->assertions['cawg.identity']->data));

    expect($alone)->toContain('cawg.identity.assertion.mismatch')
        ->and($after)->toBe($alone);
})->group('SPEC-095');

it('amendment 41: one status list reader, one issuer, other keys: the list is read again under them', function (): void {
    [$identifier, $secret] = spec095CkKey();
    [$otherIdentifier] = spec095CkKey();
    $did = 'did:jwk:'.$identifier;
    $list = (string) json_encode([
        '@context' => ['https://www.w3.org/ns/credentials/v2'],
        'id' => SPEC095_CK_LIST,
        'type' => ['VerifiableCredential', 'BitstringStatusListCredential'],
        'issuer' => $did,
        'validFrom' => '2025-01-01T00:00:00Z',
        'credentialSubject' => ['id' => SPEC095_CK_LIST.'#list', 'type' => 'BitstringStatusList', 'statusPurpose' => 'revocation', 'encodedList' => 'u'.rtrim(strtr(base64_encode((string) gzencode(str_repeat("\0", 16_384))), '+/', '-_'), '=')],
    ], JSON_UNESCAPED_SLASHES);
    $protected = spec095CkCbor([1 => -8, 3 => 'application/vc']);
    $signature = sodium_crypto_sign_detached(spec095CkCbor(['Signature1', new CborBytes($protected), new CborBytes(''), new CborBytes($list)]), $secret);
    $lists = [SPEC095_CK_LIST => spec095CkCbor(new CborTag(18, [new CborBytes($protected), [], new CborBytes($list), new CborBytes($signature)]))];
    $entry = (object) ['id' => SPEC095_CK_LIST.'#7', 'type' => 'BitstringStatusListEntry', 'statusPurpose' => 'revocation', 'statusListIndex' => '7', 'statusListCredential' => SPEC095_CK_LIST];

    $reader = new BitstringStatusList;
    [$first] = $reader->status($entry, $lists, $did, [DidJwk::publicKey($identifier)], SPEC095_CK_AT);
    [$alone] = (new BitstringStatusList)->status($entry, $lists, $did, [DidJwk::publicKey($otherIdentifier)], SPEC095_CK_AT);
    [$again] = $reader->status($entry, $lists, $did, [DidJwk::publicKey($otherIdentifier)], SPEC095_CK_AT);

    expect($first)->toBe(StatusCode::CawgIcaCredentialNotRevoked)
        ->and($alone)->toBe(StatusCode::CawgIcaRevocationUnavailable)
        ->and($again)->toBe($alone);
})->group('SPEC-095');

it('amendment 41: one X.509 check, two lists of store responses of one length: the second is read for itself', function (string $file): void {
    $identity = spec095CkStore('x509/x509-ocsp-nostamp.png')->active->assertions['cawg.identity'];
    $signature = X509IdentityCheck::signatureOf($identity->data);
    assert($signature !== null);
    $payload = X509IdentityCheck::signerPayloadBytes($identity->box->contentBoxes()[0]->data);
    $settings = TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures().'/x509/x509-cawg.settings.json'));
    $at = (new DateTimeImmutable('2027-06-01T00:00:00Z'))->getTimestamp();
    $from = 'self#jumbf=/c2pa/x/c2pa.assertions/c2pa.certificate-status';
    $check = new X509IdentityCheck;

    $check->check('u', 'cawg.identity', $payload, $signature, $settings, $at, null, false, false, [[SPEC095_CK_JUNK, $from]]);
    $codes = spec095CkCodes($check->check('u', 'cawg.identity', $payload, $signature, $settings, $at, null, false, false, [[spec095CkStapled($file), $from]]));

    expect($codes)->toContain('cawg.identity.credential_revoked');
})->with(['the leaf revoked' => 'x509/x509-ocsp-revoked.png', 'the intermediate revoked' => 'x509/x509-ocsp-ca.png'])->group('SPEC-096');

it('amendment 41: one OCSP memo, two lists of store responses of one length: the second is read for itself', function (): void {
    $store = spec095CkStore('revocation/cs-revoked.png');
    $responses = OcspCheck::assertionResponses($store);
    assert($responses !== []);
    $junk = array_map(static fn (array $r): array => [SPEC095_CK_JUNK, $r[1]], $responses);
    $memo = new OcspMemo;
    $codes = [];
    foreach ($store->manifests as $manifest) {
        $cose = CoseSign1::ofManifest($manifest);
        $chain = Certificate::chainOf($cose);
        (new OcspCheck)->checkWithEvidence($cose->unprotected, $chain, null, 'u', $junk, null, null, false, true, $memo);
        $codes[] = spec095CkCodes((new OcspCheck)->checkWithEvidence($cose->unprotected, $chain, null, 'u', $responses, null, null, false, true, $memo)[0]);
    }

    expect(implode(',', $codes))->toContain('signingCredential.ocsp.revoked');
})->group('SPEC-066');
