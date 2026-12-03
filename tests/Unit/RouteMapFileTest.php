<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Tests\Unit;

use ITHilbert\SpecBridge\Domain\Exceptions\StorageException;
use ITHilbert\SpecBridge\Infrastructure\RouteMapFile;
use ITHilbert\SpecBridge\Tests\TestCase;

final class RouteMapFileTest extends TestCase
{
    public function test_add_writes_sorted_json_and_never_overwrites(): void
    {
        $map = new RouteMapFile($this->specsDir, $this->sandbox);

        self::assertTrue($map->add('b.route', 'b.md'));
        self::assertTrue($map->add('a.route', 'a.md'));
        self::assertFalse($map->add('a.route', 'anders.md'));

        self::assertSame(['a.route' => 'a.md', 'b.route' => 'b.md'], $map->all());
        self::assertStringEndsWith("\n", (string) file_get_contents($this->specsDir.'/routes.json'));
    }

    public function test_broken_file_is_reported_and_never_overwritten(): void
    {
        file_put_contents($this->specsDir.'/routes.json', '{kaputt');
        $map = new RouteMapFile($this->specsDir, $this->sandbox);

        self::assertSame([], $map->all());
        self::assertNotNull($map->problem());

        $this->expectException(StorageException::class);
        $map->add('x', 'x.md');
    }

    public function test_list_instead_of_object_is_a_problem(): void
    {
        file_put_contents($this->specsDir.'/routes.json', '["a.md"]');

        self::assertNotNull((new RouteMapFile($this->specsDir))->problem());
    }
}
