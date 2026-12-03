# Installation und Konfiguration

## Voraussetzungen

- PHP ab 8.2, Laravel 12 oder 13.
- Keine Datenbank, keine weiteren Abhängigkeiten (Markdown-Rendering nutzt das in Laravel enthaltene `league/commonmark`).

## Einbindung

| Projektart | Installation | Zuordnung |
|---|---|---|
| Nur lokal oder im eigenen Netz betrieben | `composer require ithilbert/lv-specbridge` | Makro `->spec()` und/oder `routes.json` |
| Auch im Internet gehostet | `composer require --dev ithilbert/lv-specbridge` | nur `routes.json`, **kein** Makro |

*Grund:* Ist das Package nur als `require-dev` installiert, fehlt es in Produktion. Ein `->spec()` in `routes/web.php` würde dort einen Fehler auslösen.

Das Package registriert sich über Laravel Package Discovery. Anschließend:

```bash
php artisan specbridge:install   # legt .project/specs/ an und zeigt die .env-Zeilen
```

`.env` der lokalen Entwicklung:

```dotenv
SPECBRIDGE_ENABLED=true
```

### Instanzen im Heimnetz (`*.lan`, K3s)

Dort läuft die App aus einem Image. Das Package arbeitet mit einer [Arbeitskopie](spec-api.md#arbeitskopie) der Specs in `storage`, Änderungen gehen zusätzlich als [Änderungsauftrag](../erweiterung/auftraege.md) ans Dashboard.

```dotenv
SPECBRIDGE_ENABLED=true
SPECBRIDGE_WORKING_COPY=storage
SPECBRIDGE_ENVIRONMENTS=local,staging   # die APP_ENV der Instanz ausdrücklich erlauben
```

- `.project/` gehört zum Repo und ist damit im Image enthalten; es darf nicht in `.dockerignore` stehen.
- `storage` sollte auf einem persistenten Volume liegen. Sonst beginnt die Arbeitskopie nach jedem Pod-Neustart wieder beim Stand des Images. Verloren geht dabei nichts, weil jede Änderung schon als Auftrag im Dashboard liegt.
- Das Package muss als `require` installiert sein, damit es im Image vorhanden ist.

### Apps hinter Authelia

- Die Erweiterung sendet ihre Anfragen mit den Cookies des Browsers. Ist Joerg bei Authelia angemeldet, erreichen sie die App ohne Ausnahme, und der Schutz durch Authelia bleibt bestehen.
- Leitet Authelia trotzdem um (Antwort ist HTML oder eine Weiterleitung statt JSON), meldet das Panel „Bitte zuerst bei Authelia anmelden“ mit Link auf die App.
- Nur falls die Anmeldung so nicht durchkommt: Authelia-Regel `bypass` für den Pfad `/_specbridge/*` dieser App (Auftrag an den HomeServer-Admin). In diesem Fall `SPECBRIDGE_TOKEN` setzen und in der Erweiterung eintragen, weil Authelia den Pfad dann nicht mehr schützt.

Im Host `packages_dev` wird das Package wie die anderen ITHilbert-Pakete als Git-Submodul unter `packages/lv-specbridge` eingebunden.

## Konfiguration

`php artisan vendor:publish --tag=specbridge-config` erzeugt `config/specbridge.php`.

| Schlüssel | Standard | Bedeutung |
|---|---|---|
| `enabled` | `env('SPECBRIDGE_ENABLED', false)` | ausdrückliche Aktivierung |
| `environments` | `env('SPECBRIDGE_ENVIRONMENTS', 'local')`, kommagetrennt | erlaubte Umgebungen |
| `working_copy` | `env('SPECBRIDGE_WORKING_COPY', 'none')` | `none` = direkt im Spec-Verzeichnis arbeiten (lokal), `storage` = Arbeitskopie unter `storage/app/specbridge/specs` |
| `path` | `.project/specs` | Spec-Verzeichnis im Repo, relativ zu `base_path()` oder absolut |
| `extensions` | `['md']` | erlaubte Endungen |
| `max_bytes` | 1 MB | Höchstgröße einer Spec |
| `prefix` | `_specbridge` | URL-Präfix der API |
| `allowed_origins` | `['chrome-extension://*']` | erlaubte Origins |
| `token` | `env('SPECBRIDGE_TOKEN')`, leer | optionaler Token |

## Akzeptanzkriterien

- Angenommen ein frisches Laravel-Projekt, wenn das Package installiert und `SPECBRIDGE_ENABLED=true` gesetzt ist, dann antwortet `GET /_specbridge/status` ohne weitere Schritte.
- Angenommen das Package ist installiert, aber nicht aktiviert, wenn die App läuft, dann verhält sie sich exakt wie ohne Package (keine zusätzlichen Routen, kein verändertes Markup).
- Angenommen eine Instanz im K3s mit `SPECBRIDGE_WORKING_COPY=storage` wird zum ersten Mal aufgerufen, wenn die Erweiterung eine Spec lädt, dann legt das Package die Arbeitskopie aus `.project/specs` an und liefert die Spec daraus.
- Angenommen `kunden.lan` liegt hinter Authelia und Joerg ist im Browser angemeldet, wenn das Panel eine Spec lädt, dann gelingt die Anfrage ohne Authelia-Ausnahme.
- Angenommen Joerg ist bei Authelia nicht angemeldet, wenn das Panel eine Spec lädt, dann meldet es „Bitte zuerst bei Authelia anmelden“ statt eines unverständlichen Fehlers.
- Angenommen `routes/web.php` nutzt `->spec()` und `APP_ENV=production`, wenn die App startet, dann laden die Routen fehlerfrei.
