<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use ITHilbert\SpecBridge\Domain\Exceptions\InvalidSpecPathException;
use ITHilbert\SpecBridge\Domain\SpecPath;

/**
 * Typisierter Zugriff auf config('specbridge') und die Aktivierungsregel.
 */
final class SpecBridgeConfig
{
    public const WORKING_COPY_NONE = 'none';

    public const WORKING_COPY_STORAGE = 'storage';

    public function __construct(
        private readonly Repository $config,
        private readonly Application $app,
    ) {}

    /**
     * Aktiv nur bei expliziter Aktivierung UND erlaubter Umgebung.
     */
    public function isActive(): bool
    {
        if ($this->config->get('specbridge.enabled') !== true) {
            return false;
        }

        $environments = $this->environments();

        return $environments !== [] && $this->app->environment($environments);
    }

    /**
     * @return list<string>
     */
    public function environments(): array
    {
        $value = $this->config->get('specbridge.environments', 'local');
        $list = is_array($value) ? $value : explode(',', (string) $value);

        return array_values(array_filter(
            array_map(static fn (mixed $e): string => trim((string) $e), $list),
            static fn (string $e): bool => $e !== '',
        ));
    }

    /**
     * Specs im Repo bzw. im Image (Quelle).
     */
    public function sourcePath(): string
    {
        $path = (string) $this->config->get('specbridge.path', '.project/specs');

        if (str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $path) === 1) {
            return rtrim($path, '/\\');
        }

        return rtrim($this->app->basePath($path), '/\\');
    }

    public function workingCopy(): string
    {
        return $this->config->get('specbridge.working_copy') === self::WORKING_COPY_STORAGE
            ? self::WORKING_COPY_STORAGE
            : self::WORKING_COPY_NONE;
    }

    public function usesWorkingCopy(): bool
    {
        return $this->workingCopy() === self::WORKING_COPY_STORAGE;
    }

    /**
     * Verzeichnis der Arbeitskopie samt Zustandsdatei.
     */
    public function workingCopyRoot(): string
    {
        return rtrim($this->app->storagePath('app/specbridge'), '/\\');
    }

    /**
     * Das Verzeichnis, in dem gelesen und geschrieben wird.
     */
    public function specsPath(): string
    {
        return $this->usesWorkingCopy()
            ? $this->workingCopyRoot().DIRECTORY_SEPARATOR.'specs'
            : $this->sourcePath();
    }

    public function relativeSourcePath(): string
    {
        $base = rtrim($this->app->basePath(), '/\\').DIRECTORY_SEPARATOR;
        $path = $this->sourcePath();

        return str_starts_with($path, $base) ? substr($path, strlen($base)) : $path;
    }

    /**
     * @return list<string>
     */
    public function extensions(): array
    {
        $extensions = array_map(
            static fn (mixed $e): string => strtolower(ltrim((string) $e, '.')),
            (array) $this->config->get('specbridge.extensions', ['md']),
        );

        return array_values(array_filter($extensions, static fn (string $e): bool => $e !== ''));
    }

    /**
     * @throws InvalidSpecPathException
     */
    public function specPath(string $path): SpecPath
    {
        return SpecPath::fromString($path, $this->extensions());
    }

    public function maxBytes(): int
    {
        return max(1, (int) $this->config->get('specbridge.max_bytes', 1024 * 1024));
    }

    public function prefix(): string
    {
        return trim((string) $this->config->get('specbridge.prefix', '_specbridge'), '/');
    }

    /**
     * @return list<string>
     */
    public function allowedOrigins(): array
    {
        return array_values(array_filter((array) $this->config->get('specbridge.allowed_origins', []), 'is_string'));
    }

    public function token(): ?string
    {
        $token = $this->config->get('specbridge.token');

        return is_string($token) && $token !== '' ? $token : null;
    }

    /**
     * @return list<string>
     */
    public function pageRouteExclude(): array
    {
        return array_values(array_filter((array) $this->config->get('specbridge.page_route_exclude', []), 'is_string'));
    }
}
