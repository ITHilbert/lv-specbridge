<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Http\Controllers;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\JsonResponse;
use ITHilbert\SpecBridge\Infrastructure\WorkingCopy;
use ITHilbert\SpecBridge\SpecBridge;
use ITHilbert\SpecBridge\SpecBridgeConfig;

final class StatusController
{
    public function __invoke(SpecBridgeConfig $config, Repository $appConfig, WorkingCopy $workingCopy): JsonResponse
    {
        $copy = null;
        if ($config->usesWorkingCopy()) {
            $workingCopy->ensureFresh();
            $copy = $workingCopy->status();
        }

        return new JsonResponse([
            'name' => (string) $appConfig->get('app.name', 'Laravel'),
            'api_version' => SpecBridge::API_VERSION,
            'package_version' => SpecBridge::VERSION,
            'specs_path' => $config->relativeSourcePath(),
            'specs_dir_exists' => is_dir($config->sourcePath()),
            'token_required' => $config->token() !== null,
            'working_copy' => $config->workingCopy(),
            'working_copy_synced_at' => $copy?->syncedAt,
            'working_copy_changed' => $copy === null ? 0 : count($copy->changedPaths),
        ]);
    }
}
