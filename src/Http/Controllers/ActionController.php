<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Http\Controllers;

use Illuminate\Http\JsonResponse;
use ITHilbert\SpecBridge\Application\FindAction;
use ITHilbert\SpecBridge\Domain\ActionId;
use ITHilbert\SpecBridge\Http\Requests\FindActionRequest;

final class ActionController
{
    public function __invoke(FindActionRequest $request, FindAction $find, string $id): JsonResponse
    {
        return new JsonResponse($find(ActionId::fromString($id), $request->preferredSpec())->toArray());
    }
}
