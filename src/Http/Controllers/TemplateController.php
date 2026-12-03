<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Http\Controllers;

use Illuminate\Http\JsonResponse;
use ITHilbert\SpecBridge\Application\BuildTemplate;
use ITHilbert\SpecBridge\Http\Requests\TemplateRequest;

final class TemplateController
{
    public function __invoke(TemplateRequest $request, BuildTemplate $build): JsonResponse
    {
        $result = $build(
            $request->optionalString('path'),
            $request->optionalString('title'),
            $request->optionalString('route'),
            $request->templateActions(),
        );

        return new JsonResponse([
            'content' => $result->content,
            'suggested_path' => $result->suggestedPath,
            'skipped_actions' => $result->skippedToArray(),
        ]);
    }
}
