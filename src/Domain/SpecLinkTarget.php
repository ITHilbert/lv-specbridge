<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Domain;

/**
 * Löst das Ziel eines Markdown-Links relativ zur verlinkenden Spec auf.
 * Nur relative Links auf Spec-Dateien innerhalb des Spec-Verzeichnisses
 * zählen; externe Links, Anker, absolute Pfade und Ziele außerhalb liefern null.
 */
final class SpecLinkTarget
{
    /**
     * @param  list<string>  $extensions
     */
    public static function resolve(SpecPath $from, string $url, array $extensions = ['md']): ?SpecPath
    {
        $url = trim($url);
        if ($url === '' || str_starts_with($url, '#') || str_starts_with($url, '/')
            || preg_match('/^[A-Za-z][A-Za-z0-9+.\-]*:/', $url) === 1) {
            return null;
        }

        $url = rawurldecode((string) preg_replace('/[?#].*$/s', '', $url));
        if ($url === '') {
            return null;
        }

        $base = dirname($from->value);
        $segments = $base === '.' ? [] : explode('/', $base);

        foreach (explode('/', $url) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }
            if ($segment === '..') {
                if ($segments === []) {
                    return null;
                }
                array_pop($segments);

                continue;
            }
            $segments[] = $segment;
        }

        $path = implode('/', $segments);

        return SpecPath::isValid($path, $extensions) ? SpecPath::fromString($path, $extensions) : null;
    }
}
