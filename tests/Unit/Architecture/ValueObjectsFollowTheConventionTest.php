<?php

declare(strict_types=1);

namespace App\Tests\Unit\Architecture;

use App\Tests\Fixtures\Domain\OpenValueObject;
use App\Tests\Fixtures\Domain\SampleId;
use PHPUnit\Framework\TestCase;

/**
 * Every Value Object (a class of src/Domain/ValueObject; enums, interfaces and
 * traits are not concerned) has a private constructor, is built through the
 * static make() factory and exposes no public property (ADR T0022).
 */
final class ValueObjectsFollowTheConventionTest extends TestCase
{
    /**
     * A new project has no Value Object yet: having nothing to check is fine.
     */
    public function testEveryValueObjectFollowsTheConvention(): void
    {
        $offenders = [];

        foreach (Sources::classesIn('Domain/ValueObject') as $valueObject) {
            // An enum cannot have a constructor.
            $flaws = enum_exists($valueObject) ? [] : self::flawsOf($valueObject);

            foreach ($flaws as $flaw) {
                $offenders[] = $valueObject.': '.$flaw;
            }
        }

        self::assertSame([], $offenders, 'See ADR T0022.');
    }

    /**
     * The check is exercised on fixtures, since the template ships no concrete
     * Value Object: an identifier built with IdentifierTrait complies...
     */
    public function testAnIdentifierBuiltWithTheTraitComplies(): void
    {
        self::assertSame([], self::flawsOf(SampleId::class));
    }

    /**
     * ...and a Value Object with a public constructor and a public property is reported.
     */
    public function testAnOpenValueObjectIsReported(): void
    {
        self::assertSame(
            [
                'the constructor must be private',
                'a public static make() factory is missing',
                'public properties [$value]: expose accessors instead',
            ],
            self::flawsOf(OpenValueObject::class),
        );
    }

    /**
     * @param class-string $valueObject
     *
     * @return list<string> what keeps this class from following the convention
     */
    private static function flawsOf(string $valueObject): array
    {
        $class = new \ReflectionClass($valueObject);
        $flaws = [];

        if (true !== $class->getConstructor()?->isPrivate()) {
            $flaws[] = 'the constructor must be private';
        }

        $make = $class->hasMethod('make') ? $class->getMethod('make') : null;
        if (null === $make || !$make->isPublic() || !$make->isStatic()) {
            $flaws[] = 'a public static make() factory is missing';
        }

        $publicProperties = array_map(
            static fn (\ReflectionProperty $property): string => '$'.$property->getName(),
            $class->getProperties(\ReflectionProperty::IS_PUBLIC),
        );

        if ([] !== $publicProperties) {
            $flaws[] = \sprintf('public properties [%s]: expose accessors instead', implode(', ', $publicProperties));
        }

        return $flaws;
    }
}
