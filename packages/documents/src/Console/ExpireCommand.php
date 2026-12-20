<?php

declare(strict_types=1);

namespace AiNostra\Documents\Console;

use AiNostra\Documents\DocumentManager;
use Illuminate\Console\Command;
use Illuminate\Contracts\Config\Repository;

final class ExpireCommand extends Command
{
    protected $signature = 'documents:expire';

    protected $description = 'End due suspensions, expire documents past their validity and send expiry warnings';

    public function handle(DocumentManager $documents, Repository $config): int
    {
        /** @var list<int> $days */
        $days = array_map(intval(...), (array) $config->get('documents.expiry_warning_days', []));

        $reinstated = $documents->reinstateDue();
        $expired = $documents->expireDue();
        $warned = $documents->warnExpiring($days);

        $this->components->info("Reinstated {$reinstated}, expired {$expired}, warned about {$warned} document(s).");

        return self::SUCCESS;
    }
}
