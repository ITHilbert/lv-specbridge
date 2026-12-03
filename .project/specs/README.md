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

- [spec-format.md](spec-format.md): Aufbau einer Spec-Datei, Aktionsmarker, Vorlage
- [package/routenzuordnung.md](package/routenzuordnung.md): Zuordnung Route → Spec
- [package/spec-api.md](package/spec-api.md): Lesen, Speichern, Anlegen, Konflikte
- [package/sicherheit.md](package/sicherheit.md): Aktivierung, Zugriffsschutz, Pfadprüfung
- [package/installation.md](package/installation.md): Einbindung in Projekte
- [erweiterung/projekte.md](erweiterung/projekte.md): Projekte verwalten (localhost, .test, .lan)
- [erweiterung/side-panel.md](erweiterung/side-panel.md): Anzeige, Tabs je Aktion, Seitenwechsel
- [erweiterung/editor.md](erweiterung/editor.md): Bearbeiten, Speichern, Entwürfe, Konflikte
- [erweiterung/spec-anlegen.md](erweiterung/spec-anlegen.md): fehlende Spec aus Vorlage anlegen
- [bestandsaufnahme.md](bestandsaufnahme.md): erste Seiten-Specs für bestehende Projekte per Agent
- [erweiterung/auftraege.md](erweiterung/auftraege.md): Änderungen als Auftrag an den Agent, Speichermodi
- [dashboard-erweiterung.md](dashboard-erweiterung.md): Anforderung an dashboard.lan
- [erweiterung/inspektionsmodus.md](erweiterung/inspektionsmodus.md): Elemente anklicken, Abschnitt öffnen

## Begriffe

| Begriff | Bedeutung |
|---|---|
| Spec | Markdown-Datei unter `.project/specs/`, beschreibt eine Seite oder einen Bereich |
| Ebene | Global (`global/`), Modul (`<modul>/_modul.md`, `_daten.md`), Seite, Aktion – siehe [spec-format.md](spec-format.md#ebenen) |
| Global-Spec | gilt für die ganze App: Layout, Bedienung, Rollen, Begriffe, Sprache, Technik, Datenmodell |
| Modul-Spec | Ober-Spec eines Fachbereichs (`_modul.md`) mit Datenmodell (`_daten.md`); Modul = Ordner |
| Seiten-Spec | Spec, die einer oder mehreren Laravel-Routen zugeordnet ist |
| Feature-Spec | Änderungsvorhaben unter `.project/features/`; keine Ebene, wird nach Abschluss in den Bauplan übernommen |
| Aktion | Teilfunktion einer Seite, z. B. „Kunde löschen“, mit stabiler ID wie `customers.delete` |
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

- **Ebenen** Global, Modul, Seite, Aktion; Modul = Ordner; `_modul.md`, `_daten.md`.
- **Feature-Specs** bleiben Änderungsvorhaben; nach Abschluss wird der Bauplan nachgeführt. Im Panel erscheinen sie in Version 1 nicht.
- **Eine Quelle je Thema:** Glossar und fachliches Datenmodell ziehen in die Specs, der Stack nach `global/technik.md` (per `@import` in der `CLAUDE.md`).

## Zur Prüfung

Diese Punkte habe ich selbst festgelegt. Bitte bestätigen oder ändern:

1. **Zuordnungsdatei statt PHP-Config:** Zuordnungen ohne Makro stehen in `.project/specs/routes.json` statt in `config/specbridge.php`. So kann das Package sie beim Anlegen einer Spec sicher mitschreiben (eine PHP-Datei automatisch zu ändern ist fehleranfällig), sie liegen bei den Specs, und KI-Agenten finden sie dort. Siehe [package/routenzuordnung.md](package/routenzuordnung.md).
2. **Tabs je Aktion beim Bearbeiten:** Der Editor enthält immer die ganze Datei. Im Tab einer Aktion springt er zu deren Abschnitt und hebt ihn hervor, die übrigen Abschnitte sind eingeklappt. Den Abschnitt allein zu bearbeiten und beim Speichern wieder einzufügen wäre möglich, wird bei Konflikten aber unübersichtlich. Siehe [erweiterung/editor.md](erweiterung/editor.md).
3. **Routen-Infos in der Vorlage** sind eine Momentaufnahme beim Anlegen. Sie werden nicht automatisch aktualisiert; `specbridge:check` meldet Abweichungen. Siehe [spec-format.md](spec-format.md).
4. **Speichermodus-Standard:** „Direkt“ für `localhost`, `127.0.0.1` und `*.test`, „Auftrag“ für alle anderen Hosts. Siehe [erweiterung/auftraege.md](erweiterung/auftraege.md).
5. **Dashboard-Token in der Erweiterung:** Ein Token für alle Projekte, weil Dashboard-Tokens ohnehin nicht projektgebunden sind (ADR 0099 im Dashboard). Siehe [erweiterung/projekte.md](erweiterung/projekte.md).
6. **Ein Projekt pro Origin:** Mehrere Laravel-Apps unter derselben Origin (z. B. in Unterverzeichnissen) werden nicht unterstützt.
