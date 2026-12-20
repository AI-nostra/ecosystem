# ai-nostra/person-documents

A bridge between [persons](https://github.com/AI-nostra/persons) and
[documents](https://github.com/AI-nostra/documents). It registers the person document types,
tells documents and verification how to treat a `Person`, and turns registered certificates
into life events, either recording them or proposing them. Links go through
[lifecycle-documents](https://github.com/AI-nostra/lifecycle-documents).

> **Read-only repository.** This is a split of the [AI-nostra/ecosystem](https://github.com/AI-nostra/ecosystem)
> monorepo. Please open issues and pull requests there.

## Installation

```bash
composer require ai-nostra/person-documents
php artisan vendor:publish --tag=person-documents-config   # optional
```

## What it registers

- **Document types**: `id_card`, `passport`, `residence_permit`, `visa`, `work_permit`,
  `birth_certificate`, `marriage_certificate`, `divorce_certificate`, `death_certificate`,
  `name_change_certificate`, `diploma`, `professional_licence`, `driving_licence` (EU
  categories as entitlements), insurance, tax and military records, `criminal_record_certificate`
  (sensitive) and `medical_certificate` (special category, encrypted at rest). Country catalogs
  add their own variants.
- **Adapters**: `Documents::labelFor($person)` returns the person's name, and persons are
  verifiable by aspect (`identity`, `name`, `birth`, `address`).

## Documents → life events

| Document | Subject role | Life event |
| --- | --- | --- |
| Birth certificate | `child` / `holder` | Links the existing Birth record as proof |
| Name change certificate | `holder` | `NameChanged` (attributes: `given_name`, `family_name`, `patronymic`, `reason`, `effective_on`) |
| Death certificate | `deceased` / `holder` | `Died` (attributes: `died_on`, `place_country`, `place_region`, `place_city`) |

Marriage certificates and ID cards will map to Marriage and Identifier assigned once persons
has those events.

`config/person-documents.php` decides what happens when a document is activated:

- `propose` (the default) dispatches `LifeEventProposed`. Accept it with
  `PersonDocuments::accept($proposal, 'registrar-4')`, which records the event and links the
  document as proof.
- `create` records the event at once and links it. If the event breaks a rule (for example
  a death certificate for someone already recorded as dead), nothing is recorded and
  `LifeEventRejected` is dispatched instead.

Add your own `DocumentEventMapper` under `mappers` to map more types.

Example: when a death certificate is stored, documents fires `DocumentActivated`. This bridge
then creates or proposes a `Died` event through persons, and lifecycle-documents records the
link (`EventDocuments::eventsFor($certificate)`). Lifecycle, documents and persons never
reference each other at any step.

## License

MIT. See [LICENSE](LICENSE).
