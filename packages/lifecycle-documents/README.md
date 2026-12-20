# ai-nostra/lifecycle-documents

A bridge between [lifecycle](https://github.com/AI-nostra/lifecycle) and
[documents](https://github.com/AI-nostra/documents). It links life events to the documents that
prove them, in any domain (persons, companies, vehicles, animals), while neither package
knows the other exists.

> **Read-only repository.** This is a split of the [AI-nostra/ecosystem](https://github.com/AI-nostra/ecosystem)
> monorepo. Please open issues and pull requests there.

## Installation

```bash
composer require ai-nostra/lifecycle-documents
php artisan vendor:publish --tag=lifecycle-documents-migrations
php artisan migrate
```

## Usage

```php
use AiNostra\LifecycleDocuments\Facades\EventDocuments;
use AiNostra\LifecycleDocuments\LinkRole;

EventDocuments::link($deathRecord, $deathCertificate);                       // role: proof
EventDocuments::link($deathRecord, $courtDecision, LinkRole::Supporting);
EventDocuments::link($marriageRecord, $certificate, LinkRole::Source);

EventDocuments::documentsFor($deathRecord);     // Collection<Document>
EventDocuments::eventsFor($deathCertificate);   // list<EventRecord>, across every domain

EventDocuments::replace($record, $wrongDocument, $rightDocument, reason: 'wrong person');
EventDocuments::unlink($record, $document, reason: 'duplicate upload');
EventDocuments::linksFor($record, withRemoved: true);   // removed links stay for history
```

- **Either side can come first.** The event can come before the document, the document
  before the event, or there can be no document at all.
- **Many to many.** One event can have several documents, and one document can prove
  several events (a marriage certificate proves the marriage of two persons).
- **Corrections keep their evidence.** Documents linked to an event also show for the
  records that correct it, and the other way around.
- **Runtime relations.** `$document->eventLinks` and `$record->documentLinks` are added
  from outside, so neither package declares them.

Events: `EventDocumentLinked` and `EventDocumentUnlinked`, dispatched after commit.

## License

MIT. See [LICENSE](LICENSE).
