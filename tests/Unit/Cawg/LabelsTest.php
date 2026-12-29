<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cawg\CawgException;
use Provemark\C2paVerifier\Cawg\IcaCredentialCheck;
use Provemark\C2paVerifier\Cawg\IdentityAssertion;
use Provemark\C2paVerifier\Cbor\CborBytes;

/*
 * SPEC-095 amendment 38 (step 690): CAWG 1.4 §5.3 labels. A verified identity's `type` and `method` (§8.1.2.5) and
 * a role (§5.1.2) other than the ones CAWG defines "MAY be used ... subject to the restrictions described in" §5.3:
 * a namespaced label by its ABNF, `__` reserved, and a `cawg.` label CAWG 1.4 does not define reserved ("MUST NOT
 * be assigned by any other entity"). §8.1.2.5: the username of a cawg.social_media identity and the address of a
 * cawg.crypto_wallet one "MUST be the unique alphanumeric string".
 */

/**
 * @param  array<string, mixed>  $identity
 * @return string the first fault §8.1.2.5 finds in a verified identity, by the check's own rule; '' for none
 */
function spec095LabelFault(array $identity): string
{
    $fault = new ReflectionMethod(IcaCredentialCheck::class, 'identityFault');

    $value = $fault->invoke(null, json_decode((string) json_encode($identity)));
    assert($value === null || is_string($value));

    return (string) $value;
}

/**
 * @param  array<string, mixed>  $extra
 * @return array<string, mixed>
 */
function spec095LabelIdentity(string $type, array $extra = []): array
{
    return array_replace(['type' => $type, 'verifiedAt' => '2025-01-01T00:00:00Z', 'provider' => ['name' => 'P'], 'name' => 'N', 'username' => 'u1', 'address' => 'a1', 'uri' => 'https://example.org'], $extra);
}

/**
 * @param  list<string>  $roles
 * @return array<string, mixed>
 */
function spec095LabelRoles(array $roles): array
{
    return [
        'signer_payload' => [
            'referenced_assertions' => [['url' => 'self#jumbf=c2pa.assertions/c2pa.hash.data', 'hash' => new CborBytes(str_repeat("\x01", 32))]],
            'sig_type' => 'cawg.identity_claims_aggregation',
            'role' => $roles,
        ],
        'signature' => new CborBytes('sig'),
        'pad1' => new CborBytes("\0\0\0"),
    ];
}

it('amendment 38: a type that is a §5.3 label, CAWG\'s or an entity\'s, is accepted', function (string $type): void {
    expect(spec095LabelFault(spec095LabelIdentity($type)))->toBe('');
})->with(['cawg.web_site', 'cawg.affiliation', 'com.litware.employee', 'net.fineartschool.alumni-2024', '3m.badge_holder'])->group('SPEC-095');

it('amendment 38: a type that is no §5.3 label, or a cawg. label CAWG 1.4 does not define, is a fault', function (string $type): void {
    expect(spec095LabelFault(spec095LabelIdentity($type)))->toContain('type');
})->with(['website', 'cawg', 'cawg.website', 'CAWG.web_site', 'com.litware.', '.com.litware', 'com..litware', 'com.lit ware', 'com.-litware', 'com.lit__ware', 'com.litwäre'])->group('SPEC-095');

it('amendment 38: a method is held to the same rule', function (): void {
    expect(spec095LabelFault(spec095LabelIdentity('cawg.web_site', ['method' => 'cawg.dns_record'])))->toBe('')
        ->and(spec095LabelFault(spec095LabelIdentity('cawg.web_site', ['method' => 'cawg.federated_login'])))->toBe('')
        ->and(spec095LabelFault(spec095LabelIdentity('cawg.web_site', ['method' => 'org.example.phone_call'])))->toBe('')
        ->and(spec095LabelFault(spec095LabelIdentity('cawg.web_site', ['method' => 'cawg.phone'])))->toContain('method')
        ->and(spec095LabelFault(spec095LabelIdentity('cawg.web_site', ['method' => 'by phone'])))->toContain('method');
})->group('SPEC-095');

it('amendment 38: the username of a social media identity and the address of a crypto wallet are alphanumeric', function (): void {
    expect(spec095LabelFault(spec095LabelIdentity('cawg.social_media', ['username' => 'testuser23'])))->toBe('')
        ->and(spec095LabelFault(spec095LabelIdentity('cawg.crypto_wallet', ['address' => 'fa64ef445f994138bdeb9baac6ce1e16'])))->toBe('')
        ->and(spec095LabelFault(spec095LabelIdentity('cawg.social_media', ['username' => 'test_user'])))->toContain('username')
        ->and(spec095LabelFault(spec095LabelIdentity('cawg.social_media', ['username' => 'tëst'])))->toContain('username')
        ->and(spec095LabelFault(spec095LabelIdentity('cawg.crypto_wallet', ['address' => '0x12ab'])))->toBe('')
        ->and(spec095LabelFault(spec095LabelIdentity('cawg.crypto_wallet', ['address' => 'bc1q 12'])))->toContain('address')
        // the rule is the type's: a username of another type is any non-empty text
        ->and(spec095LabelFault(spec095LabelIdentity('cawg.affiliation', ['username' => 'test_user'])))->toBe('');
})->group('SPEC-095');

it('amendment 42: a role outside §5.3 is the writer\'s fault, not invalid CBOR: it is kept as written', function (): void {
    // §9: cawg.identity.cbor.invalid is for an assertion that breaks the CDDL `identity` rule, whose role is any
    // non-empty text; the label rule of §5.3 binds whoever writes a role, and no validation step names it
    expect(IdentityAssertion::fromData(spec095LabelRoles(['cawg.creator', 'cawg.translator', 'com.example.photographer']))->roles)->toBe(['cawg.creator', 'cawg.translator', 'com.example.photographer'])
        ->and(IdentityAssertion::fromData(spec095LabelRoles(['photographer']))->roles)->toBe(['photographer'])
        ->and(IdentityAssertion::fromData(spec095LabelRoles(['cawg.creator', 'cawg.author']))->roles)->toBe(['cawg.creator', 'cawg.author'])
        ->and(static fn () => IdentityAssertion::fromData(spec095LabelRoles([''])))->toThrow(CawgException::class);
})->group('SPEC-095');
