<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Application;

use ITHilbert\SpecBridge\Domain\RenderedSpec;
use ITHilbert\SpecBridge\Markdown\MarkdownAnalyzer;

final class RenderPreview
{
    public function __construct(
        private readonly MarkdownAnalyzer $analyzer,
        private readonly ContentGuard $guard,
    ) {}

    public function __invoke(string $content): RenderedSpec
    {
        $this->guard->assertAcceptable($content);

        return $this->analyzer->analyze($content);
    }
}
