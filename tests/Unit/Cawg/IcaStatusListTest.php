<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cawg\BitstringStatusList;
use Provemark\C2paVerifier\Cawg\IcaCredentialCheck;
use Provemark\C2paVerifier\Cbor\CborBytes;
use Provemark\C2paVerifier\Cbor\CborTag;
use Provemark\C2paVerifier\Cose\SignatureVerifier;
use Provemark\C2paVerifier\Report\StatusCode;
use Provemark\C2paVerifier\Report\ValidationStatus;

/*
 * SPEC-095 AC18 (amendment 15, step 653): a status list credential the caller gives (CAWG Identity Assertion 1.4
 * §8.1.5.2.7; W3C Bitstring Status List 1.0 §3.2). Signed by the credential's own issuer as a COSE_Sign1, valid at
 * the validation time, for revocation, at least 131,072 entries: the bit at statusListIndex is
 * cawg.ica.credential.not_revoked (0) or cawg.ica.credential.revoked (1, and validation stops). Anything else is
 * cawg.ica.revocation.unavailable; a statusSize other than 1 unsupported. The lists and keys are made by the test
 * (sodium, gzencode) and thrown away; c2pa-rs checks no revocation, so there is nothing to compare with.
 */

const SPEC095_SL_URL = 'self#jumbf=/c2pa/urn:c2pa:step-653/c2pa.assertions/cawg.identity';
const SPEC095_SL_AT = 1_766_145_600;   // 2025-12-19T12:00:00Z
const SPEC095_SL_HASH = 'a hash of thirty-two bytes, here.';
const SPEC095_SL_LIST = 'https://example.org/status/1';

/** A small CBOR encoder for the test's own COSE_Sign1. */
function spec095SlCbor(mixed $value): string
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
        $value instanceof CborTag => $head(6, $value->number).spec095SlCbor($value->value),
        is_array($value) && array_is_list($value) => $head(4, count($value)).implode('', array_map(spec095SlCbor(...), $value)),
        is_array($value) => $head(5, count($value)).implode('', array_map(static fn (int|string $k, mixed $v): string => spec095SlCbor($k).spec095SlCbor($v), array_keys($value), $value)),
        default => throw new RuntimeException('cannot encode '.get_debug_type($value)),
    };
}

/** @return array{0: string, 1: non-empty-string} an Ed25519 did:jwk and its secret key, made now */
function spec095SlIssuer(): array
{
    $pair = sodium_crypto_sign_keypair();
    $jwk = (string) json_encode(['kty' => 'OKP', 'crv' => 'Ed25519', 'x' => rtrim(strtr(base64_encode(sodium_crypto_sign_publickey($pair)), '+/', '-_'), '=')]);

    return ['did:jwk:'.rtrim(strtr(base64_encode($jwk), '+/', '-_'), '='), sodium_crypto_sign_secretkey($pair)];
}

/**
 * A COSE_Sign1 over $json, signed with Ed25519.
 *
 * @param  non-empty-string  $secret
 */
function spec095SlCose(string $json, string $secret, string $contentType = 'application/vc', bool $break = false): string
{
    $protected = spec095SlCbor([1 => -8, 3 => $contentType]);
    $signature = sodium_crypto_sign_detached(spec095SlCbor(['Signature1', new CborBytes($protected), new CborBytes(''), new CborBytes($json)]), $secret);
    if ($break) {
        $signature[0] = chr(ord($signature[0]) ^ 1);
    }

    return spec095SlCbor(new CborTag(18, [new CborBytes($protected), [], new CborBytes($json), new CborBytes($signature)]));
}

/** @return array<string, mixed> a credentialStatus entry for revocation in the list at $list */
function spec095SlEntry(string $index = '94567', string $list = SPEC095_SL_LIST): array
{
    return ['id' => $list.'#'.$index, 'type' => 'BitstringStatusListEntry', 'statusPurpose' => 'revocation', 'statusListIndex' => $index, 'statusListCredential' => $list];
}

/** Multibase base64url (no padding) of the GZIP stream of $bits (W3C Bitstring Status List 1.0 §2.2). */
function spec095SlEncode(string $bits): string
{
    return 'u'.rtrim(strtr(base64_encode((string) gzencode($bits)), '+/', '-_'), '=');
}

/**
 * $bytes zero bytes with each bit of $set turned on, index 0 the left-most bit of the first byte.
 *
 * @param  list<int>  $set
 */
function spec095SlBits(array $set, int $bytes = 16_384): string
{
    $bits = str_repeat("\0", $bytes);
    foreach ($set as $i) {
        $bits[intdiv($i, 8)] = pack('C', ord($bits[intdiv($i, 8)]) | (0x80 >> ($i % 8)));
    }

    return $bits;
}

/**
 * A change to the list's credentialSubject: $key set to $value, or removed.
 *
 * @return Closure(array<string, mixed>): array<mixed>
 */
function spec095SlSubject(string $key, mixed $value, bool $unset = false): Closure
{
    return static function (array $l) use ($key, $value, $unset): array {
        $subject = $l['credentialSubject'];
        assert(is_array($subject));
        if ($unset) {
            unset($subject[$key]);
        } else {
            $subject[$key] = $value;
        }
        $l['credentialSubject'] = $subject;

        return $l;
    };
}

/**
 * A status list credential (W3C Bitstring Status List 1.0 §2.2) as JSON, with $change applied to its array.
 *
 * @param  string|array<string, string>  $issuer
 * @param  list<int>  $set
 * @param  (Closure(array<string, mixed>): array<mixed>)|null  $change
 */
function spec095SlListJson(string|array $issuer, array $set = [], ?Closure $change = null): string
{
    $list = [
        '@context' => ['https://www.w3.org/ns/credentials/v2'],
        'id' => SPEC095_SL_LIST,
        'type' => ['VerifiableCredential', 'BitstringStatusListCredential'],
        'issuer' => $issuer,
        'validFrom' => '2025-01-01T00:00:00Z',
        'credentialSubject' => ['id' => SPEC095_SL_LIST.'#list', 'type' => 'BitstringStatusList', 'statusPurpose' => 'revocation', 'encodedList' => spec095SlEncode(spec095SlBits($set))],
    ];

    return (string) json_encode($change === null ? $list : $change($list), JSON_UNESCAPED_SLASHES);
}

/**
 * The codes of a credential by $did with $status as its credentialStatus, checked with $lists given.
 *
 * @param  non-empty-string  $secret
 * @param  array<string, string>  $lists
 * @return list<ValidationStatus>
 */
function spec095SlStatuses(string $did, string $secret, mixed $status, array $lists, bool $wrongAsset = false, ?IcaCredentialCheck $check = null): array
{
    $credential = [
        '@context' => ['https://www.w3.org/ns/credentials/v2', 'https://cawg.io/identity/1.1/ica/context/'],
        'type' => ['VerifiableCredential', 'IdentityClaimsAggregationCredential'],
        'issuer' => $did,
        'validFrom' => '2025-01-01T00:00:00Z',
        'credentialSubject' => [
            'verifiedIdentities' => [['type' => 'cawg.web_site', 'uri' => 'https://example.org', 'verifiedAt' => '2024-12-01T10:00:00Z', 'provider' => ['name' => 'Example']]],
            'c2paAsset' => [
                'referenced_assertions' => [['url' => 'self#jumbf=c2pa.assertions/c2pa.hash.data', 'hash' => base64_encode($wrongAsset ? strrev(SPEC095_SL_HASH) : SPEC095_SL_HASH)]],
                'sig_type' => 'cawg.identity_claims_aggregation',
            ],
        ],
        'credentialStatus' => $status,
    ];
    $signerPayload = [
        'referenced_assertions' => [['url' => 'self#jumbf=c2pa.assertions/c2pa.hash.data', 'hash' => new CborBytes(SPEC095_SL_HASH)]],
        'sig_type' => 'cawg.identity_claims_aggregation',
    ];

    return ($check ?? new IcaCredentialCheck)->check(SPEC095_SL_URL, 'cawg.identity', $signerPayload, spec095SlCose((string) json_encode($credential, JSON_UNESCAPED_SLASHES), $secret), SPEC095_SL_AT, null, [$did], statusLists: $lists);
}

/**
 * @param  non-empty-string  $secret
 * @param  array<string, string>  $lists
 * @return list<string>
 */
function spec095SlCodes(string $did, string $secret, mixed $status, array $lists, bool $wrongAsset = false, ?IcaCredentialCheck $check = null): array
{
    return array_map(static fn (ValidationStatus $s): string => $s->code->value, spec095SlStatuses($did, $secret, $status, $lists, $wrongAsset, $check));
}

/** @param list<ValidationStatus> $statuses */
function spec095SlExplanation(array $statuses, StatusCode $code): string
{
    foreach ($statuses as $status) {
        if ($status->code === $code) {
            return $status->explanation;
        }
    }

    return '';
}

it('AC18: a list signed by the issuer with the bit at the index unset is credential.not_revoked, a success, and the credential passes', function (): void {
    [$did, $secret] = spec095SlIssuer();
    $statuses = spec095SlStatuses($did, $secret, spec095SlEntry(), [SPEC095_SL_LIST => spec095SlCose(spec095SlListJson($did, [94566, 94568]), $secret)]);

    expect(array_map(static fn (ValidationStatus $s): string => $s->code->value, $statuses))->toBe(['cawg.ica.credential.not_revoked', 'cawg.ica.credential_valid', 'cawg.identity.trusted'])
        ->and(StatusCode::CawgIcaCredentialNotRevoked->isSuccess())->toBeTrue()
        ->and(spec095SlExplanation($statuses, StatusCode::CawgIcaCredentialNotRevoked))->toContain('94567')->toContain('§8.1.5.2.7');
})->group('SPEC-095');

it('AC18: the bit at the index set is credential.revoked, a failure, and validation stops (§8.1.5.2.7 SHOULD NOT continue)', function (): void {
    [$did, $secret] = spec095SlIssuer();
    $lists = [SPEC095_SL_LIST => spec095SlCose(spec095SlListJson($did, [94567]), $secret)];
    $statuses = spec095SlStatuses($did, $secret, spec095SlEntry(), $lists);

    expect(array_map(static fn (ValidationStatus $s): string => $s->code->value, $statuses))->toBe(['cawg.ica.credential.revoked', 'cawg.identity.credential_revoked'])
        ->and(StatusCode::CawgIcaCredentialRevoked->isFailure())->toBeTrue()
        ->and(spec095SlExplanation($statuses, StatusCode::CawgIcaCredentialRevoked))->toContain('revoked')->toContain('94567');
    // a binding that does not match is not reached after revoked; it is when the credential is not revoked
    expect(spec095SlCodes($did, $secret, spec095SlEntry(), $lists, true))->toBe(['cawg.ica.credential.revoked', 'cawg.identity.credential_revoked'])
        ->and(spec095SlCodes($did, $secret, spec095SlEntry('94566'), $lists, true))->toBe(['cawg.ica.credential.not_revoked', 'cawg.ica.signer_payload.mismatch']);
})->group('SPEC-095');

it('AC18: index 0 is the left-most bit of the first byte (W3C Bitstring Status List 1.0 §2.2)', function (int $index, string $expected): void {
    [$did, $secret] = spec095SlIssuer();
    $list = spec095SlListJson($did, change: spec095SlSubject('encodedList', spec095SlEncode("\x80\x01".str_repeat("\0", 16_381)."\x01")));

    expect(spec095SlCodes($did, $secret, spec095SlEntry((string) $index), [SPEC095_SL_LIST => spec095SlCose($list, $secret)])[0])->toBe($expected);
})->with([
    [0, 'cawg.ica.credential.revoked'],
    [1, 'cawg.ica.credential.not_revoked'],
    [7, 'cawg.ica.credential.not_revoked'],
    [15, 'cawg.ica.credential.revoked'],
    [131_071, 'cawg.ica.credential.revoked'],
    [131_070, 'cawg.ica.credential.not_revoked'],
])->group('SPEC-095');

it('AC18: a list that is not given for the entry\'s URL is unavailable', function (): void {
    [$did, $secret] = spec095SlIssuer();
    $list = spec095SlCose(spec095SlListJson($did), $secret);

    expect(spec095SlCodes($did, $secret, spec095SlEntry(), ['https://example.org/status/2' => $list]))->toBe(['cawg.ica.revocation.unavailable', 'cawg.identity.network_traffic_blocked'])   // amendment 27
        ->and(spec095SlCodes($did, $secret, spec095SlEntry(), []))->toBe(['cawg.ica.revocation.unavailable', 'cawg.identity.network_traffic_blocked']);
})->group('SPEC-095');

it('AC18 (decision 2): a list whose signature does not verify with the issuer\'s key, or of another issuer, is unavailable', function (): void {
    [$did, $secret] = spec095SlIssuer();
    [$other, $otherSecret] = spec095SlIssuer();
    $codes = static fn (string $list): array => spec095SlCodes($did, $secret, spec095SlEntry(), [SPEC095_SL_LIST => $list]);

    expect($codes(spec095SlCose(spec095SlListJson($did), $secret, break: true)))->toBe(['cawg.ica.revocation.unavailable'])
        // the issuer's DID, signed by another key
        ->and($codes(spec095SlCose(spec095SlListJson($did), $otherSecret)))->toBe(['cawg.ica.revocation.unavailable'])
        // another issuer, signed by its own key: sound, but not the credential's issuer
        ->and($codes(spec095SlCose(spec095SlListJson($other), $otherSecret)))->toBe(['cawg.ica.revocation.unavailable'])
        // the issuer's key, but the list names another issuer: decision 2 takes the issuer's own lists only
        ->and($codes(spec095SlCose(spec095SlListJson($other), $secret)))->toBe(['cawg.ica.revocation.unavailable'])
        // the issuer as an object with its id counts the same
        ->and($codes(spec095SlCose(spec095SlListJson(['id' => $did, 'name' => 'Example']), $secret)))->toBe(['cawg.ica.credential.not_revoked', 'cawg.ica.credential_valid', 'cawg.identity.trusted'])
        // not the COSE_Sign1 of §3.6, or another content type
        ->and($codes(spec095SlListJson($did)))->toBe(['cawg.ica.revocation.unavailable'])
        ->and($codes(spec095SlCose(spec095SlListJson($did), $secret, 'application/json')))->toBe(['cawg.ica.revocation.unavailable']);
    expect(spec095SlExplanation(spec095SlStatuses($did, $secret, spec095SlEntry(), [SPEC095_SL_LIST => spec095SlCose(spec095SlListJson($other), $secret)]), StatusCode::CawgIcaRevocationUnavailable))->toContain('issuer is not the credential\'s issuer');
})->group('SPEC-095');

it('AC18 (decision 3): a list outside its validity at the validation time is unavailable', function (array $change): void {
    [$did, $secret] = spec095SlIssuer();
    $list = spec095SlListJson($did, [94567], static fn (array $l): array => array_merge($l, $change));

    expect(spec095SlCodes($did, $secret, spec095SlEntry(), [SPEC095_SL_LIST => spec095SlCose($list, $secret)]))->toBe(['cawg.ica.revocation.unavailable']);
})->with([
    'validFrom after it' => [['validFrom' => '2025-12-19T12:00:01Z']],
    'validUntil before it' => [['validUntil' => '2025-12-19T11:59:59Z']],
    'validFrom not a date-time' => [['validFrom' => '2025-01-01']],
    'validUntil not a date-time' => [['validUntil' => 20_260_101]],
])->group('SPEC-095');

it('AC18: a list valid at the validation time, its validUntil included, is read', function (): void {
    [$did, $secret] = spec095SlIssuer();
    $list = spec095SlListJson($did, [94567], static fn (array $l): array => $l + ['validUntil' => '2025-12-19T12:00:00Z']);

    expect(spec095SlCodes($did, $secret, spec095SlEntry(), [SPEC095_SL_LIST => spec095SlCose($list, $secret)]))->toBe(['cawg.ica.credential.revoked', 'cawg.identity.credential_revoked']);
})->group('SPEC-095');

it('AC18: a list that is not a revocation list of the spec\'s shape is unavailable', function (Closure $change): void {
    [$did, $secret] = spec095SlIssuer();

    expect(spec095SlCodes($did, $secret, spec095SlEntry(), [SPEC095_SL_LIST => spec095SlCose(spec095SlListJson($did, change: $change), $secret)]))->toBe(['cawg.ica.revocation.unavailable']);
})->with([
    'data model 1.1' => [static fn (array $l): array => array_merge($l, ['@context' => ['https://www.w3.org/2018/credentials/v1']])],
    'no BitstringStatusListCredential type' => [static fn (array $l): array => array_merge($l, ['type' => ['VerifiableCredential']])],
    'another subject type' => [spec095SlSubject('type', 'StatusList2021')],
    'for suspension' => [spec095SlSubject('statusPurpose', 'suspension')],
    'no encodedList' => [spec095SlSubject('encodedList', null, true)],
    'encodedList without the u prefix' => [spec095SlSubject('encodedList', substr(spec095SlEncode(spec095SlBits([])), 1))],
    'encodedList with padding' => [spec095SlSubject('encodedList', spec095SlEncode(spec095SlBits([])).'=')],
    'encodedList in base64, not base64url' => [spec095SlSubject('encodedList', 'u'.base64_encode((string) gzencode(str_repeat("\xfb\xff", 8_192))))],
    'not GZIP' => [spec095SlSubject('encodedList', 'u'.rtrim(strtr(base64_encode(str_repeat("\0", 16_384)), '+/', '-_'), '='))],
    'shorter than 131,072 entries' => [spec095SlSubject('encodedList', spec095SlEncode(str_repeat("\0", 16_383)))],
    'not JSON' => [static fn (array $l): array => ['not' => "\xff"]],
])->group('SPEC-095');

it('AC18: a list for revocation among other purposes is read (§3.2 step 5)', function (): void {
    [$did, $secret] = spec095SlIssuer();
    $list = spec095SlListJson($did, [94567], spec095SlSubject('statusPurpose', ['suspension', 'revocation']));

    expect(spec095SlCodes($did, $secret, spec095SlEntry(), [SPEC095_SL_LIST => spec095SlCose($list, $secret)]))->toBe(['cawg.ica.credential.revoked', 'cawg.identity.credential_revoked']);
})->group('SPEC-095');

it('AC18: an index outside the list, or not a base-10 integer string, is unavailable', function (mixed $index): void {
    [$did, $secret] = spec095SlIssuer();
    $entry = spec095SlEntry();
    $entry['statusListIndex'] = $index;

    expect(spec095SlCodes($did, $secret, $entry, [SPEC095_SL_LIST => spec095SlCose(spec095SlListJson($did), $secret)]))->toBe(['cawg.ica.revocation.unavailable']);
})->with([
    'just past the end' => ['131072'],
    'far past the end' => ['99999999999999999999999'],
    'a sign' => ['-1'],
    'a leading zero' => ['01'],
    'an exponent' => ['1e3'],
    'an integer, not a string' => [5],
    'empty' => [''],
])->group('SPEC-095');

it('AC18: a statusSize of 1 is read, any other is unsupported (§1.3)', function (): void {
    [$did, $secret] = spec095SlIssuer();
    $lists = [SPEC095_SL_LIST => spec095SlCose(spec095SlListJson($did), $secret)];

    expect(spec095SlCodes($did, $secret, spec095SlEntry() + ['statusSize' => 1], $lists))->toBe(['cawg.ica.credential.not_revoked', 'cawg.ica.credential_valid', 'cawg.identity.trusted'])
        ->and(spec095SlCodes($did, $secret, spec095SlEntry() + ['statusSize' => 2], $lists))->toBe(['cawg.ica.revocation.unsupported'])
        ->and(spec095SlCodes($did, $secret, spec095SlEntry() + ['statusSize' => '1'], $lists))->toBe(['cawg.ica.revocation.unsupported']);
})->group('SPEC-095');

it('AC18: credential_valid needs every revocation entry not_revoked', function (): void {
    [$did, $secret] = spec095SlIssuer();
    $lists = [SPEC095_SL_LIST => spec095SlCose(spec095SlListJson($did), $secret)];

    expect(spec095SlCodes($did, $secret, [spec095SlEntry(), spec095SlEntry('5', 'https://example.org/status/2')], $lists))->toBe(['cawg.ica.credential.not_revoked', 'cawg.ica.revocation.unavailable', 'cawg.identity.network_traffic_blocked']);
})->group('SPEC-095');

it('AC18: the bounds: a given list over MAX_LIST_BYTES, a bitstring over MAX_BITSTRING_BYTES, are unavailable', function (): void {
    [$did, $secret] = spec095SlIssuer();
    $big = spec095SlListJson($did, change: static fn (array $l): array => $l + ['padding' => str_repeat('x', BitstringStatusList::MAX_LIST_BYTES)]);
    $bomb = spec095SlListJson($did, change: spec095SlSubject('encodedList', spec095SlEncode(str_repeat("\0", BitstringStatusList::MAX_BITSTRING_BYTES + 1))));
    $largest = spec095SlListJson($did, change: spec095SlSubject('encodedList', spec095SlEncode(str_repeat("\0", BitstringStatusList::MAX_BITSTRING_BYTES - 1)."\x01")));

    expect(spec095SlCodes($did, $secret, spec095SlEntry(), [SPEC095_SL_LIST => spec095SlCose($big, $secret)]))->toBe(['cawg.ica.revocation.unavailable'])
        ->and(spec095SlCodes($did, $secret, spec095SlEntry(), [SPEC095_SL_LIST => spec095SlCose($bomb, $secret)]))->toBe(['cawg.ica.revocation.unavailable'])
        ->and(spec095SlCodes($did, $secret, spec095SlEntry((string) (BitstringStatusList::MAX_BITSTRING_BYTES * 8 - 1)), [SPEC095_SL_LIST => spec095SlCose($largest, $secret)]))->toBe(['cawg.ica.credential.revoked', 'cawg.identity.credential_revoked']);
})->group('SPEC-095');

it('AC18 (decision 1): without ext-zlib a list cannot be read, so it is unavailable', function (): void {
    [$did, $secret] = spec095SlIssuer();
    $check = new IcaCredentialCheck(statusLists: new BitstringStatusList(new SignatureVerifier, gzip: false));
    $statuses = spec095SlStatuses($did, $secret, spec095SlEntry(), [SPEC095_SL_LIST => spec095SlCose(spec095SlListJson($did, [94567]), $secret)], check: $check);

    expect(array_map(static fn (ValidationStatus $s): string => $s->code->value, $statuses))->toBe(['cawg.ica.revocation.unavailable'])
        ->and(spec095SlExplanation($statuses, StatusCode::CawgIcaRevocationUnavailable))->toContain('ext-zlib');
})->group('SPEC-095');

it('AC19 (amendment 16): a list whose own id is another URL is unavailable; one without an id is taken as named', function (): void {
    [$did, $secret] = spec095SlIssuer();
    $other = 'https://example.org/status/2';
    // the list's id is SPEC095_SL_LIST, given for an entry that names another URL
    $statuses = spec095SlStatuses($did, $secret, spec095SlEntry('94567', $other), [$other => spec095SlCose(spec095SlListJson($did, [94567]), $secret)]);
    $withoutId = spec095SlListJson($did, [94567], static function (array $l): array {
        unset($l['id']);

        return $l;
    });

    expect(array_map(static fn (ValidationStatus $s): string => $s->code->value, $statuses))->toBe(['cawg.ica.revocation.unavailable'])
        ->and(spec095SlExplanation($statuses, StatusCode::CawgIcaRevocationUnavailable))->toContain('id')
        ->and(spec095SlCodes($did, $secret, spec095SlEntry('94567', $other), [$other => spec095SlCose($withoutId, $secret)]))->toBe(['cawg.ica.credential.revoked', 'cawg.identity.credential_revoked'])
        // an id that is not a string is not the URL either
        ->and(spec095SlCodes($did, $secret, spec095SlEntry(), [SPEC095_SL_LIST => spec095SlCose(spec095SlListJson($did, [94567], static fn (array $l): array => array_merge($l, ['id' => [SPEC095_SL_LIST]])), $secret)]))->toBe(['cawg.ica.revocation.unavailable']);
})->group('SPEC-095');

it('AC18 (amendment 26): many entries naming one status list read it once', function (): void {
    [$did, $secret] = spec095SlIssuer();
    $lists = [SPEC095_SL_LIST => spec095SlCose(spec095SlListJson($did, [7], static function (array $l): array {
        $subject = $l['credentialSubject'];
        assert(is_array($subject));
        $subject['encodedList'] = spec095SlEncode(spec095SlBits([7], 2_000_000));   // near MAX_BITSTRING_BYTES

        return [...$l, 'credentialSubject' => $subject];
    }), $secret)];
    $entries = array_map(static fn (int $i): array => spec095SlEntry((string) (1000 + $i)), range(1, 300)   /* about 60 KB of entries, within MAX_CREDENTIAL_BYTES */);
    $start = hrtime(true);
    $codes = array_map(static fn (ValidationStatus $s): string => $s->code->value, spec095SlStatuses($did, $secret, $entries, $lists));
    $seconds = (hrtime(true) - $start) / 1e9;

    expect($codes)->toContain('cawg.ica.credential.not_revoked')
        ->and($seconds)->toBeLessThan(0.1);   // 0.27 s before the list was read once (measured)
    // the cache never carries one entry's answer to another: index 7 is set in the same list
    $revoked = array_map(static fn (ValidationStatus $s): string => $s->code->value, spec095SlStatuses($did, $secret, [spec095SlEntry('1001'), spec095SlEntry('7')], $lists));
    expect($revoked)->toContain('cawg.ica.credential.revoked');
})->group('SPEC-095');

it('AC18 (amendment 29): a revoked credential is cawg.identity.credential_revoked too, as an X.509 one is', function (): void {
    [$did, $secret] = spec095SlIssuer();
    $lists = [SPEC095_SL_LIST => spec095SlCose(spec095SlListJson($did, [94567]), $secret)];
    $statuses = spec095SlStatuses($did, $secret, spec095SlEntry(), $lists);
    $revoked = array_values(array_filter($statuses, static fn (ValidationStatus $s): bool => $s->code->value === 'cawg.identity.credential_revoked'));

    expect(array_map(static fn (ValidationStatus $s): string => $s->code->value, $statuses))->toBe(['cawg.ica.credential.revoked', 'cawg.identity.credential_revoked'])
        ->and($revoked[0]->code->isFailure())->toBeTrue()
        ->and($revoked[0]->url)->toBe(SPEC095_SL_URL);
    // not revoked: neither
    $good = array_map(static fn (ValidationStatus $s): string => $s->code->value, spec095SlStatuses($did, $secret, spec095SlEntry(), [SPEC095_SL_LIST => spec095SlCose(spec095SlListJson($did), $secret)]));
    expect($good)->not->toContain('cawg.identity.credential_revoked');
})->group('SPEC-095');
