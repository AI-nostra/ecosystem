<?php

declare(strict_types=1);

namespace AiNostra\Documents\Contracts;

use AiNostra\Documents\Models\Document;
use AiNostra\Documents\Models\DocumentFile;

/**
 * Where document files live. The default stores them on a Laravel filesystem disk; bind
 * your own implementation (for example a medialibrary adapter) in the container.
 */
interface DocumentStorage
{
    /**
     * Stores $contents for $document and returns the saved DocumentFile record.
     */
    public function store(Document $document, string $contents, string $name, ?string $mimeType = null): DocumentFile;

    /**
     * The original contents, decrypted, after checking the checksum.
     */
    public function contents(DocumentFile $file): string;

    public function delete(DocumentFile $file): void;
}
