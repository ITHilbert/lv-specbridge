<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Application;

use ITHilbert\SpecBridge\Contracts\SpecStorage;
use ITHilbert\SpecBridge\Domain\SpecPath;
use ITHilbert\SpecBridge\Domain\SpecView;

final class ReadSpec
{
    public function __construct(
        private readonly SpecStorage $storage,
        private readonly MakeSpecView $makeView,
    ) {}

    public function __invoke(SpecPath $path): SpecView
    {
        $document = $this->storage->read($path);

        return ($this->makeView)($document);
    }
}
