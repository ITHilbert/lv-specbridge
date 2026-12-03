# SpecBridge – Architektur, Entscheidungen und Plan

Stand: 2026-12-03. Grundlage: ChatGPT.md und Chatverlauf.md (Ausgangsauftrag, liegen im Arbeitsordner SPEC-Driven) und zwei Fragerunden mit Joerg.

**Maßgeblich für das Verhalten ist die Spec unter [.project/specs/](../.project/specs/README.md).** Dieses Dokument beschreibt nur die technische Umsetzung. Bei Widersprüchen gilt die Spec.

## Komponenten und Repos

| Komponente | Repo (privat) | Lokaler Ort |
|---|---|---|
| Laravel-Package `ithilbert/lv-specbridge`, Namespace `ITHilbert\SpecBridge` | `ITHilbert/lv-specbridge` | `~/projekte/packages_dev/packages/lv-specbridge` (Submodul) |
| Chrome-Erweiterung (Manifest V3, ohne Build-Schritt) | `ITHilbert/chrome-specbridge` | `~/projekte/SPEC-Driven/chrome-specbridge` |
| Test- und Entwicklungs-Host | – | `~/projekte/packages_dev` |

```
Chrome-Tab (Laravel-App)            Side-Panel (Erweiterung)              Laravel-App + lv-specbridge
┌──────────────────────┐  Klick   ┌──────────────────────────┐  HTTP   ┌──────────────────────────────┐
│ inspector.js (on     │ ───────▶ │ sidepanel.js             │ ──────▶ │ /_specbridge/* (eigene        │
│ demand injiziert)    │ message  │  ApiClient, Editor,      │  JSON   │  Middleware, kein web-Stack)  │
│ data-spec-action     │          │  Dirty-/Konflikt-Status  │         │  RouteSpecResolver            │
└──────────────────────┘          └──────────────────────────┘         │  SpecStorage (Dateisystem)    │
                                                                        │  ActionIndex, MarkdownRenderer│
                                                                        └──────────────┬───────────────┘
                                                                                       ▼
                                                                              .project/specs/**/*.md
```

## Entscheidungen

1. **Zuordnung Route → Spec über Makro `->spec('customers/index.md')`.** Der Pfad steht im Action-Array der Route (`specbridge_spec`). `->defaults('spec', …)` scheidet aus: Defaults werden zu Routenparametern, landen in Controller-Argumenten namens `$spec`, kollidieren mit echten `{spec}`-Platzhaltern und erscheinen in `$request->route()->parameters()`. Das Action-Array übersteht `route:cache`.
   Ergänzend gibt es die Zuordnungsdatei `.project/specs/routes.json` (Routenname → Spec) für Routen aus Fremdpaketen und für im Internet gehostete Projekte. Das Package schreibt sie beim Anlegen einer Spec, atomar und unter Lock. Das Makro hat Vorrang.
   **Folge:** Lokale Projekte installieren das Package als `require`. Im Internet gehostete Projekte nutzen `require-dev` und nur `routes.json`, weil `->spec()` sonst in Produktion eine `BadMethodCallException` auslöst. Das Makro wird immer registriert, die API nur bei Aktivierung.
2. **Seite → Route:** Die Erweiterung schickt die Tab-URL an `GET /_specbridge/resolve`. Das Package matcht sie mit `Router::getRoutes()->match()`. Dabei laufen weder Middleware noch Controller noch Model-Binding. Dynamische Routen (`/kunden/123/bearbeiten`) treffen dieselbe Route und damit dieselbe Spec. Seitenwechsel per pushState (Livewire `wire:navigate`, SPA) erkennt die Erweiterung über `tabs.onUpdated`.
3. **Aktionen:** Im Markdown steht `<!-- spec-action: customers.delete -->` auf einer eigenen Zeile. Der Marker gehört zur nächsten vorausgehenden Überschrift, mehrere Marker pro Abschnitt sind erlaubt. Marker in Codeblöcken werden ignoriert (Auswertung über den CommonMark-AST). ID-Format: `[A-Za-z0-9_.:-]{1,128}`. Im DOM verweist `data-spec-action="customers.delete"` darauf, in Blade, Vue 2/3 und Livewire gleichermaßen. Dazu kommt die Blade-Direktive `@specAction('id')`, die nur bei aktiver SpecBridge etwas ausgibt. Der Index gilt projektweit, eine Aktion darf also in einer anderen Spec stehen als die Seite. Bei Dubletten gewinnt die Spec der aktuellen Seite, sonst die alphabetisch erste, mit `ambiguous: true`. `specbridge:check` meldet Dubletten.
4. **Authentifizierung: kein Token (Entscheidung Joerg).** Die Absicherung erfolgt stattdessen
   - nur bei `APP_ENV ∈ specbridge.environments` (Standard `['local']`) **und** `SPECBRIDGE_ENABLED=true`; sonst werden keine Routen registriert, und eine Middleware antwortet zur Laufzeit trotzdem mit 404 (Schutz gegen alten `route:cache`),
   - mit dem Pflicht-Header `X-SpecBridge: 1`: Er macht jede Browser-Anfrage von fremden Webseiten zu einer CORS-Preflight-Anfrage, die nie freigegeben wird,
   - mit einer Origin-Prüfung: Ist `Origin` gesetzt, muss er auf `specbridge.allowed_origins` passen (Standard `chrome-extension://*`), sonst 403,
   - ohne CORS-Header: Die Erweiterung braucht keine, weil Host-Berechtigungen CORS umgehen,
   - optional mit `SPECBRIDGE_TOKEN`: Ist er gesetzt, verlangt das Package `Authorization: Bearer …`. Standard ist leer, das ist für später vorbereitet.
   Restrisiko: Ein Prozess, der den Dev-Server direkt erreicht (z. B. curl im LAN bei `.lan`-Domains), kann Specs lesen und schreiben, aber nur innerhalb von `.project/specs`. Wer das ausschließen will, setzt einen Token.
5. **Dateizugriff:** Der Value Object `SpecPath` erlaubt nur relative Pfade mit Endung `.md`, ohne `..`, `.`, leere oder versteckte Segmente, Backslash, Nullbyte oder Laufwerksbuchstaben, höchstens 255 Zeichen. `FilesystemSpecStorage` prüft zusätzlich per `realpath()`, ob Ziel und Elternverzeichnis im Spec-Verzeichnis liegen. Damit fallen auch Symlinks heraus, die nach außen zeigen. Geschrieben wird atomar (Temp-Datei + `rename`) unter `flock`.
6. **Konflikte:** Der ETag ist `sha256` des Inhalts. `PUT` verlangt `base_etag`. Unter dem Lock wird der aktuelle Hash verglichen; bei Abweichung antwortet das Package mit **409** und liefert den aktuellen Inhalt und ETag mit. Es wird nie stillschweigend überschrieben. Die Erweiterung zeigt beide Fassungen; überschreiben geht nur nach ausdrücklicher Bestätigung, mit dem neuen ETag als Basis.
7. **Markdown:** Die Erweiterung rendert nicht selbst. Das Package rendert mit `league/commonmark` (GFM: Tabellen, Codeblöcke), Laravel bringt es ohnehin mit. Einstellungen: `html_input: strip`, `allow_unsafe_links: false`. Überschriften erhalten `id="sb-h-N"` und `data-spec-actions="…"`. Die Erweiterung bereinigt das HTML zusätzlich mit einer Allowlist (DOMParser), und die Extension-CSP verbietet Inline-Skripte. Bearbeitet wird in CodeMirror, lokal als vorgebautes Bundle eingebunden (kein CDN), dazu eine Vorschau über `POST /preview`. Im Panel gibt es einen Tab „Seite“ und einen Tab je Aktion (Abschnitt bis zur nächsten Überschrift gleicher oder höherer Ebene).
8. **Request-Pipeline:** Die API-Routen laufen nicht über die `web`-Gruppe, also ohne Session, CSRF oder Auth-Redirects. `TrimStrings` und `ConvertEmptyStringsToNull` werden für das Präfix per `skipWhen` abgeschaltet, sonst würden Leerzeichen und Zeilenumbrüche im Markdown verändert.
9. **Erweiterung ohne globale Rechte:** Rechte: `sidePanel`, `storage`, `scripting`; `optional_host_permissions`: `http://*/*`, `https://*/*`. Beim Hinzufügen eines Projekts in den Optionen wird nur für `<scheme>://<host>/*` angefragt; das deckt alle Ports ab. So funktionieren `localhost:8000`, `127.0.0.1`, `*.test`, **`*.lan`** sowie http und https. Ohne `tabs`-Recht sieht die Erweiterung die URL nur bei Tabs eingetragener Projekte.
10. **Inspektionsmodus:** Das Content-Script wird erst bei Bedarf per `chrome.scripting.executeScript` injiziert. Ein transparentes Vollbild-Overlay (Shadow-DOM, höchster z-index) fängt alle Zeiger-Ereignisse ab, das Element darunter wird über `document.elementsFromPoint` ermittelt. Zusätzlich blockiert ein Capture-Listener auf `window` die Ereignisse `click`, `mousedown`, `mouseup`, `pointerdown`, `pointerup`, `dblclick`, `auxclick`, `contextmenu`, `submit`, `touchstart` und `keydown`. Der Modus bleibt aktiv, bis ESC, der Button, ein Neuladen oder ein Tabwechsel ihn beendet. Jeder Klick wählt aus. Ermittelt wird `closest('[data-spec-action]')`, auch über Shadow-Roots hinweg. Ohne Attribut öffnet sich die Spec der Seite.
11. **Ungespeicherte Änderungen:** Bei einem Seitenwechsel im Dirty-Zustand wechselt das Panel nicht, sondern zeigt ein Banner („Speichern“ / „Verwerfen und wechseln“). Entwürfe landen laufend in `chrome.storage.local` (Schlüssel: Origin + Pfad) und werden beim nächsten Öffnen angeboten. So geht beim Schließen des Panels nichts verloren.
12. **Änderungsaufträge statt Repo-Schreibzugriff:** Ins Repo schreibt nur der Agent. Speichermodus pro Projekt in der Erweiterung: „Direkt“ (Package schreibt in die Arbeitskopie, Standard für localhost, 127.0.0.1 und *.test) oder „Auftrag“ (Standard sonst). Im Modus „Auftrag“ schickt die Erweiterung Basis, neue Fassung, Notiz und Aktionen über einen austauschbaren Adapter (`AuftragsZiel`, erste Umsetzung: Agent-Dashboard) an `POST /projects/{id}/spec-aenderungen` von dashboard.lan. Instanzen aus einem Image laufen mit `SPECBRIDGE_WORKING_COPY=storage`: `SpecStorage` arbeitet auf `storage/app/specbridge/specs`, die Klasse `WorkingCopy` kopiert beim ersten Zugriff aus `.project/specs` und setzt die Kopie zurück, sobald sich der Fingerabdruck der Quelle ändert (Deploy). Die Erweiterung schreibt die Kopie erst nach bestätigtem Auftrag. Neuer Package-Endpunkt `POST /template` liefert die Vorlage ohne Datei. Das Laravel-Package kennt das Dashboard nicht. Anforderung an das Dashboard: [.project/specs/dashboard-erweiterung.md](../.project/specs/dashboard-erweiterung.md). Aufträge landen als Task vom neuen Typ `spec_anpassung`; der Agent-Graph bekommt dafür die Art `spec_anpassung` mit dem Knoten `spec` vor `plan`.
13. **Versionen:** PHP `^8.2`, Laravel `^12.0 || ^13.0`, Tests mit Testbench `^10 || ^11`. Chrome ab 116 (`sidePanel.open`).

## REST-API (Präfix `/_specbridge`, nur JSON)

Alle Anfragen brauchen den Header `X-SpecBridge: 1`. Fehlerformat: `{"error": {"code": "...", "message": "...", "details": {...}}}`.

| Methode + Pfad | Zweck | Antwort |
|---|---|---|
| `GET /status` | Erkennung und Version | `{name, api_version: 1, package_version, specs_path, token_required}` |
| `GET /resolve?url=…&method=GET` | Tab-URL → Route → Spec | `{route: {name, uri, methods, is_fallback}, spec: {path, exists, source: "route"/"config"}\|null, reason}` |
| `GET /specs` | alle Spec-Dateien | `{specs: [{path, title, actions: [...]}]}` |
| `GET /spec?path=…` | Spec lesen | `{path, content, etag, html, headings: [{id, level, text, actions}], actions: [{id, heading_id, line}], modified_at}` |
| `PUT /spec` | Speichern | Body `{path, content, base_etag}` → 200 `{path, etag, html, ...}` / 409 `spec_conflict` mit `details: {content, etag}` |
| `POST /spec` | Anlegen | Body `{path, content?, title?, route?, actions?: [{id, label}], map_route?}` → 201 `{…, skipped_actions, mapped}` / 409 `spec_exists` |
| `POST /preview` | Markdown rendern | Body `{content}` → `{html, headings, actions}` |
| `GET /actions/{id}?spec=…` | Aktion finden | `{id, path, heading_id, line, ambiguous, candidates: [...]}` / 404 `action_not_found` |

Fehlercodes: `invalid_path` (422), `spec_not_found` (404), `spec_conflict` (409), `spec_exists` (409), `route_not_found` (404), `action_not_found` (404), `content_too_large` (413), `validation_failed` (422), `missing_header` (400), `origin_forbidden` (403), `unauthorized` (401), `storage_error` (500).

`resolve` antwortet auch bei Routen ohne Spec mit 200 (`spec: null`, `reason: "no_mapping"` bzw. `"invalid_mapping"`), damit die Erweiterung gezielt Hilfe anzeigen kann.

## Offene Fragen und Risiken

- **Unterverzeichnis-Installationen** (App unter `/app/public`): `match()` sieht den vollen Pfad. Das ist nicht unterstützt und dokumentiert.
- **Mehrere Apps unter einer Origin:** ein Projekt pro Origin.
- **Routen mit `domain()`:** `resolve` arbeitet mit der vollständigen URL, Domain-Routen funktionieren also.
- **Livewire-Komponenten** rendern `data-spec-action` normal in den DOM. Bei Inertia/SPA gilt die URL der History-API als Seite.
- **Token-loser Betrieb im LAN:** siehe Entscheidung 4.
- **Authelia vor .lan-Apps:** Die Erweiterung ruft die API mit `credentials: 'include'` auf, damit die Authelia-Sitzung des Browsers mitgeht. HTML oder eine Weiterleitung statt JSON gilt als „Anmeldung nötig“. Rückfalloption: Bypass-Regel für `/_specbridge/*` plus Token.
- **Bestandsaufnahme:** Neuer Befehl `specbridge:routes [--missing] [--json]`, Status-Marker `<!-- spec-status: ungeprueft -->`, `specbridge:check --ungeprueft`.

## Implementierungsplan mit Akzeptanzkriterien

1. **Package-Gerüst** (composer, Provider, Config, Makro). AK: Angenommen ein Host mit Package, wenn `->spec('a.md')` an einer Route steht, dann liefert `$route->getAction('specbridge_spec')` `a.md`, auch bei deaktivierter SpecBridge.
2. **SpecPath und Storage.** AK: `../x.md`, `/etc/x.md`, `a\b.md`, `.git/x.md`, `x.php` und Symlinks nach außen → `invalid_path`; Schreiben ist atomar.
3. **Konflikterkennung.** AK: Angenommen die Datei wurde extern geändert, wenn mit altem ETag gespeichert wird, dann 409 mit aktuellem Inhalt, und die Datei bleibt unverändert.
4. **Resolver.** AK: `/kunden/1/bearbeiten` und `/kunden/2/bearbeiten` liefern dieselbe Spec; eine Route ohne Zuordnung liefert `no_mapping`; eine unbekannte URL liefert 404 `route_not_found`; Konfiguration und Makro werden ausgewertet, das Makro hat Vorrang.
5. **ActionIndex und Renderer.** AK: Marker ordnen sich der Überschrift zu, Marker in Codeblöcken nicht; `<script>` und `javascript:`-Links tauchen im HTML nicht auf.
6. **HTTP und Schutz.** AK: ohne `SPECBRIDGE_ENABLED` oder bei `APP_ENV=production` → 404; Origin `https://evil.example` → 403; ohne Header → 400; `TrimStrings` verändert den Inhalt nicht.
7. **Command `specbridge:check`** meldet fehlende Dateien, ungültige Zuordnungen und doppelte Aktions-IDs (Exit-Code ≠ 0).
8. **Erweiterung:** Optionen (Projekte, Berechtigung pro Host), Side-Panel (Lesen, Bearbeiten, Vorschau, Speichern, Konflikt, Dirty-Schutz, Entwürfe), Auto-Wechsel, verständliche Fehler, Inspektor. AK: Ein Klick im Inspektor auf einen Löschbutton löst keinen Request aus und öffnet den Abschnitt.
9. **Integration packages_dev:** Demo-Routen `/specbridge-demo/kunden…` mit Blade- und Vue-Elementen sowie Demo-Specs; E2E-Test mit Playwright und geladener Erweiterung.
10. **Doku:** README in beiden Repos, `docs/` im Package (Architektur, Installation, Konfiguration, API, Beispiele, Inspektor, Sicherheit, Tests).

## Spec-Arten

Die Art leitet das Package nur aus dem ersten Ordner ab (`global/` → global, `domain/` → domain, `features/` → feature, sonst feature mit `outside: true`). Verweise sind normale relative Markdown-Links; ausgewertet wird nur die Stufe Feature → Domain. Kein zusätzlicher Index nötig. Hintergrund: [Spec-Format](../.project/specs/spec-format.md#spec-arten); die frühere Gliederung Global/Modul/Seite ist mit dem Nachtrag vom 03.12.2026 ersetzt.

## Verbindlicher API-Vertrag (Version 2, Spec-Stand 2026-12-03, noch umzusetzen)

Package (`/_specbridge`, Header `X-SpecBridge: 1`, `Accept: application/json`, optional `Authorization: Bearer`, Anfragen mit `credentials: 'include'`):

- `GET /status` → `{name, api_version: 2, package_version, specs_path, specs_dir_exists, token_required, working_copy: "none"|"storage", working_copy_synced_at: ISO|null, working_copy_changed: int}`
- `GET /resolve?url=…&method=GET` → `{route: {name, uri, methods, is_fallback, controller}, spec: {path, exists, source: "route"|"file"}|null, reason: "mapped"|"no_mapping"|"invalid_mapping", message, domains: [{path, title, exists}], global: [{path, title}]}`
- `GET /specs` → `{specs: [{path, title, status, kind: "global"|"domain"|"feature", outside, actions: [Action]}]}`
- `GET /spec?path=…` → `Spec = {path, title, status: "ungeprueft"|null, kind, outside, links: [{path, exists, line}], content, etag, modified_at, html, headings: [{id, level, text, line, actions}], actions: [Action]}`; `Action = {id, path, heading_id, heading, line}`
- `PUT /spec` `{path, content, base_etag}` → `Spec` | 409 `spec_conflict` mit `details: {path, content, etag, modified_at}`
- `POST /template` `{path?, title?, route?, actions?: [{id, label}]}` → `{content, suggested_path, skipped_actions: [{id, path}]}`
- `POST /spec` `{path, content?, title?, route?, actions?, map_route?: bool}` → 201 `Spec + {skipped_actions, mapped}` | 409 `spec_exists`
- `POST /preview` `{content}` → `{html, headings, actions, status}`
- `GET /actions/{id}?spec=…` → `{id, path, heading_id, heading, line, ambiguous, candidates: [Action]}` | 404 `action_not_found`
- `GET /actions?ids=a,b,…` (höchstens 200) → `{actions: {"a": Action|null, "b": Action|null}}`
- Fehler: `{error: {code, message, details?}}`

Dashboard (neu, noch zu bauen; Basis `https://dashboard.lan/api/v1/agent-dashboard`, `Authorization: Bearer <token>`):

- `POST /projects/{id}/spec-aenderungen` `{spec_pfad, basis_inhalt, basis_etag, neuer_inhalt, notiz?, aktionen?: [string], seiten_url?, route?, zuordnung?: {route, spec_pfad}, weiter_auf_task_id?}` → `{task_id, status, ergaenzt: bool, url}`
- `GET /projects/{id}/spec-aenderungen?spec_pfad=…&offen=1[&mit_inhalt=1]` → `{data: [{task_id, status, spec_pfad, basis_etag, neuer_etag, notiz, aktionen, eingereicht_am, ergaenzt_am, url, basis_inhalt?, neuer_inhalt?, diff?}]}`
- `GET /projects` (vorhanden) für die Projektauswahl.
