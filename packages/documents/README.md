# ai-nostra/documents

A generic document engine for Laravel. It stores any document issued to a person, a company,
a vehicle or any other subject, and covers document types, validity states, subjects in roles,
issuers, entitlements, relations between documents, files, expiry and verification. It knows
nothing about persons or life events; domain and bridge packages register their own types.

> **Read-only repository.** This is a split of the [AI-nostra/ecosystem](https://github.com/AI-nostra/ecosystem)
> monorepo. Please open issues and pull requests there.

## Installation

```bash
composer require ai-nostra/documents
php artisan vendor:publish --tag=verification-migrations
php artisan vendor:publish --tag=documents-migrations
php artisan migrate
```

Requires PHP 8.4+ and Laravel 13. Built on [partial-date](https://github.com/AI-nostra/partial-date),
[periods](https://github.com/AI-nostra/periods), [verification](https://github.com/AI-nostra/verification)
and [spatie/laravel-model-states](https://github.com/spatie/laravel-model-states).

## Document types are data

```php
use AiNostra\Documents\Facades\Documents;
use AiNostra\Documents\Types\{DocumentType, DocumentCategory, Sensitivity};

// in a service provider
Documents::types()->register(
    DocumentType::make('ge.passport', 'Passport', DocumentCategory::Travel)
        ->country('GE')                     // null for universal types
        ->defaultValidity('P10Y')           // derives expires_on from issued_on
        ->oneInForcePerHolder()             // e.g. one valid ID card per holder
        ->schema(PassportAttributes::class) // validates type-specific attributes
        ->sensitivity(Sensitivity::Normal)  // sensitive / special types are encrypted at rest
);
```

Documents ships only subject-neutral types: `power_of_attorney`, `contract`, `translation`
and `apostille`.

## Registering documents

Subjects and issuers can be any Eloquent model (through the morph map). The model needs no
interface or trait from this package.

```php
$passport = Documents::register('ge.passport', $person, [
    'number' => '12AB34567',
    'issuer' => $publicServiceHall,       // a model, or free text
    'issued_on' => '2024-03-15',          // partial dates welcome: '1998', '1998-05'
    'attributes' => ['mrz' => '…', 'nationality' => 'GEO'],
]);

// several subjects in roles
Documents::register('birth_certificate', ['child' => $child, 'parent' => [$mother, $father]]);

Documents::documentsOf($person);                       // all, newest first
Documents::documentsOf($mother, role: 'parent');
Document::query()->of($person)->ofType('ge.passport')->usable()->get();
```

## Validity states

```
draft ─► active ─► expired ─► replaced
  │        │ ▲  ─► revoked
  │        ▼ │  ─► replaced
  │     suspended (until a date)
  └─► cancelled
```

```php
Documents::suspend($card, until: now()->addMonth(), reason: 'reported lost');
Documents::reinstate($card);
Documents::revoke($card, 'court order');
Documents::replace($oldCard, $newCard);   // renewal: records a "replaces" relation
$card->status;                            // DocumentState: Active, Suspended, ...
$card->isInForce();
```

Verification is a separate state, kept by the verification package:

```php
Verifications::request($card, 'document_check');
Documents::verificationStatus($card);     // VerificationStatus or null
```

## Entitlements

Rights granted by a document, each with its own validity: driving licence categories,
work permit scopes, visa entries.

```php
Documents::addEntitlement($licence, 'B', conditions: ['01' => 'glasses']);   // validity of the document
Documents::addEntitlement($licence, 'C', Period::of('2020-05-01', '2025-04-30'));
$licence->entitlements->first()->isUsable();
```

## Relations

`replaces` (renewal), `duplicate_of`, `translation_of`, `recognizes` (a foreign diploma or licence),
`based_on` (an international driving permit) and `certifies` (an apostille).

```php
Documents::relate($translation, RelationType::TranslationOf, $diploma);
```

## Files

```php
$file = Documents::attachFile($passport, $contents, 'scan.jpg', 'image/jpeg');
Documents::files()->contents($file);      // checks the sha256 checksum
```

Files are stored on a Laravel disk (`config/documents.php`). Files of sensitive and special
types are encrypted with the app key. Bind your own `DocumentStorage` to store them elsewhere.

## Expiry

Schedule `php artisan documents:expire` daily. It ends suspensions that are over, expires
documents whose validity has definitely ended (a document "valid until 2026" expires in
2027), and dispatches `DocumentExpiring` 90, 30 and 7 days ahead (configurable).

## Events

`DocumentRegistered`, `DocumentActivated`, `DocumentSuspended`, `DocumentReinstated`,
`DocumentRevoked`, `DocumentCancelled`, `DocumentExpired` and `DocumentReplaced` are
dispatched after commit; `DocumentExpiring` comes from the command. Domain packages listen
to these; documents never calls domain code.

## License

MIT. See [LICENSE](LICENSE).
