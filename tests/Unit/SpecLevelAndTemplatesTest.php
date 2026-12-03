<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Tests\Unit;

use ITHilbert\SpecBridge\Application\SpecTemplates;
use ITHilbert\SpecBridge\Domain\SpecLevel;
use ITHilbert\SpecBridge\Domain\SpecPath;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SpecLevelAndTemplatesTest extends TestCase
{
    /**
     * @return array<string, array{string, SpecLevel, ?string}>
     */
    public static function paths(): array
    {
        return [
            'global' => ['global/layout.md', SpecLevel::Global, null],
            'modul' => ['kunden/_modul.md', SpecLevel::Modul, 'kunden'],
            'daten' => ['kunden/_daten.md', SpecLevel::Modul, 'kunden'],
            'seite im modul' => ['kunden/liste.md', SpecLevel::Seite, 'kunden'],
            'tiefe seite' => ['kunden/admin/rechte.md', SpecLevel::Seite, 'kunden'],
            'seite ohne modul' => ['startseite.md', SpecLevel::Seite, null],
            'unterstrich ohne ordner' => ['_notiz.md', SpecLevel::Seite, null],
        ];
    }

    #[DataProvider('paths')]
    public function test_level_and_module_from_path(string $path, SpecLevel $level, ?string $module): void
    {
        $specPath = SpecPath::fromString($path);

        self::assertSame($level, SpecLevel::of($specPath));
        self::assertSame($module, SpecLevel::moduleOf($specPath));
    }

    public function test_path_suggestion(): void
    {
        $templates = new SpecTemplates;

        self::assertSame('customers/edit.md', $templates->suggestPath('customers.edit', null));
        self::assertSame('admin/users-roles-edit.md', $templates->suggestPath('admin.users.roles.edit', null));
        self::assertSame('home.md', $templates->suggestPath('home', null));
        self::assertSame('rechnungen/edit.md', $templates->suggestPath('invoices.edit', 'Module\\Rechnungen\\Controllers\\InvoiceController'));
        self::assertSame('neue-seite.md', $templates->suggestPath(null, null));
    }
}
