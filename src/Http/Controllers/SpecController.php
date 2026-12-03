<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Http\Controllers;

use Illuminate\Http\JsonResponse;
use ITHilbert\SpecBridge\Application\CreateSpec;
use ITHilbert\SpecBridge\Application\ReadSpec;
use ITHilbert\SpecBridge\Application\SaveSpec;
use ITHilbert\SpecBridge\Http\Requests\ShowSpecRequest;
use ITHilbert\SpecBridge\Http\Requests\StoreSpecRequest;
use ITHilbert\SpecBridge\Http\Requests\UpdateSpecRequest;

final class SpecController
{
    public function show(ShowSpecRequest $request, ReadSpec $read): JsonResponse
    {
        return new JsonResponse($read($request->specPath())->toArray());
    }

    public function update(UpdateSpecRequest $request, SaveSpec $save): JsonResponse
    {
        return new JsonResponse($save($request->specPath(), $request->specContent(), $request->baseEtag())->toArray());
    }

    public function store(StoreSpecRequest $request, CreateSpec $create): JsonResponse
    {
        $created = $create(
            $request->specPath(),
            $request->optionalContent(),
            $request->optionalString('title'),
            $request->optionalString('route'),
            $request->templateActions(),
            $request->boolean('map_route'),
        );

        return new JsonResponse($created->toArray(), 201);
    }
}
