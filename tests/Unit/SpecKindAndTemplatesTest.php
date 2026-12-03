<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Tests\Unit;

use ITHilbert\SpecBridge\Application\SpecTemplates;
use ITHilbert\SpecBridge\Domain\SpecKind;
use ITHilbert\SpecBridge\Domain\SpecLinkTarget;
use ITHilbert\SpecBridge\Domain\SpecPath;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SpecKindAndTemplatesTest extends TestCase
{
    /**
     * @return array<string, array{string, SpecKind, bool}>
     */
    public static function paths(): array
    {
        return [
            'global' => ['global/layout.md', SpecKind::Global, false],
            'domain' => ['domain/kunde.md', SpecKind::Domain, false],
            'feature' => ['features/anmelden.md', SpecKind::Feature, false],
            'feature im bereich' => ['features/kunden/verwalten.md', SpecKind::Feature, false],
            'alte modul-spec' => ['kunden/_modul.md', SpecKind::Feature, true],
            'datei ohne ordner' => ['startseite.md', SpecKind::Feature, true],
            'ordner heißt nur ähnlich' => ['globals/x.md', SpecKind::Feature, true],
            'datei namens global' => ['global.md', SpecKind::Feature, true],
        ];
    }

    #[DataProvider('paths')]
    public function test_kind_from_first_directory(string $path, SpecKind $kind, bool $outside): void
    {
        $specPath = SpecPath::fromString($path);

        self::assertSame($kind, SpecKind::of($specPath));
        self::assertSame($outside, SpecKind::isOutside($specPath));
    }

    /**
     * @return array<string, array{string, string, ?string}>
     */
    public static function links(): array
    {
        return [
            'relativ nach domain' => ['features/kunden/verwalten.md', '../../domain/kunde.md', 'domain/kunde.md'],
            'mit anker' => ['features/kunden/verwalten.md', '../../domain/kunde.md#felder', 'domain/kunde.md'],
            'gleicher ordner' => ['features/kunden/verwalten.md', 'import.md', 'features/kunden/import.md'],
            'mit punkt' => ['domain/kunde.md', './projekt.md', 'domain/projekt.md'],
            'kodiert' => ['domain/kunde.md', 'gro%C3%9F.md', 'domain/groß.md'],
            'oberhalb der wurzel' => ['features/kunden/verwalten.md', '../../../x.md', null],
            'extern' => ['domain/kunde.md', 'https://example.com/a.md', null],
            'mailto' => ['domain/kunde.md', 'mailto:a@b.de', null],
            'absolut' => ['domain/kunde.md', '/domain/kunde.md', null],
            'nur anker' => ['domain/kunde.md', '#felder', null],
            'keine spec' => ['domain/kunde.md', 'bild.png', null],
            'versteckt' => ['domain/kunde.md', '.geheim.md', null],
        ];
    }

    #[DataProvider('links')]
    public function test_link_targets_resolve_relative_to_the_spec(string $from, string $url, ?string $expected): void
    {
        $target = SpecLinkTarget::resolve(SpecPath::fromString($from), $url);

        self::assertSame($expected, $target?->value);
    }

    public function test_suggested_paths_lie_under_features(): void
    {
        $templates = new SpecTemplates;

        self::assertSame('features/customers/edit.md', $templates->suggestPath('customers.edit', null));
        self::assertSame('features/customers/admin-rights.md', $templates->suggestPath('customers.admin.rights', null));
        self::assertSame('features/dashboard.md', $templates->suggestPath('dashboard', null));
        self::assertSame('features/rechnungen/index.md', $templates->suggestPath('invoices.index', 'Module\\Rechnungen\\Http\\InvoiceController'));
        self::assertSame('features/neue-funktion.md', $templates->suggestPath(null, null));
    }

    public function test_feature_template_points_to_domain_relative_to_its_depth(): void
    {
        $templates = new SpecTemplates;

        self::assertStringContainsString('`[Kunde](../domain/kunde.md)`', $templates->feature('Anmelden', SpecPath::fromString('features/anmelden.md'), null, []));
        self::assertStringContainsString('`[Kunde](../../domain/kunde.md)`', $templates->feature('X', SpecPath::fromString('features/a/x.md'), null, []));
        self::assertSame('Kunden verwalten', $templates->titleForPath(SpecPath::fromString('features/kunden/kunden-verwalten.md')));
    }
}
