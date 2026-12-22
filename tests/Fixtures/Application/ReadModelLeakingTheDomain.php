<?php

declare(strict_types=1);

namespace App\Tests\Fixtures\Application;

use App\Domain\ValueObject\IdentifierInterface;

/**
 * Test-only read model breaking ADR T0019 on purpose: it exposes Domain types,
 * once as a nullable property and once inside a union.
 */
final readonly class ReadModelLeakingTheDomain
{
    public function __construct(
        public string $label,
        public ?IdentifierInterface $id,
        public IdentifierInterface|string $reference,
    ) {}
}
