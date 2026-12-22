<?php

declare(strict_types=1);

namespace App\Application\UseCase\System\CheckSystemStatus;

use App\Application\ReadModel\System\SystemStatus;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;

/**
 * Reference use case of the template: it backs GET /api/v1/health and shows the
 * whole path of a request (Provider → Request → use case → read model → Output).
 *
 * @implements UseCaseInterface<CheckSystemStatusRequest, CheckSystemStatusResponse>
 */
final readonly class CheckSystemStatusUseCase implements UseCaseInterface
{
    public const string STATUS_OK = 'OK';

    /**
     * Both values are injected by the container (config/services.yaml). No
     * default here, so a missing configuration fails loudly instead of
     * reporting a wrong environment.
     */
    public function __construct(
        private string $environment,
        private string $version,
    ) {}

    public function execute(UseCaseRequestInterface $request): CheckSystemStatusResponse
    {
        return new CheckSystemStatusResponse(new SystemStatus(
            status: self::STATUS_OK,
            version: $this->version,
            environment: $this->environment,
            timestamp: new \DateTimeImmutable('now', new \DateTimeZone('UTC')),
        ));
    }
}
