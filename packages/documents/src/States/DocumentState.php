<?php

declare(strict_types=1);

namespace AiNostra\Documents\States;

use AiNostra\Documents\Models\Document;
use Spatie\ModelStates\State;
use Spatie\ModelStates\StateConfig;

/**
 * Validity state of a document:
 *
 *     draft ─► active ─► expired
 *       │        │ ▲  ─► revoked
 *       │        ▼ │  ─► replaced
 *       │     suspended (temporary, with an end date)
 *       └─► cancelled (never took effect)
 *
 * Verification is a separate state, kept by the verification package.
 *
 * @extends State<Document>
 */
abstract class DocumentState extends State
{
    /** Whether the document has legal effect in this state. */
    abstract public function isInForce(): bool;

    /** Whether no further transition is possible. */
    public function isFinal(): bool
    {
        return false;
    }

    public static function config(): StateConfig
    {
        return parent::config()
            ->default(Draft::class)
            ->registerState([Draft::class, Active::class, Suspended::class, Expired::class, Revoked::class, Cancelled::class, Replaced::class])
            ->allowTransition(Draft::class, Active::class)
            ->allowTransition(Draft::class, Cancelled::class)
            ->allowTransition(Active::class, Suspended::class)
            ->allowTransition(Suspended::class, Active::class)
            ->allowTransition([Active::class, Suspended::class], Expired::class)
            ->allowTransition([Active::class, Suspended::class], Revoked::class)
            ->allowTransition([Active::class, Suspended::class, Expired::class], Replaced::class);
    }
}
