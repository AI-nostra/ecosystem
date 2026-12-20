# Contributing

Thank you for helping. All contributions go to this monorepo; the per-package repositories are
read-only splits.

## Workflow

1. Fork and create a branch from `main`.
2. Run `composer install`.
3. Make your change with tests.
4. Run `composer check` (Pint, Larastan, Pest). CI runs the same checks.
5. Open a pull request with a clear title; the changelog is generated from pull request titles.

## Design rules

- Generic packages (lifecycle, documents, verification, partial-date, periods) never depend on
  domain packages or on each other except as documented. Connections live in bridge packages.
- Domain models implement no interfaces from documents or verification; bridges register adapters.
- History is append-only: new facts are new events; mistakes are corrected with correction events.

## Country-specific rules

There are no country packages. A country rule goes into the package that needs it, and only if a
generic package needs it to record or validate data correctly:

- Identifier formats and checksums: `national-identifiers`, under `Schemes/<COUNTRY>/`.
- Document types: data files in the `person-documents` catalog.
- Transliteration: ICU first; own rules only where ICU differs from a national standard.

Every country rule comes with test fixtures: valid and invalid samples.

## Code style

Laravel Pint with the repository's `pint.json`, strict types in every file.
