# SpecBridge – Spezifikation

SpecBridge verbindet eine laufende Laravel-Webanwendung im Browser mit ihren Markdown-Spezifikationen. Ein Entwickler öffnet eine Seite der Anwendung in Chrome, wählt die Seite oder ein Bedienelement aus und kann die zugehörige Spezifikation sofort lesen, bearbeiten und speichern, ohne die Datei suchen zu müssen.

Die Spezifikationen sind die **Single Source of Truth** für das gewünschte Verhalten. Sie bleiben Markdown-Dateien im Projekt, werden mit Git versioniert und von KI-Agenten gelesen und bearbeitet.

## Bestandteile

| Teil | Zweck | Spec |
|---|---|---|
| Laravel-Package `ithilbert/lv-specbridge` | Ordnet Routen den Specs zu, liest und schreibt Spec-Dateien über eine lokale API | [package/](package/) |
| Chrome-Erweiterung `chrome-specbridge` | Zeigt die Spec zur aktuellen Seite im Side-Panel, bietet Editor und Inspektionsmodus | [erweiterung/](erweiterung/) |
| Spec-Regel für KI-Agenten | Bringt Agenten das Spec-Format und den Umgang mit Änderungsaufträgen bei | [ki-regel.md](ki-regel.md) |
| Agent-Dashboard (`dashboard.lan`) | Nimmt Änderungsaufträge als Task vom neuen Typ „Spec-Anpassung“ entgegen | [dashboard-erweiterung.md](dashboard-erweiterung.md) |
| Agent-Graph (`~/projekte/Agents/claude`) | Eigener Ablauf für „Spec-Anpassung“: Spec übernehmen, dann planen und umsetzen | [ki-regel.md](ki-regel.md#ablauf-im-graph) |

## Dateien dieser Spec

- [spec-format.md](spec-format.md): Spec-Arten (Global, Domain, Feature), Ablage, Aktionsmarker, Vorlagen
- [package/routenzuordnung.md](package/routenzuordnung.md): Zuordnung Route → Feature-Spec, Prüfbefehl
- [package/spec-api.md](package/spec-api.md): Lesen, Speichern, Anlegen, Konflikte
- [package/sicherheit.md](package/sicherheit.md): Aktivierung, Zugriffsschutz, Pfadprüfung
- [package/installation.md](package/installation.md): Einbindung in Projekte
- [erweiterung/projekte.md](erweiterung/projekte.md): Projekte verwalten (localhost, .test, .lan)
- [erweiterung/side-panel.md](erweiterung/side-panel.md): Anzeige, Bereiche, Tabs je Aktion, Seitenwechsel
- [erweiterung/editor.md](erweiterung/editor.md): Bearbeiten, Speichern, Entwürfe, Konflikte
- [erweiterung/spec-anlegen.md](erweiterung/spec-anlegen.md): fehlende Feature- oder Domain-Spec aus Vorlage anlegen
- [bestandsaufnahme.md](bestandsaufnahme.md): erste Specs für bestehende Projekte per Agent
- [erweiterung/auftraege.md](erweiterung/auftraege.md): Änderungen als Auftrag an den Agent, Speichermodi
- [dashboard-erweiterung.md](dashboard-erweiterung.md): Anforderung an dashboard.lan
- [erweiterung/inspektionsmodus.md](erweiterung/inspektionsmodus.md): Elemente anklicken, Abschnitt öffnen oder anlegen

## Begriffe

| Begriff | Bedeutung |
|---|---|
| Spec | Markdown-Datei unter `.project/specs/`, beschreibt den Soll-Zustand eines Teils der App |
| Spec-Art | Global, Domain oder Feature, ergibt sich aus dem ersten Ordner – siehe [spec-format.md](spec-format.md#spec-arten) |
| Global-Spec | Konventionen für die ganze App ohne eigene Logik: Layout, Bedienregeln, Begriffe, Sprache, Technik (`global/`) |
| Domain-Spec | ein Geschäftsobjekt: Felder, Zustände, Beziehungen (`domain/`) |
| Feature-Spec | eine fachliche Funktion: was sie können muss, Regeln, Validierungen, Akzeptanzkriterien (`features/`); einer oder mehreren Routen zugeordnet |
| Arbeitsauftrag | Dashboard-Task, der Specs und Code ändert; hat keine eigene Spec, der Spec-Diff ist die Anforderung |
| Aktion | Teilfunktion, die ein Bedienelement auslöst, z. B. „Kunde löschen“, mit stabiler ID wie `customers.delete`; steht in einer Feature- oder Global-Spec |
| Aktionsmarker | `<!-- spec-action: customers.delete -->` im Markdown, verbindet den Abschnitt mit der ID |
| Aktionsattribut | `data-spec-action="customers.delete"` an einem HTML-Element der Anwendung |
| Zuordnung | Verbindung Route → Spec, per Route-Makro oder Zuordnungsdatei |
| Änderungsauftrag | Im Browser geänderte Spec, als Dashboard-Task an einen Agent geschickt; der Agent bringt sie ins Repo und setzt sie um |
| Speichermodus | je Projekt „Direkt“ (Datei im Repo-Checkout schreiben) oder „Auftrag“ (Änderungsauftrag senden und Arbeitskopie schreiben) |
| Arbeitskopie | Kopie der Specs in `storage` einer Instanz, die aus einem Image läuft; enthält die eigenen gesendeten Änderungen, wird bei jedem Update auf den Stand des Branches zurückgesetzt |
| Projekt | Eine lokale Laravel-Anwendung, in der Erweiterung über ihre Origin eingetragen (z. B. `http://kunden.lan`) |

## Nicht-Ziele der ersten Version

- KI-Agenten starten: SpecBridge legt nur einen Dashboard-Task an. Ob und wann ein Agent ihn abarbeitet, regelt wie bisher „Auto-Umsetzung“ im Dashboard
- Direkt ins Repo schreiben (Commit/Push aus der App): ins Repo schreibt nur der Agent
- Cloud-Synchronisation oder externe Dienste
- Betrieb auf öffentlich erreichbaren Servern
- Benutzer- und Rollenverwaltung, Datenbank
- Specs automatisch aus Code generieren (eine Vorlage beim Anlegen zählt nicht dazu)

Die Architektur soll diese Erweiterungen später ohne Umbau zulassen.

## Entschieden nach Rückfrage

- **Spec-Arten** Global, Domain, Feature (Nachtrag vom 03.12.2026, ersetzt die Ebenen Global, Modul, Seite). Keine View-Specs: den Seitenaufbau beschreibt der Code, Konventionen stehen in `global/`, Abweichungen im Abschnitt `## Oberfläche` des Features. View-Specs lassen sich später als eigener Ordner ergänzen, falls sie fehlen.
- **Feature-Specs sind dauerhaft** und beschreiben den aktuellen Stand einer Funktion. Arbeitsaufträge haben keine eigene Spec mehr, sie ändern den Bauplan ([KI-Regel](ki-regel.md#ablauf-im-graph)).
- **Modul-Ebene entfällt.** Unterordner unter `features/` gruppieren nur.
- **Aktions-IDs** bleiben projektweit eindeutig. Eine Seite darf Aktionen aus mehreren Features enthalten; das Panel findet sie über die ID.
- **Inspektor** kann fehlende Abschnitte anlegen, auch für Elemente ohne Attribut (der Agent ergänzt das Attribut im Code).
- **Eine Quelle je Thema:** Glossar und fachliches Datenmodell ziehen in die Specs, der Stack nach `global/technik.md` (per `@import` in der `CLAUDE.md`).

## Zur Prüfung

Diese Punkte habe ich selbst festgelegt. Bitte bestätigen oder ändern:

1. **Zuordnungsdatei statt PHP-Config:** Zuordnungen ohne Makro stehen in `.project/specs/routes.json` statt in `config/specbridge.php`. So kann das Package sie beim Anlegen einer Spec sicher mitschreiben (eine PHP-Datei automatisch zu ändern ist fehleranfällig), sie liegen bei den Specs, und KI-Agenten finden sie dort. Siehe [package/routenzuordnung.md](package/routenzuordnung.md).
2. **Tabs je Aktion beim Bearbeiten:** Der Editor enthält immer die ganze Datei. Im Tab einer Aktion springt er zu deren Abschnitt und hebt ihn hervor, die übrigen Abschnitte sind eingeklappt. Den Abschnitt allein zu bearbeiten und beim Speichern wieder einzufügen wäre möglich, wird bei Konflikten aber unübersichtlich. Siehe [erweiterung/editor.md](erweiterung/editor.md).
3. **Routen-Infos in der Vorlage** sind eine Momentaufnahme beim Anlegen. Sie werden nicht automatisch aktualisiert; `specbridge:check` meldet Abweichungen. Siehe [spec-format.md](spec-format.md).
4. **Speichermodus-Standard:** „Direkt“ für `localhost`, `127.0.0.1` und `*.test`, „Auftrag“ für alle anderen Hosts. Siehe [erweiterung/auftraege.md](erweiterung/auftraege.md).
5. **Dashboard-Token in der Erweiterung:** Ein Token für alle Projekte, weil Dashboard-Tokens ohnehin nicht projektgebunden sind (ADR 0099 im Dashboard). Siehe [erweiterung/projekte.md](erweiterung/projekte.md).
6. **Ein Projekt pro Origin:** Mehrere Laravel-Apps unter derselben Origin (z. B. in Unterverzeichnissen) werden nicht unterstützt.
7. **Dateien außerhalb der Struktur** (z. B. alte `kunden/_modul.md`) zeigt das Panel weiter als Feature an, `specbridge:check` warnt nur. So bricht beim Umzug nichts. Siehe [spec-format.md](spec-format.md#ablage).
8. **Domain im Panel nur über Links:** Der Bereich Domain zeigt die Domain-Specs, die die Features der Seite im Abschnitt „Daten“ verlinken, eine Stufe tief. Nicht alle Domain-Specs. Siehe [erweiterung/side-panel.md](erweiterung/side-panel.md#bereiche).
9. **Arbeitsordner des Graphs** `.project/features/<slug>/` bleiben für `plan.md` und `pruefung.md`, ohne `spec.md`. Ob er umbenannt wird, entscheidet der Graph-Task. Siehe [ki-regel.md](ki-regel.md#ablauf-im-graph).

## Umbau auf Spec-Arten (Stand 2026-12-03)

Was sich gegenüber der umgesetzten ersten Fassung ändert. Speichern, Konflikte, Arbeitskopie, Sicherheit, Editor, Aufträge und Routenzuordnung bleiben unverändert.

**Package**

- `SpecLevel` (global, modul, seite) wird `SpecKind` (global, domain, feature) mit `outside` für Dateien außerhalb der drei Ordner; `moduleOf()` entfällt.
- `resolve`: `module` entfällt, neu `domains` aus den Links der Feature-Spec ([Spec-API](package/spec-api.md#spec-arten)).
- Spec-Antworten: `level`/`module` → `kind`, neu `links`. Neuer Endpunkt `GET /actions?ids=…`. API-Version 2.
- Vorlagen: Feature, Domain, Global statt Seite, Modul, Daten.
- README des Packages: Ablage-Beispiel und Begriffe nachziehen.
- `specbridge:check`: Dateien außerhalb der Struktur, Zuordnung auf Nicht-Feature, kaputte Links.

**Erweiterung**

- Bereiche Features, Domain, Global statt Global, Modul, Seite; weitere Features der Seite über `GET /actions?ids=…`.
- Inspektor-Dialog „Abschnitt anlegen“ mit Wahl der Spec und ID-Vorschlag für Elemente ohne Attribut.
- Spec anlegen: vorhandenes Feature wählen (nur Zuordnung) oder neues anlegen; Domain-Spec aus fehlendem Link anlegen.
- Prüfung der API-Version 2.

**Demo in packages_dev**

- `kunden-demo/_modul.md`, `_daten.md`, `liste.md`, `bearbeiten.md` → `domain/kunde.md` und `features/kunden-demo/verwalten.md`; `global/layout.md` und `global/bedienung.md` bleiben. Zuordnungen der Demo-Routen anpassen.

**Außerhalb**

- Dashboard-Tasks #2700 (Graph: Arbeitsaufträge ohne eigene Spec, siehe [KI-Regel](ki-regel.md#ablauf-im-graph)) und #2701 (Rule `core-specs`, Skills `neues-feature` und `bugfix`) um den Nachtrag ergänzen.
