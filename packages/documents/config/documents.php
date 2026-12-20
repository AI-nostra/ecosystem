<?php

declare(strict_types=1);

return [
    /*
     * Where document files are stored.
     */
    'files' => [
        'disk' => 'local',
        'path' => 'documents',

        // Encrypt file contents at rest for sensitive and special document types.
        'encrypt_sensitive' => true,
    ],

    /*
     * `documents:expire` dispatches DocumentExpiring when a document expires in exactly
     * this many days. Schedule the command daily.
     */
    'expiry_warning_days' => [90, 30, 7],
];
