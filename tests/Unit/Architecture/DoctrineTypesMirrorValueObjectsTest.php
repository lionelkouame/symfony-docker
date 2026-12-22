<?php

declare(strict_types=1);

namespace App\Tests\Unit\Architecture;

use PHPUnit\Framework\TestCase;

/**
 * Persistence/Doctrine/Type/ mirrors Domain/ValueObject/: the DBAL type of a
 * Value Object lives in the same sub-folder as the Value Object it stores
 * (ADR T0025). A type named after no Value Object (an abstract base, a helper)
 * is left alone.
 */
final class DoctrineTypesMirrorValueObjectsTest extends TestCase
{
    private ?string $sandbox = null;

    protected function tearDown(): void
    {
        if (null === $this->sandbox) {
            return;
        }

        $entries = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->sandbox, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($entries as $entry) {
            if ($entry instanceof \SplFileInfo) {
                $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
            }
        }

        rmdir($this->sandbox);
        $this->sandbox = null;
    }

    public function testEveryTypeSitsWhereItsValueObjectDoes(): void
    {
        $types = Sources::root().'/src/Infrastructure/Persistence/Doctrine/Type';
        $valueObjects = Sources::root().'/src/Domain/ValueObject';

        self::assertSame([], self::misplacedTypes($types, $valueObjects), 'See ADR T0025.');
    }

    /**
     * The template ships no Doctrine type, so the check itself is exercised on
     * a throwaway tree.
     */
    public function testAMisplacedTypeIsReported(): void
    {
        $this->sandbox = sys_get_temp_dir().'/doctrine-types-'.bin2hex(random_bytes(6));

        $this->createFile('ValueObject/Order/OrderId.php');
        $this->createFile('ValueObject/Order/Quantity.php');
        $this->createFile('ValueObject/Customer/CustomerName.php');
        $this->createFile('ValueObject/Money.php');

        $this->createFile('Type/Order/OrderIdType.php');       // where its Value Object is
        $this->createFile('Type/MoneyType.php');               // idem, at the root
        $this->createFile('Type/QuantityType.php');            // left at the root
        $this->createFile('Type/Order/CustomerNameType.php');  // wrong feature
        $this->createFile('Type/AbstractIdentifierType.php');  // names no Value Object

        self::assertSame(
            [
                'Type/Order/CustomerNameType.php stores ValueObject/Customer/CustomerName.php: move it to Type/Customer/',
                'Type/QuantityType.php stores ValueObject/Order/Quantity.php: move it to Type/Order/',
            ],
            self::misplacedTypes($this->sandbox.'/Type', $this->sandbox.'/ValueObject'),
        );
    }

    /**
     * @return list<string> one sentence per type that is not in the folder of its Value Object
     */
    private static function misplacedTypes(string $typeDirectory, string $valueObjectDirectory): array
    {
        // Value Object name => the sub-folders holding a Value Object of that name.
        $folders = [];
        foreach (Sources::phpFilesIn($valueObjectDirectory) as $file) {
            $folders[basename($file, '.php')][] = \dirname($file);
        }

        $misplaced = [];
        foreach (Sources::phpFilesIn($typeDirectory) as $file) {
            $type = basename($file, '.php');
            if (!str_ends_with($type, 'Type')) {
                continue;
            }

            $valueObject = substr($type, 0, -4);
            $expected = $folders[$valueObject] ?? [];

            if ([] === $expected || \in_array(\dirname($file), $expected, true)) {
                continue;
            }

            $folder = '.' === $expected[0] ? '' : $expected[0].'/';
            $misplaced[] = \sprintf('Type/%s stores ValueObject/%s%s.php: move it to Type/%s', $file, $folder, $valueObject, $folder);
        }

        return $misplaced;
    }

    private function createFile(string $path): void
    {
        $file = $this->sandbox.'/'.$path;

        if (!is_dir(\dirname($file))) {
            mkdir(\dirname($file), 0o777, true);
        }

        touch($file);
    }
}
