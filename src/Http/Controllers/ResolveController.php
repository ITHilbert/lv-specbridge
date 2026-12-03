<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Http\Controllers;

use Illuminate\Http\JsonResponse;
use ITHilbert\SpecBridge\Application\ResolvePage;
use ITHilbert\SpecBridge\Http\Requests\ResolveRequest;

final class ResolveController
{
    public function __invoke(ResolveRequest $request, ResolvePage $resolve): JsonResponse
    {
        return new JsonResponse($resolve($request->pageUrl(), $request->httpMethod())->toArray());
    }
}
