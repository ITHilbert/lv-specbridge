<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Aktivierung
    |--------------------------------------------------------------------------
    | Die API ist nur aktiv, wenn BEIDES zutrifft:
    |  - SPECBRIDGE_ENABLED=true
    |  - APP_ENV ist in "environments" enthalten (Standard: nur "local")
    | Andernfalls werden keine Routen registriert; das Route-Makro ->spec()
    | bleibt aber verfügbar, damit routes/web.php überall lädt.
    */
    'enabled' => (bool) env('SPECBRIDGE_ENABLED', false),

    /* Kommagetrennt, z. B. "local,staging" für eine Instanz im Heimnetz. */
    'environments' => env('SPECBRIDGE_ENVIRONMENTS', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Spec-Verzeichnis
    |--------------------------------------------------------------------------
    | Specs im Repo, relativ zu base_path() oder absolut. Die Zuordnungsdatei
    | routes.json liegt im selben Verzeichnis.
    */
    'path' => env('SPECBRIDGE_PATH', '.project/specs'),

    /*
    |--------------------------------------------------------------------------
    | Arbeitskopie
    |--------------------------------------------------------------------------
    | "none"    = direkt im Spec-Verzeichnis lesen und schreiben (lokale Entwicklung).
    | "storage" = für Instanzen aus einem Image (z. B. *.lan im K3s): gelesen und
    |             geschrieben wird eine Kopie unter storage/app/specbridge/specs.
    |             Ändern sich die Specs im Image (Deploy), wird die Kopie beim
    |             nächsten Zugriff auf diesen Stand zurückgesetzt.
    */
    'working_copy' => env('SPECBRIDGE_WORKING_COPY', 'none'),

    /* Erlaubte Dateiendungen (klein, ohne Punkt). */
    'extensions' => ['md'],

    /* Maximale Größe einer Spec in Bytes. */
    'max_bytes' => 1024 * 1024,

    /*
    |--------------------------------------------------------------------------
    | API
    |--------------------------------------------------------------------------
    */
    'prefix' => env('SPECBRIDGE_PREFIX', '_specbridge'),

    /*
    | Erlaubte Werte des Origin-Headers (Muster für Str::is). Anfragen ohne
    | Origin (z. B. curl) sind erlaubt; Anfragen von Webseiten werden
    | abgewiesen. Für eine feste Erweiterung z. B.:
    |   ['chrome-extension://abcdefghijklmnopabcdefghijklmnop']
    */
    'allowed_origins' => ['chrome-extension://*'],

    /*
    | Optionaler Token. Leer = kein Token (Standard). Gesetzt = jede Anfrage
    | braucht "Authorization: Bearer <token>"; in der Erweiterung pro Projekt
    | eintragen.
    */
    'token' => env('SPECBRIDGE_TOKEN'),

    /*
    | Routen, die specbridge:routes nicht als Seiten zählt (Muster für Str::is
    | auf die URI ohne führenden Slash).
    */
    'page_route_exclude' => ['api/*', '_*', '.well-known/*', 'livewire*', 'telescope*', 'horizon*', 'sanctum/*', 'storage/*', 'up', 'broadcasting/*', '*.txt', '*.xml', '*.json'],

];
