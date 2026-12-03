# lv-specbridge

Laravel-Package für **SpecBridge**: Es verbindet die Seiten einer laufenden Laravel-Anwendung mit ihren Markdown-Spezifikationen unter `.project/specs/`. Die Chrome-Erweiterung [chrome-specbridge](https://github.com/ITHilbert/chrome-specbridge) zeigt die Spec zur geöffneten Seite im Side-Panel; dort lässt sie sich lesen, bearbeiten und speichern bzw. als Änderungsauftrag an einen Agent schicken.

- Spezifikation (maßgeblich): [.project/specs/](.project/specs/README.md)
- Technische Architektur und API-Vertrag: [docs/architektur.md](docs/architektur.md)

## Voraussetzungen

- PHP ab 8.2, Laravel 12 oder 13
- keine Datenbank, keine weiteren Abhängigkeiten (Markdown: `league/commonmark`, in Laravel enthalten)

## Installation

| Projektart | Installation | Zuordnung Route → Spec |
|---|---|---|
| nur lokal / im Heimnetz betrieben | `composer require ithilbert/lv-specbridge` | Makro `->spec()` und/oder `routes.json` |
| auch im Internet gehostet | `composer require --dev ithilbert/lv-specbridge` | nur `routes.json`, **kein** Makro (fehlt sonst in Produktion) |

Das Repo ist privat; in `composer.json` als VCS-Repository eintragen:

```json
"repositories": [{ "type": "vcs", "url": "https://github.com/ITHilbert/lv-specbridge.git" }]
```

Die Registrierung erfolgt über Package Discovery. Danach:

```bash
php artisan specbridge:install     # legt .project/specs/ an, zeigt die .env-Zeilen
```

`.env` der lokalen Entwicklung:

```dotenv
SPECBRIDGE_ENABLED=true
```

Instanz im Heimnetz aus einem Image (z. B. `*.lan` im K3s):

```dotenv
SPECBRIDGE_ENABLED=true
SPECBRIDGE_WORKING_COPY=storage          # Arbeitskopie in storage, Reset bei neuem Image
SPECBRIDGE_ENVIRONMENTS=local,staging    # APP_ENV der Instanz ausdrücklich erlauben
```

`.project/` muss im Image enthalten sein (nicht in `.dockerignore`). Liegt die App hinter Authelia, schickt die Erweiterung die Sitzungs-Cookies mit; eine Authelia-Ausnahme für `/_specbridge/*` ist nur als Rückfall nötig und dann zusammen mit `SPECBRIDGE_TOKEN`.

## Konfiguration

`php artisan vendor:publish --tag=specbridge-config` erzeugt `config/specbridge.php`.

| Schlüssel | Standard | Bedeutung |
|---|---|---|
| `enabled` | `SPECBRIDGE_ENABLED`, `false` | ausdrückliche Aktivierung |
| `environments` | `SPECBRIDGE_ENVIRONMENTS`, `local` | erlaubte `APP_ENV`, kommagetrennt |
| `path` | `SPECBRIDGE_PATH`, `.project/specs` | Spec-Verzeichnis im Repo |
| `working_copy` | `SPECBRIDGE_WORKING_COPY`, `none` | `storage` = Arbeitskopie unter `storage/app/specbridge/specs` |
| `extensions` | `['md']` | erlaubte Endungen |
| `max_bytes` | 1 MB | Höchstgröße einer Spec |
| `prefix` | `SPECBRIDGE_PREFIX`, `_specbridge` | URL-Präfix der API |
| `allowed_origins` | `['chrome-extension://*']` | erlaubte `Origin`-Header |
| `token` | `SPECBRIDGE_TOKEN`, leer | optionaler Bearer-Token |
| `page_route_exclude` | API, Assets, Livewire … | Routen, die `specbridge:routes` nicht als Seiten zählt |

## Specs ablegen

```
.project/specs/
├── global/              Konventionen ohne eigene Logik (layout.md, bedienung.md, begriffe.md, sprache.md, technik.md)
├── domain/              Geschäftsobjekte (kunde.md, uebersicht.md)
├── features/            fachliche Funktionen, Routen werden ihnen zugeordnet
│   └── kunden/
│       └── verwalten.md Kunden suchen, anlegen, bearbeiten, löschen
└── routes.json          Zuordnungen ohne Makro
```

Die Art einer Spec ergibt sich aus dem ersten Ordner. Es gibt keine View- oder Seiten-Specs: den Seitenaufbau beschreibt der Code, Abweichungen von `global/` stehen im Abschnitt `## Oberfläche` des Features. Eine Feature-Spec verlinkt ihre Domain-Objekte im Abschnitt `## Daten`; das Panel zeigt sie im Bereich „Domain“.

Format, Vorlagen und Aktionsmarker: [.project/specs/spec-format.md](.project/specs/spec-format.md).

## Routen zuordnen

```php
Route::get('/kunden', [CustomerController::class, 'index'])
    ->name('customers.index')
    ->spec('features/kunden/verwalten.md');

Route::get('/kunden/{customer}/bearbeiten', [CustomerController::class, 'edit'])
    ->name('customers.edit')
    ->spec('features/kunden/verwalten.md');   // mehrere Routen, ein Feature
```

Für Routen aus Fremdpaketen oder ohne Makro – `.project/specs/routes.json`:

```json
{
    "customer.index": "features/kunden/verwalten.md"
}
```

Das Makro legt den Pfad im Action-Array der Route ab (nicht in `defaults()`): kein Routenparameter, kein Controller-Argument, übersteht `route:cache`.

## Aktionen im Markup

```markdown
### Kunde löschen
<!-- spec-action: customers.delete -->
```

```blade
<button @specAction('customers.delete')>Löschen</button>        {{-- nur bei aktiver SpecBridge --}}
<button data-spec-action="customers.delete">Löschen</button>    {{-- immer, auch in Vue --}}
```

```vue
<BaseButton data-spec-action="customers.delete">Löschen</BaseButton>   <!-- landet am Wurzelelement -->
```

## Befehle

| Befehl | Zweck |
|---|---|
| `specbridge:install` | Spec-Verzeichnis anlegen, `.env`-Hinweise |
| `specbridge:check [--ungeprueft]` | Zuordnungen, `routes.json`, doppelte Aktions-IDs, veraltete Routen-Tabellen prüfen; Exit-Code 1 bei Fehlern |
| `specbridge:routes [--missing] [--json]` | Seiten-Routen mit Zuordnung (Grundlage der Bestandsaufnahme) |
| `specbridge:sync [--status]` | Arbeitskopie auf den Stand des Repos/Images zurücksetzen bzw. Stand zeigen |

## API

Präfix `/_specbridge`, nur JSON, Pflicht-Header `X-SpecBridge: 1`. Endpunkte: `status`, `resolve`, `specs`, `spec` (GET/PUT/POST), `template`, `preview`, `actions/{id}`. Vertrag mit allen Feldern: [docs/architektur.md](docs/architektur.md#verbindlicher-api-vertrag-stand-umsetzung-2026-12-03), Verhalten und Fehlercodes: [.project/specs/package/spec-api.md](.project/specs/package/spec-api.md).

## Sicherheit (Kurzfassung)

- API nur bei `SPECBRIDGE_ENABLED=true` **und** erlaubter `APP_ENV`; sonst keine Routen, zusätzlich Laufzeitprüfung (404).
- Pflicht-Header `X-SpecBridge: 1` (erzwingt CORS-Preflight für fremde Seiten, der nie beantwortet wird), `Origin` nur `chrome-extension://*`, keine CORS-Header, kein `web`-Stack (keine Session, kein CSRF), `Cache-Control: no-store`.
- Pfade: nur relative `.md`-Pfade ohne `..`, versteckte Segmente, Backslash, Nullbyte; zusätzlich `realpath()`-Prüfung gegen das Spec-Verzeichnis (Symlinks nach außen werden abgewiesen).
- Schreiben atomar unter Sperre; Konflikte per ETag (409, nie stilles Überschreiben).
- Markdown ohne Roh-HTML, ohne unsichere Links.

Details: [.project/specs/package/sicherheit.md](.project/specs/package/sicherheit.md).

## Tests

```bash
composer install
vendor/bin/phpunit
```

Im Host `packages_dev`: `php artisan test --testsuite=SpecBridge`. Demo-Seiten dort unter `/specbridge-demo/kunden` (nur `APP_ENV=local`).

## Lizenz

MIT
