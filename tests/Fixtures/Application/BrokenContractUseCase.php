<?php

declare(strict_types=1);

namespace App\Tests\Fixtures\Application;

/**
 * Test-only use case breaking ADR T0020 on purpose: no folder of its own, an
 * interface, a second public method, a primitive parameter and a nullable return.
 */
final readonly class BrokenContractUseCase implements \Countable
{
    public function execute(string $id): ?string
    {
        return '' === $id ? null : $id;
    }

    public function count(): int
    {
        return 0;
    }
}
