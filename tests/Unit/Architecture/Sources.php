<?php

declare(strict_types=1);

namespace App\Tests\Unit\Architecture;

/**
 * What the architecture tests inspect: the PHP files of a directory and the
 * classes of a folder of src/. A directory that does not exist is an error,
 * so a convention is never "respected" because its folder was renamed.
 */
final class Sources
{
    public static function root(): string
    {
        return \dirname(__DIR__, 3);
    }

    /**
     * @return list<string> the PHP files of a directory, relative to it ("Order/OrderId.php")
     */
    public static function phpFilesIn(string $directory): array
    {
        $files = [];
        $entries = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS));

        foreach ($entries as $entry) {
            if ($entry instanceof \SplFileInfo && 'php' === $entry->getExtension()) {
                $files[] = substr($entry->getPathname(), \strlen($directory) + 1);
            }
        }

        sort($files);

        return $files;
    }

    /**
     * @param string $folder a folder of src/, such as "Domain/ValueObject"
     *
     * @return list<class-string> its classes and enums; interfaces and traits are left out
     */
    public static function classesIn(string $folder): array
    {
        $classes = [];

        foreach (self::phpFilesIn(self::root().'/src/'.$folder) as $file) {
            $class = 'App\\'.str_replace('/', '\\', $folder.'/'.substr($file, 0, -4));

            if (class_exists($class)) {
                $classes[] = $class;
            }
        }

        return $classes;
    }
}
