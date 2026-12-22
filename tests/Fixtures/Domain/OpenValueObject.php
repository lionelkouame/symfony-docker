<?php

declare(strict_types=1);

namespace App\Tests\Fixtures\Domain;

/**
 * Test-only Value Object breaking ADR T0022 on purpose: a public constructor,
 * a public property and no make() factory.
 */
final readonly class OpenValueObject
{
    public function __construct(
        public string $value,
    ) {}
}
