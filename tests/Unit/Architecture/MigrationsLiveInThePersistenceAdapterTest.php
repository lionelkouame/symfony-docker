<?php

declare(strict_types=1);

namespace App\Tests\Unit\Architecture;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

/**
 * Doctrine migrations live in the persistence adapter (ADR T0023). Doctrine's
 * configuration and the container entrypoint must agree on that directory, and
 * nothing warns when they do not: the container starts without migrating.
 */
final class MigrationsLiveInThePersistenceAdapterTest extends TestCase
{
    private const string DIRECTORY = 'src/Infrastructure/Persistence/Doctrine/Migrations';

    public function testDoctrineReadsMigrationsFromThePersistenceAdapter(): void
    {
        $config = Yaml::parseFile(Sources::root().'/config/packages/doctrine_migrations.yaml');
        self::assertIsArray($config);

        $bundle = $config['doctrine_migrations'] ?? null;
        self::assertIsArray($bundle);

        // The namespace stays DoctrineMigrations: the versions table stores class names.
        self::assertSame(
            ['DoctrineMigrations' => '%kernel.project_dir%/'.self::DIRECTORY],
            $bundle['migrations_paths'] ?? null,
        );
        self::assertDirectoryExists(Sources::root().'/'.self::DIRECTORY);
    }

    /**
     * frankenphp/docker-entrypoint.sh comes from dunglas/symfony-docker and only
     * migrates when it finds a PHP file in the directory it looks into: an
     * upstream merge bringing "./migrations" back would stop migrating in
     * production without any error.
     */
    public function testTheContainerEntrypointLooksIntoTheSameDirectory(): void
    {
        $entrypoint = file_get_contents(Sources::root().'/frankenphp/docker-entrypoint.sh');
        self::assertIsString($entrypoint);

        self::assertStringContainsString('find ./'.self::DIRECTORY." -iname '*.php'", $entrypoint);
        self::assertStringNotContainsString('find ./migrations', $entrypoint);
    }

    /**
     * A project brought up to date has to move its migrations as well, not
     * only its configuration: Doctrine no longer reads migrations/.
     */
    public function testNoMigrationIsLeftInTheFormerDirectory(): void
    {
        $left = glob(Sources::root().'/migrations/*.php');

        self::assertSame([], false === $left ? [] : $left, 'Move these files to '.self::DIRECTORY.'/ with git mv.');
    }
}
