<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Http\Controllers;

use Illuminate\Http\JsonResponse;
use ITHilbert\SpecBridge\Application\ListSpecs;
use ITHilbert\SpecBridge\Domain\SpecAction;
use ITHilbert\SpecBridge\Domain\SpecLevel;

final class SpecListController
{
    public function __invoke(ListSpecs $list): JsonResponse
    {
        $specs = array_map(static fn (array $entry): array => [
            'path' => $entry['path']->value,
            'title' => $entry['title'],
            'status' => $entry['status'],
            'level' => SpecLevel::of($entry['path'])->value,
            'module' => SpecLevel::moduleOf($entry['path']),
            'actions' => array_map(static fn (SpecAction $a): array => $a->toArray(), $entry['actions']),
        ], $list());

        return new JsonResponse(['specs' => $specs]);
    }
}
