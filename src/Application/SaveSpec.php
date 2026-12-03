<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Application;

use ITHilbert\SpecBridge\Contracts\SpecStorage;
use ITHilbert\SpecBridge\Domain\SpecPath;
use ITHilbert\SpecBridge\Domain\SpecView;

/**
 * Speichert eine bestehende Spec – nur, wenn sie seit dem Laden (base_etag)
 * nicht verändert wurde. Sonst SpecConflictException (409).
 */
final class SaveSpec
{
    public function __construct(
        private readonly SpecStorage $storage,
        private readonly MakeSpecView $makeView,
        private readonly ContentGuard $guard,
    ) {}

    public function __invoke(SpecPath $path, string $content, string $baseEtag): SpecView
    {
        $this->guard->assertAcceptable($content);

        $document = $this->storage->update($path, $content, $baseEtag);

        return ($this->makeView)($document);
    }
}
