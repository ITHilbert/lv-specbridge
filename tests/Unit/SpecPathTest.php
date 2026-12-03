<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Tests\Unit;

use ITHilbert\SpecBridge\Domain\Exceptions\InvalidSpecPathException;
use ITHilbert\SpecBridge\Domain\SpecPath;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SpecPathTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function validPaths(): array
    {
        return [
            'einfach' => ['index.md'],
            'verschachtelt' => ['customers/edit.md'],
            'umlaute und leerzeichen' => ['kunden/Übersicht der Kunden.md'],
            'punkt im namen' => ['api/v1.2/users.md'],
            'grossgeschriebene endung' => ['README.MD'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidPaths(): array
    {
        return [
            'leer' => [''],
            'parent' => ['../secret.md'],
            'parent mitten drin' => ['customers/../../x.md'],
            'punkt segment' => ['./x.md'],
            'absolut' => ['/etc/passwd.md'],
            'laufwerk' => ['C:/x.md'],
            'backslash' => ['customers\\x.md'],
            'nullbyte' => ["x.md\0.php"],
            'versteckt' => ['.env.md'],
            'verstecktes verzeichnis' => ['.git/config.md'],
            'doppelter slash' => ['a//b.md'],
            'falsche endung' => ['x.php'],
            'keine endung' => ['customers/index'],
            'sonderzeichen' => ['x;rm.md'],
            'zu lang' => [str_repeat('a', 260).'.md'],
            'leerzeichen am rand' => [' x.md'],
        ];
    }

    #[DataProvider('validPaths')]
    public function test_accepts_valid_paths(string $path): void
    {
        self::assertSame($path, SpecPath::fromString($path)->value);
    }

    #[DataProvider('invalidPaths')]
    public function test_rejects_invalid_paths(string $path): void
    {
        $this->expectException(InvalidSpecPathException::class);

        SpecPath::fromString($path);
    }

    public function test_respects_configured_extensions(): void
    {
        self::assertTrue(SpecPath::isValid('a.markdown', ['md', 'markdown']));
        self::assertFalse(SpecPath::isValid('a.markdown', ['md']));
    }
}
