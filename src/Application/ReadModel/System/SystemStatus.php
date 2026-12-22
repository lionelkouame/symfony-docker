<?php

declare(strict_types=1);

namespace App\Application\ReadModel\System;

/**
 * Read-only projection returned by CheckSystemStatusUseCase.
 *
 * A read model is what a use case returns instead of an entity (ADR 0003). It
 * belongs to the Application layer and exposes primitives only, never a Value
 * Object: the Presentation maps it to an Output without seeing the Domain
 * (ADR T0019).
 */
final readonly class SystemStatus
{
    public function __construct(
        public string $status,
        public string $version,
        public string $environment,
        public \DateTimeImmutable $timestamp,
    ) {}
}
