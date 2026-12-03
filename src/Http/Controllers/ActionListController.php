<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Http\Controllers;

use Illuminate\Http\JsonResponse;
use ITHilbert\SpecBridge\Application\FindAction;
use ITHilbert\SpecBridge\Domain\SpecAction;
use ITHilbert\SpecBridge\Domain\SpecPath;
use ITHilbert\SpecBridge\Http\Requests\FindActionsRequest;
use ITHilbert\SpecBridge\SpecBridgeConfig;

final class ActionListController
{
    public function __invoke(FindActionsRequest $request, FindAction $find, SpecBridgeConfig $config): JsonResponse
    {
        $spec = $request->input('spec');
        $preferred = is_string($spec) && SpecPath::isValid($spec, $config->extensions())
            ? SpecPath::fromString($spec, $config->extensions())
            : null;

        $actions = array_map(
            static fn (?SpecAction $a): ?array => $a?->toArray(),
            $find->many($request->idList(), $preferred),
        );

        // Leeres Ergebnis als Objekt, nicht als Liste.
        return new JsonResponse(['actions' => (object) $actions]);
    }
}
