<?php

declare(strict_types=1);

namespace AiNostra\Documents\Files;

use AiNostra\Documents\Contracts\DocumentStorage;
use AiNostra\Documents\Exceptions\DocumentException;
use AiNostra\Documents\Models\Document;
use AiNostra\Documents\Models\DocumentFile;
use Illuminate\Contracts\Encryption\StringEncrypter;
use Illuminate\Contracts\Filesystem\Factory as Filesystems;
use Illuminate\Support\Str;

/**
 * Stores files on a Laravel disk under {path}/{document id}/{random name}. Files of
 * sensitive and special document types are encrypted with the app key before writing.
 */
final readonly class FilesystemStorage implements DocumentStorage
{
    public function __construct(
        private Filesystems $filesystems,
        private StringEncrypter $encrypter,
        private string $disk = 'local',
        private string $path = 'documents',
        private bool $encryptSensitive = true,
    ) {}

    public function store(Document $document, string $contents, string $name, ?string $mimeType = null): DocumentFile
    {
        $encrypt = $this->encryptSensitive && $document->documentType()->getSensitivity()->requiresEncryption();
        $extension = pathinfo($name, PATHINFO_EXTENSION);
        $path = trim($this->path, '/').'/'.$document->id.'/'.Str::random(40).($extension === '' ? '' : '.'.$extension);

        $this->filesystems->disk($this->disk)->put($path, $encrypt ? $this->encrypter->encryptString($contents) : $contents);

        return $document->files()->create([
            'disk' => $this->disk,
            'path' => $path,
            'name' => $name,
            'mime_type' => $mimeType,
            'size' => strlen($contents),
            'checksum' => hash('sha256', $contents),
            'encrypted' => $encrypt,
        ]);
    }

    public function contents(DocumentFile $file): string
    {
        $stored = (string) $this->filesystems->disk($file->disk)->get($file->path);
        $contents = $file->encrypted ? $this->encrypter->decryptString($stored) : $stored;

        if (! hash_equals($file->checksum, hash('sha256', $contents))) {
            throw DocumentException::checksumMismatch($file->id);
        }

        return $contents;
    }

    public function delete(DocumentFile $file): void
    {
        $this->filesystems->disk($file->disk)->delete($file->path);
        $file->delete();
    }
}
