<?php

declare(strict_types=1);

namespace App\Application\UseCase\System\CheckSystemStatus;

use App\Application\ReadModel\System\SystemStatus;

final readonly class CheckSystemStatusResponse
{
    public function __construct(
        public SystemStatus $readModel,
    ) {}
}
