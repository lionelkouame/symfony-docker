<?php

declare(strict_types=1);

namespace App\Tests\Unit\Architecture;

use App\Domain\ValueObject\IdentifierInterface;
use App\Tests\Fixtures\Application\ReadModelLeakingTheDomain;
use PHPUnit\Framework\TestCase;

/**
 * A read model exposes primitives only: no public property typed with a class
 * of the Domain (entity, Value Object, enum). That is what lets the
 * Presentation depend on the Application alone (ADR T0019).
 *
 * A read model may still receive a Domain object to build itself
 * (fromEntity()): only what it exposes is checked.
 */
final class ReadModelsExposePrimitivesOnlyTest extends TestCase
{
    public function testNoReadModelExposesADomainType(): void
    {
        $readModels = Sources::classesIn('Application/ReadModel');
        self::assertNotSame([], $readModels, 'No read model found: is the folder right?');

        $exposed = [];
        foreach ($readModels as $readModel) {
            $exposed = [...$exposed, ...self::domainTypesExposedBy($readModel)];
        }

        self::assertSame([], $exposed, 'Expose the value ($order->id()->value()), not the Domain object (ADR T0019).');
    }

    /**
     * The template ships no offending read model, so the check itself is
     * exercised on a fixture: nullable and union types must both be caught.
     */
    public function testAReadModelExposingTheDomainIsReported(): void
    {
        self::assertSame(
            [
                ReadModelLeakingTheDomain::class.'::$id ('.IdentifierInterface::class.')',
                ReadModelLeakingTheDomain::class.'::$reference ('.IdentifierInterface::class.')',
            ],
            self::domainTypesExposedBy(ReadModelLeakingTheDomain::class),
        );
    }

    /**
     * @param class-string $readModel
     *
     * @return list<string> one entry per public property typed with a Domain class
     */
    private static function domainTypesExposedBy(string $readModel): array
    {
        $exposed = [];

        foreach (new \ReflectionClass($readModel)->getProperties(\ReflectionProperty::IS_PUBLIC) as $property) {
            foreach (self::namedTypes($property->getType()) as $type) {
                if (str_starts_with($type, 'App\\Domain\\')) {
                    $exposed[] = \sprintf('%s::$%s (%s)', $readModel, $property->getName(), $type);
                }
            }
        }

        return $exposed;
    }

    /**
     * Flattens nullable, union and intersection types into the names they are made of.
     *
     * @return list<string>
     */
    private static function namedTypes(?\ReflectionType $type): array
    {
        if ($type instanceof \ReflectionNamedType) {
            return [$type->getName()];
        }

        if ($type instanceof \ReflectionUnionType || $type instanceof \ReflectionIntersectionType) {
            $names = [];
            foreach ($type->getTypes() as $inner) {
                $names = [...$names, ...self::namedTypes($inner)];
            }

            return $names;
        }

        return [];
    }
}
