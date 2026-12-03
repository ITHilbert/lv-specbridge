# Spec-API

Lokale JSON-Schnittstelle des Packages für die Chrome-Erweiterung. Präfix: `/_specbridge` (konfigurierbar). Die Zugriffsregeln stehen in [sicherheit.md](sicherheit.md).

## Endpunkte

| Methode und Pfad | Zweck |
|---|---|
| `GET /status` | Erkennung: App-Name, API-Version, Spec-Verzeichnis, ob ein Token nötig ist, Art der Arbeitskopie (`working_copy`: `none` oder `storage`), Stand der Arbeitskopie |
| `GET /resolve?url=…&method=GET` | Seite auflösen ([Routenzuordnung](routenzuordnung.md)), samt verlinkter Domain-Specs und Global-Specs |
| `GET /specs` | alle Specs mit Titel, Art (`global`, `domain`, `feature`) und Aktionen |
| `GET /spec?path=…` | eine Spec lesen |
| `PUT /spec` | Spec speichern |
| `POST /spec` | Spec anlegen (aus der Vorlage ihrer Art) |
| `POST /template` | Vorlagentext für eine neue Spec erzeugen, ohne Datei anzulegen (für den Modus „Auftrag“) |
| `POST /preview` | Markdown für die Vorschau rendern |
| `GET /actions/{id}?spec=…` | Aktion projektweit finden |
| `GET /actions?ids=a,b,…` | mehrere Aktionen auf einmal finden (alle IDs einer Seite) |

Jede Antwort mit Spec-Inhalt enthält: Pfad, Titel, Rohinhalt, ETag (SHA-256 des Inhalts), Änderungszeit, gerendertes HTML, Überschriften (ID, Ebene, Text, Zeile, Aktionen) und Aktionen (ID, Überschrift, Zeile).

Fehler haben immer das Format `{"error": {"code": "…", "message": "…", "details": {…}}}` mit deutscher, verständlicher Meldung.

## Spec-Arten
<!-- spec-action: package.spec-arten -->

- Das Package leitet die Art aus dem ersten Ordner ab ([Spec-Format](../spec-format.md#ablage)): `global/…` → `global`, `domain/…` → `domain`, `features/…` → `feature`. Alles andere gilt als `feature` und trägt `outside: true`.
- `resolve` liefert zusätzlich `domains: [{path, title, exists}]` (Links der zugeordneten Feature-Spec auf `domain/…`, in Reihenfolge des Vorkommens, ohne Doppelte) und `global: [{path, title}]`.
- Jede Antwort mit Spec-Inhalt enthält `kind` und `links: [{path, exists, line}]` (Links auf andere Specs).
- `GET /actions?ids=…` liefert je ID die Fundstelle oder `null`. Daraus bildet die Erweiterung die weiteren Features einer Seite. Höchstens 200 IDs je Anfrage.
- API-Version 2: `level` und `module` entfallen. Die Erweiterung verlangt Version 2 und meldet bei Version 1 „Package zu alt, bitte aktualisieren“.

## Lesen
<!-- spec-action: package.spec.read -->

- Liefert Inhalt und gerendertes HTML.
- Markdown wird auf dem Server gerendert (`league/commonmark`, in Laravel enthalten). Roh-HTML wird entfernt, unsichere Links (`javascript:`, `data:`) werden nicht verlinkt.
- Überschriften erhalten stabile Anker. Überschriften mit Aktionen tragen deren IDs, damit die Erweiterung Tabs und Sprungziele bilden kann.

## Speichern
<!-- spec-action: package.spec.save -->

- Die Erweiterung schickt Pfad, neuen Inhalt und den ETag, den sie beim Laden erhalten hat (`base_etag`).
- Das Package vergleicht den ETag unter einer Sperre mit der Datei auf der Platte.
  - Gleich: Die Datei wird atomar ersetzt (Temp-Datei, dann umbenennen). Dateirechte bleiben erhalten.
  - Verschieden: Antwort **409 `spec_conflict`** mit aktuellem Inhalt und ETag. Die Datei bleibt unverändert.
- Ein bewusstes Überschreiben nach Konflikt läuft als normales Speichern mit dem ETag aus der 409-Antwort. Damit kann nie versehentlich eine dritte, noch neuere Fassung überschrieben werden.
- Der Inhalt wird byte-genau gespeichert: keine abgeschnittenen Leerzeichen, Zeilenenden bleiben wie gesendet.
- Höchstgröße: 1 MB (konfigurierbar), nur gültiges UTF-8.

## Anlegen
<!-- spec-action: package.spec.create -->

- Legt eine Spec nur an, wenn die Datei noch nicht existiert (sonst 409 `spec_exists`). Fehlende Unterverzeichnisse werden angelegt.
- Ohne mitgeschickten Inhalt erzeugt das Package die Vorlage der Art, die sich aus dem Pfad ergibt ([spec-format.md](../spec-format.md#vorlagen)). Optionale Angaben (nur bei Feature-Specs):
  - `route`: Routenname. Das Package trägt Titel und Routen-Tabelle (Methoden, URI, Controller) ein.
  - `actions`: Liste von Aktionen der Seite (ID und Beschriftung). Für jede entsteht unter „## Aktionen“ ein Abschnitt mit Marker.
  - `map_route: true`: Hat die Route noch keine Zuordnung, trägt das Package sie in `.project/specs/routes.json` ein. Bestehende Einträge bleiben unberührt, Routendateien werden nie geändert.
- Aktions-IDs, die schon in einer anderen Spec stehen, werden nicht doppelt angelegt. Die Antwort nennt sie.

## Arbeitskopie
<!-- spec-action: package.arbeitskopie -->

Für Instanzen, die aus einem Image laufen (z. B. `*.lan` im K3s), gilt `SPECBRIDGE_WORKING_COPY=storage`:

- Das Package liest und schreibt nicht in `.project/specs` des Images, sondern in einer Arbeitskopie unter `storage/app/specbridge/specs`. Die Specs im Image bleiben unverändert und sind die **Quelle**.
- **Anlegen:** Beim ersten Zugriff kopiert das Package alle Specs (und `routes.json`) aus der Quelle in die Arbeitskopie.
- **Zurücksetzen bei Update:** Das Package merkt sich einen Fingerabdruck der Quelle (Pfade und Inhalts-Hashes). Weicht die Quelle davon ab, weil ein Deploy neue Specs gebracht hat, ersetzt es die Arbeitskopie beim nächsten Zugriff vollständig durch die Quelle. Danach gilt wieder der Stand des Branches.
- `php artisan specbridge:sync` setzt die Arbeitskopie ausdrücklich zurück (z. B. aus einem Deploy-Skript), `--status` zeigt nur den Stand.
- Gelesen, aufgelöst, gespeichert und angelegt wird danach wie sonst, nur in der Arbeitskopie. Pfadprüfung, Sperre und ETag gelten dort genauso.
- `GET /status` meldet `working_copy: storage`, den Zeitpunkt des letzten Zurücksetzens und die Zahl der Specs, die von der Quelle abweichen.
- Die Arbeitskopie gelangt nie ins Repo. Ins Repo kommen Änderungen nur als [Änderungsauftrag](../erweiterung/auftraege.md) über einen Agent.

## Aktion finden
<!-- spec-action: package.action.find -->

- Sucht die ID in allen Specs.
- Bei mehreren Fundstellen gewinnt die Spec der aktuellen Seite (`spec`), sonst die alphabetisch erste. Die Antwort kennzeichnet das mit `ambiguous` und listet alle Fundstellen.
- Unbekannte ID: 404 `action_not_found`.

## Fehlercodes

| Code | HTTP | Bedeutung |
|---|---|---|
| `invalid_path` | 422 | Pfad unzulässig (siehe [sicherheit.md](sicherheit.md)) |
| `validation_failed` | 422 | Anfrage unvollständig |
| `spec_not_found` | 404 | Datei fehlt |
| `route_not_found` | 404 | keine Route zur URL |
| `action_not_found` | 404 | Aktion nirgends dokumentiert |
| `not_active` | 404 | SpecBridge nicht aktiviert |
| `spec_conflict` | 409 | Datei wurde zwischenzeitlich geändert |
| `spec_exists` | 409 | Datei existiert schon |
| `content_too_large` | 413 | Inhalt zu groß |
| `missing_header` | 400 | Header `X-SpecBridge` fehlt |
| `unauthorized` | 401 | Token fehlt oder falsch (nur mit Token) |
| `origin_forbidden` | 403 | Anfrage von fremder Webseite |
| `storage_error` | 500 | Dateisystemfehler (wird geloggt) |

## Akzeptanzkriterien

- Angenommen die Datei wurde nach dem Laden in einem anderen Editor geändert, wenn die Erweiterung mit dem alten ETag speichert, dann antwortet die API mit 409, liefert den neuen Inhalt mit, und die Datei bleibt unverändert.
- Angenommen der Inhalt endet mit zwei Leerzeichen und einer Leerzeile, wenn er gespeichert wird, dann steht er byte-genau so in der Datei.
- Angenommen eine Spec hat die Rechte 0640, wenn sie gespeichert wird, dann hat sie danach weiterhin 0640.
- Angenommen `features/kunden/neu.md` existiert nicht, wenn sie mit Route `customers.create`, zwei Aktionen und `map_route: true` angelegt wird, dann enthält die Datei Titel, Routen-Tabelle, beide Aktionsabschnitte mit Markern, und `routes.json` enthält den Eintrag, sofern die Route kein Makro hat.
- Angenommen die Datei existiert schon, wenn sie erneut angelegt wird, dann antwortet die API mit 409, und die Datei bleibt unverändert.
- Angenommen `customers.delete` steht in zwei Specs, wenn die Aktion mit `spec=features/kunden/verwalten.md` gesucht wird, dann liefert die API die Fundstelle in `features/kunden/verwalten.md` mit `ambiguous: true`.
- Angenommen `domain/vertrag.md` existiert nicht, wenn sie ohne Inhalt angelegt wird, dann enthält sie die Domain-Vorlage mit Felder, Zustände, Beziehungen.
- Angenommen `features/kunden/verwalten.md` verlinkt zweimal `domain/kunde.md` und einmal die fehlende `domain/vertrag.md`, wenn `/kunden` aufgelöst wird, dann enthält `domains` beide genau einmal, `vertrag` mit `exists: false`.
- Angenommen eine Seite trägt die IDs `customers.delete` und `unbekannt`, wenn die Erweiterung `GET /actions?ids=customers.delete,unbekannt` abfragt, dann erhält sie die Fundstelle für `customers.delete` und `null` für `unbekannt`.
- Angenommen `SPECBRIDGE_WORKING_COPY=storage`, wenn eine Spec gespeichert wird, dann ändert sich nur die Arbeitskopie, und die Datei in `.project/specs` bleibt unverändert.
- Angenommen die Arbeitskopie enthält eigene Änderungen, wenn ein Deploy andere Specs in die Quelle bringt, dann entspricht die Arbeitskopie nach dem nächsten Zugriff exakt der Quelle.
- Angenommen die Quelle ist unverändert, wenn die Instanz neu startet, dann bleiben die Änderungen in der Arbeitskopie erhalten (persistentes `storage` vorausgesetzt).
- Angenommen jemand fragt eine nicht existierende Spec ab, wenn die Antwort kommt, dann lautet der Code `spec_not_found` und die Meldung nennt den Pfad.
