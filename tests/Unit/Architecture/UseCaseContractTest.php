<?php

declare(strict_types=1);

namespace App\Tests\Unit\Architecture;

use App\Tests\Fixtures\Application\BrokenContractUseCase;
use PHPUnit\Framework\TestCase;

/**
 * Use cases share no interface (ADR T0020), so their shape is checked here:
 * <Action>UseCase lives in a <Action>/ folder, implements nothing, and exposes
 * one public method, execute(<Action>Request): <Action>Response, both classes
 * coming from the same folder. A nullable return is refused: a missing result
 * is a NotFoundException (ADR 0003).
 */
final class UseCaseContractTest extends TestCase
{
    private const string SUFFIX = 'UseCase';

    public function testEveryUseCaseFollowsTheContract(): void
    {
        $useCases = array_values(array_filter(
            Sources::classesIn('Application/UseCase'),
            static fn (string $class): bool => str_ends_with($class, self::SUFFIX),
        ));
        self::assertNotSame([], $useCases, 'No use case found: is the folder right?');

        $offenders = [];
        foreach ($useCases as $useCase) {
            foreach (self::brokenRules(new \ReflectionClass($useCase)) as $rule) {
                $offenders[] = $useCase.': '.$rule;
            }
        }

        self::assertSame([], $offenders, 'See ADR 0003 and ADR T0020.');
    }

    /**
     * The template ships no offending use case, so the check itself is
     * exercised on a fixture breaking every rule.
     */
    public function testAUseCaseBreakingTheContractIsReported(): void
    {
        $namespace = 'App\\Tests\\Fixtures\\Application\\';

        self::assertSame(
            [
                'must live in a BrokenContract/ folder',
                'implements Countable: use cases share no interface',
                'public methods are [execute, count]: execute() must be the only one',
                'execute() must take exactly one parameter typed '.$namespace.'BrokenContractRequest',
                'execute() must return '.$namespace.'BrokenContractResponse',
            ],
            self::brokenRules(new \ReflectionClass(BrokenContractUseCase::class)),
        );
    }

    /**
     * @param \ReflectionClass<covariant object> $useCase
     *
     * @return list<string> the rules of the contract this use case breaks
     */
    private static function brokenRules(\ReflectionClass $useCase): array
    {
        $namespace = $useCase->getNamespaceName();
        $action = substr($useCase->getShortName(), 0, -\strlen(self::SUFFIX));
        $broken = [];

        if (!str_ends_with($namespace, '\\'.$action)) {
            $broken[] = \sprintf('must live in a %s/ folder', $action);
        }

        if ([] !== $useCase->getInterfaceNames()) {
            $broken[] = \sprintf('implements %s: use cases share no interface', implode(', ', $useCase->getInterfaceNames()));
        }

        $publicMethods = [];
        foreach ($useCase->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
            if (!$method->isConstructor()) {
                $publicMethods[] = $method->getName();
            }
        }

        if (['execute'] !== $publicMethods) {
            $broken[] = \sprintf('public methods are [%s]: execute() must be the only one', implode(', ', $publicMethods));
        }

        if (!$useCase->hasMethod('execute')) {
            return $broken;
        }

        $execute = $useCase->getMethod('execute');
        $parameters = $execute->getParameters();

        if (1 !== \count($parameters) || !self::isExactly($parameters[0]->getType(), $namespace.'\\'.$action.'Request')) {
            $broken[] = 'execute() must take exactly one parameter typed '.$namespace.'\\'.$action.'Request';
        }

        if (!self::isExactly($execute->getReturnType(), $namespace.'\\'.$action.'Response')) {
            $broken[] = 'execute() must return '.$namespace.'\\'.$action.'Response';
        }

        return $broken;
    }

    private static function isExactly(?\ReflectionType $type, string $class): bool
    {
        return $type instanceof \ReflectionNamedType && $class === $type->getName() && !$type->allowsNull();
    }
}
