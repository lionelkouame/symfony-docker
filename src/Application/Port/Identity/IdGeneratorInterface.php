<?php

declare(strict_types=1);

namespace App\Application\Port\Identity;

/**
 * Port generating unique identifiers for new aggregates.
 *
 * An Application port (ADR T0018): a use case asks for an identifier, then
 * builds the Value Object from it (OrderId::make($generator->generate())).
 * Neither the use case nor the Domain knows how identifiers are produced
 * (UUID v7, ULID...): the adapter lives in Infrastructure/Identity/<Technology>/.
 */
interface IdGeneratorInterface
{
    public function generate(): string;
}
