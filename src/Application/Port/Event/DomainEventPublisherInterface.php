<?php

declare(strict_types=1);

namespace App\Application\Port\Event;

use App\Domain\Event\DomainEvent;

/**
 * Port used by use cases to publish domain events (ADR 0013).
 *
 * An Application port (ADR T0018): the Domain raises events, the Application
 * publishes them. Use cases depend on this abstraction only, never on Symfony's
 * or PSR-14's event dispatcher. The adapter lives in Infrastructure/Event/<Technology>/.
 */
interface DomainEventPublisherInterface
{
    public function publish(DomainEvent $event): void;
}
