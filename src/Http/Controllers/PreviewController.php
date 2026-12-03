<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Http\Controllers;

use Illuminate\Http\JsonResponse;
use ITHilbert\SpecBridge\Application\RenderPreview;
use ITHilbert\SpecBridge\Http\Requests\PreviewRequest;

final class PreviewController
{
    public function __invoke(PreviewRequest $request, RenderPreview $render): JsonResponse
    {
        return new JsonResponse($render($request->specContent())->toArray());
    }
}
