<?php

declare(strict_types=1);

namespace App\Domain\Port\Identity;

/**
 * Port checking that a string is a well-formed identifier, so that an
 * identifier coming from the outside can be rejected before any lookup.
 *
 * A Domain port (ADR T0018): the Domain itself calls it, from IdentifierTrait.
 */
interface IdValidatorInterface
{
    public function isValid(string $id): bool;
}
