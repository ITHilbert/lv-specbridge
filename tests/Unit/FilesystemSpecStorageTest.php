<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Tests\Unit;

use ITHilbert\SpecBridge\Domain\Exceptions\InvalidSpecPathException;
use ITHilbert\SpecBridge\Domain\Exceptions\SpecConflictException;
use ITHilbert\SpecBridge\Domain\Exceptions\SpecExistsException;
use ITHilbert\SpecBridge\Domain\Exceptions\SpecNotFoundException;
use ITHilbert\SpecBridge\Domain\SpecDocument;
use ITHilbert\SpecBridge\Domain\SpecPath;
use ITHilbert\SpecBridge\Infrastructure\FilesystemSpecStorage;
use ITHilbert\SpecBridge\Tests\TestCase;

final class FilesystemSpecStorageTest extends TestCase
{
    private FilesystemSpecStorage $storage;

    protected function setUp(): void
    {
        parent::setUp();
        $this->storage = new FilesystemSpecStorage($this->specsDir, ['md'], $this->sandbox);
    }

    public function test_reads_spec_with_etag(): void
    {
        $this->writeSpec('customers/index.md', "# Kunden\n");

        $document = $this->storage->read(SpecPath::fromString('customers/index.md'));

        self::assertSame("# Kunden\n", $document->content);
        self::assertSame(hash('sha256', "# Kunden\n"), $document->etag);
    }

    public function test_missing_spec_is_reported(): void
    {
        $this->expectException(SpecNotFoundException::class);

        $this->storage->read(SpecPath::fromString('fehlt.md'));
    }

    public function test_update_with_current_etag_writes_atomically_and_keeps_permissions(): void
    {
        $file = $this->writeSpec('a.md', 'alt');
        chmod($file, 0640);

        $document = $this->storage->update(SpecPath::fromString('a.md'), 'neu', SpecDocument::etagFor('alt'));

        self::assertSame('neu', file_get_contents($file));
        self::assertSame(SpecDocument::etagFor('neu'), $document->etag);
        self::assertSame(0640, fileperms($file) & 0777);
        self::assertSame([], glob($this->specsDir.'/.*.tmp') ?: []);
    }

    public function test_update_with_stale_etag_is_a_conflict_and_changes_nothing(): void
    {
        $file = $this->writeSpec('a.md', 'extern geändert');

        try {
            $this->storage->update(SpecPath::fromString('a.md'), 'meine Fassung', SpecDocument::etagFor('alt'));
            self::fail('Konflikt erwartet');
        } catch (SpecConflictException $e) {
            self::assertSame('extern geändert', $e->current->content);
            self::assertSame(SpecDocument::etagFor('extern geändert'), $e->current->etag);
        }

        self::assertSame('extern geändert', file_get_contents($file));
    }

    public function test_create_makes_subdirectories_and_never_overwrites(): void
    {
        $this->storage->create(SpecPath::fromString('neu/tief/x.md'), "# X\n");
        self::assertSame("# X\n", file_get_contents($this->specsDir.'/neu/tief/x.md'));

        $this->expectException(SpecExistsException::class);
        $this->storage->create(SpecPath::fromString('neu/tief/x.md'), 'anders');
    }

    public function test_symlink_pointing_outside_is_rejected(): void
    {
        file_put_contents($this->sandbox.'/geheim.md', 'geheim');
        symlink($this->sandbox.'/geheim.md', $this->specsDir.'/link.md');

        $this->expectException(InvalidSpecPathException::class);
        $this->storage->read(SpecPath::fromString('link.md'));
    }

    public function test_symlink_to_non_markdown_inside_is_rejected(): void
    {
        file_put_contents($this->specsDir.'/.env', 'APP_KEY=x');
        symlink($this->specsDir.'/.env', $this->specsDir.'/env.md');

        $this->expectException(InvalidSpecPathException::class);
        $this->storage->read(SpecPath::fromString('env.md'));
    }

    public function test_symlinked_directory_outside_blocks_create(): void
    {
        mkdir($this->sandbox.'/draussen');
        symlink($this->sandbox.'/draussen', $this->specsDir.'/raus');

        try {
            $this->storage->create(SpecPath::fromString('raus/x.md'), 'x');
            self::fail('Ungültiger Pfad erwartet');
        } catch (InvalidSpecPathException) {
            self::assertFileDoesNotExist($this->sandbox.'/draussen/x.md');
        }
    }

    public function test_symlink_inside_spec_dir_is_allowed(): void
    {
        $this->writeSpec('echt.md', 'echt');
        symlink($this->specsDir.'/echt.md', $this->specsDir.'/alias.md');

        $this->storage->update(SpecPath::fromString('alias.md'), 'neu', SpecDocument::etagFor('echt'));

        self::assertTrue(is_link($this->specsDir.'/alias.md'));
        self::assertSame('neu', file_get_contents($this->specsDir.'/echt.md'));
    }

    public function test_all_lists_only_valid_specs_sorted(): void
    {
        $this->writeSpec('b.md', 'b');
        $this->writeSpec('a/c.md', 'c');
        $this->writeSpec('notiz.txt', 'x');
        $this->writeSpec('.versteckt.md', 'x');
        $this->writeSpec('.git/x.md', 'x');
        file_put_contents($this->sandbox.'/draussen.md', 'x');
        symlink($this->sandbox.'/draussen.md', $this->specsDir.'/raus.md');

        $paths = array_map(static fn (SpecPath $p): string => $p->value, $this->storage->all());

        self::assertSame(['a/c.md', 'b.md'], $paths);
    }

    public function test_missing_base_directory(): void
    {
        $storage = new FilesystemSpecStorage($this->sandbox.'/gibtsnicht', ['md'], $this->sandbox);

        self::assertSame([], $storage->all());
        self::assertFalse($storage->exists(SpecPath::fromString('a.md')));

        $storage->create(SpecPath::fromString('a.md'), 'x');
        self::assertFileExists($this->sandbox.'/gibtsnicht/a.md');
    }
}
