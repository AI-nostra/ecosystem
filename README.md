# AI Nostra ecosystem

Laravel packages for registering persons, recording their life events and storing the documents
issued to them. Generic engines (lifecycle, documents, verification) are reusable for legal
entities, animals, vehicles and other domains.

This is the **monorepo**: all development, issues and pull requests happen here. Each package is
split automatically into its own read-only repository and published to Packagist.

## Packages

| Package | Layer | Status |
| --- | --- | --- |
| [`ai-nostra/partial-date`](packages/partial-date) | Foundation | Ready for 0.1 |
| [`ai-nostra/periods`](packages/periods) | Foundation | Ready for 0.2 |
| [`ai-nostra/lifecycle`](packages/lifecycle) | Generic | Ready for 0.2 |
| [`ai-nostra/documents`](packages/documents) | Generic | Ready for 0.2 |
| [`ai-nostra/verification`](packages/verification) | Generic | Ready for 0.2 |
| [`ai-nostra/persons`](packages/persons) | Domain | Ready for 0.2 |
| [`ai-nostra/person-documents`](packages/person-documents) | Bridge | Ready for 0.2 |
| [`ai-nostra/lifecycle-documents`](packages/lifecycle-documents) | Bridge | Ready for 0.2 |

## Requirements

- PHP 8.4 or newer (versions with active support)
- Laravel 13

## Development

```bash
composer install
composer test      # Pest, all packages
composer lint      # Pint, code style
composer analyse   # Larastan
composer check     # all of the above
```

Adding a package: create `packages/<name>/` with its own `composer.json`, then run
`vendor/bin/monorepo-builder merge` to update the root `composer.json`, and add the package to the
matrices in `.github/workflows/tests.yml` and `.github/workflows/split.yml`.

## Versioning

Semantic versioning, starting at `0.x`. All packages share one version number and are tagged
together from this repository.

## License

MIT. See [LICENSE](LICENSE).
