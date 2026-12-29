<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cawg\IcaCredentialCheck;
use Provemark\C2paVerifier\Verifier\IdentityReports;

/*
 * SPEC-095 amendment 44 (step 703): a verified identity's provider.name "MUST be a natural language string" (CAWG
 * 1.4 §8.1.2.5): one string, or a map read as VC data model §11.1 (a language value object, or a language map),
 * non-empty for every language. An array of language value objects is no map, and stays refused.
 */

/** The fault §8.1.2.5 finds in a web site identity whose provider name is $name; '' for none. */
function spec095NameFault(mixed $name): string
{
    $identity = ['type' => 'cawg.web_site', 'uri' => 'https://example.org', 'verifiedAt' => '2025-01-01T00:00:00Z', 'provider' => ['id' => 'https://provider.example', 'name' => $name]];
    $value = (new ReflectionMethod(IcaCredentialCheck::class, 'identityFault'))->invoke(null, json_decode((string) json_encode($identity)));
    assert($value === null || is_string($value));

    return (string) $value;
}

it('amendment 44: a provider name as one string, a language value object or a language map is a natural language string', function (mixed $name): void {
    expect(spec095NameFault($name))->toBe('');
})->with([
    'a string' => ['Example Provider'],
    'a language value object' => [['@value' => 'Voorbeeldaanbieder', '@language' => 'nl']],
    'with a direction' => [['@value' => 'مزود', '@language' => 'ar', '@direction' => 'rtl']],
    'without a language' => [['@value' => 'Example']],
    'a region and a script' => [['@value' => 'Example', '@language' => 'zh-Hant-TW']],
    'a language map' => [['en' => 'Example Provider', 'nl' => 'Voorbeeldaanbieder', 'es-419' => 'Proveedor']],
])->group('SPEC-095');

it('amendment 44: anything else is no natural language string, and the identity is refused', function (mixed $name): void {
    expect(spec095NameFault($name))->toContain('provider without a name');
})->with([
    'an empty string' => [''],
    'an empty @value' => [['@value' => '', '@language' => 'en']],
    'no @value' => [['@language' => 'en']],
    'a @value that is no string' => [['@value' => 7]],
    'another key' => [['@value' => 'Example', '@language' => 'en', 'label' => 'x']],
    'a malformed language' => [['@value' => 'Example', '@language' => 'not a tag']],
    'a direction not ltr or rtl' => [['@value' => 'Example', '@direction' => 'up']],
    'an empty language map value' => [['en' => 'Example', 'nl' => '']],
    'a language map key that is no tag' => [['en_GB' => 'Example']],
    'a language map value that is no string' => [['en' => ['Example']]],
    'an empty map' => [new stdClass],
    'an array of language value objects' => [[['@value' => 'Example', '@language' => 'en']]],
    'a number' => [7],
])->group('SPEC-095');

it('amendment 44: identities() shows the @value, or a language map\'s first value', function (): void {
    $name = new ReflectionMethod(IdentityReports::class, 'providerName');
    $decoded = static fn (mixed $v): mixed => json_decode((string) json_encode($v));

    expect($name->invoke(null, 'Example'))->toBe('Example')
        ->and($name->invoke(null, $decoded(['@value' => 'Voorbeeld', '@language' => 'nl'])))->toBe('Voorbeeld')
        ->and($name->invoke(null, $decoded(['nl' => 'Voorbeeld', 'en' => 'Example'])))->toBe('Voorbeeld')
        ->and($name->invoke(null, $decoded([['@value' => 'Example']])))->toBeNull();
})->group('SPEC-095');
