# Side-Panel

Das Side-Panel zeigt die Spec der aktuell geöffneten Seite. Es öffnet sich per Klick auf das Erweiterungssymbol und folgt dem aktiven Tab des Fensters.

## Aufbau

```
┌──────────────────────────────────────────┐
│ Kunden-App · customers.index             │  Projekt · Route
│ customers/index.md               ⟳  ☰   │  Spec-Pfad · Neu laden · Alle Specs
│ [Lesen|Bearbeiten]  [🔍 Inspizieren] [💾] │  💾 = Speichern bzw. Auftrag senden
├──────────────────────────────────────────┤
│ 2 offene Aufträge: #2601 · #2610   Diff  │  nur bei offenen Aufträgen
├──────────────────────────────────────────┤
│ Global │ Modul: Kunden │ ▸Seite            │  Ebenen
├──────────────────────────────────────────┤
│ Seite │ Kunde löschen │ Kunde anlegen │ … │  Tabs der Ebene
├──────────────────────────────────────────┤
│                                          │
│   gerenderte Spec bzw. Editor            │
│                                          │
├──────────────────────────────────────────┤
│ Statuszeile: gespeichert 14:02 / Fehler  │
└──────────────────────────────────────────┘
```

## Ebenen
<!-- spec-action: erweiterung.panel.ebenen -->

Über den Tabs wählt der Entwickler die Ebene ([Spec-Format](../spec-format.md#ebenen)):

- **Global:** Tabs für jede Datei unter `global/` (Layout, Bedienung, Rollen, Begriffe, Sprache, Technik, Datenmodell …).
- **Modul:** nur, wenn die Seite zu einem Modul gehört. Tabs „Modul“ (`_modul.md`), „Daten“ (`_daten.md`) und weitere `_*.md`. Fehlt `_modul.md`, zeigt die Ebene „Modul-Spec fehlt“ mit „Anlegen“.
- **Seite:** wie unten beschrieben. Beim Laden einer Seite ist diese Ebene aktiv.
- Jede Ebene zeigt Band, Editor und Aufträge genauso wie die Seite. Bearbeiten und Änderungsaufträge funktionieren auf allen Ebenen.
- Der Inspektor wechselt automatisch in die Ebene, in der die angeklickte Aktion dokumentiert ist (z. B. Hauptmenü → Global/Layout).

## Tabs je Aktion
<!-- spec-action: erweiterung.panel.tabs -->

- Der erste Tab „Seite“ zeigt die ganze Spec.
- Für jede Aktion der Spec (Abschnitt mit Aktionsmarker) gibt es einen eigenen Tab, benannt nach der Überschrift. Er zeigt nur diesen Abschnitt bis zur nächsten Überschrift gleicher oder höherer Ebene.
- Tabs von Aktionen, die ein offener Änderungsauftrag betrifft, tragen einen Punkt ([Änderungsaufträge](auftraege.md)).
- Elemente der Seite mit `data-spec-action`, die in keiner Spec dokumentiert sind, erscheinen als ausgegraute Tabs „nicht dokumentiert“. Ein Klick bietet „Abschnitt anlegen“ an ([Editor](editor.md)).
- Ist eine Aktion in einer anderen Spec dokumentiert, öffnet ihr Tab diesen Abschnitt und nennt die Datei.
- Der Inspektionsmodus aktiviert den Tab der angeklickten Aktion ([Inspektionsmodus](inspektionsmodus.md)).
- Bei vielen Aktionen scrollen die Tabs horizontal, ein Menü listet alle.

## Anzeigen
<!-- spec-action: erweiterung.panel.anzeigen -->

- Das Panel ermittelt über `resolve` die Route und lädt die zugeordnete Spec.
- Arbeitet die Instanz mit Arbeitskopie, steht unter dem Spec-Pfad „Arbeitskopie seit Update vom 03.12., 14:02“; weicht die Spec von der Quelle ab, zusätzlich „eigene Änderungen“.
- Darstellung: Überschriften, Listen, Tabellen, Codeblöcke, Links. Das HTML kommt vom Package und wird zusätzlich über eine Allowlist bereinigt.
- Links auf andere Specs öffnen diese im Panel; ein Zurück-Button führt zur Seiten-Spec. Externe Links öffnen in einem neuen Tab.
- „Alle Specs“ listet alle Specs des Projekts mit Titel; ein Klick öffnet die Spec im Panel.

## Seitenwechsel
<!-- spec-action: erweiterung.panel.seitenwechsel -->

- Bei jedem Wechsel der URL des aktiven Tabs lädt das Panel die passende Spec neu. Das gilt auch für Wechsel ohne Neuladen (Livewire `wire:navigate`, Vue-Router, History-API) und für Tabwechsel.
- Führt die neue URL zur selben Spec, bleibt die Ansicht (Tab, Scrollposition) erhalten.
- Gibt es ungespeicherte Änderungen, wechselt das Panel nicht. Stattdessen erscheint ein Banner: „Die Seite wurde gewechselt. Du hast ungespeicherte Änderungen an …“ mit den Buttons **Speichern und wechseln**, **Verwerfen und wechseln** und **Hierbleiben**.

## Meldungen

Jede Meldung sagt, was los ist und was zu tun ist:

| Lage | Meldung | Angebot |
|---|---|---|
| Tab gehört zu keinem Projekt | „Diese Seite gehört zu keinem eingetragenen Projekt.“ | Link zu den Optionen |
| App nicht erreichbar | „Die App unter … antwortet nicht.“ | Erneut versuchen |
| SpecBridge nicht aktiv | „SpecBridge ist nicht aktiv. `SPECBRIDGE_ENABLED=true` und `APP_ENV=local` prüfen.“ | – |
| Keine Route zur URL | „Zu dieser URL gibt es keine Laravel-Route.“ | Alle Specs |
| Route ohne Zuordnung | „Der Route `customers.index` ist keine Spec zugeordnet.“ mit Code-Beispiel `->spec('…')` | Spec anlegen |
| Zuordnung ungültig | „Die Zuordnung `…` ist ungültig: …“ | – |
| Datei fehlt | „Die Spec `customers/index.md` gibt es noch nicht.“ | Spec anlegen |
| Anmeldung (z. B. Authelia) verlangt: Antwort ist HTML oder Weiterleitung statt JSON | „Bitte zuerst bei der App anmelden (z. B. Authelia).“ | App in neuem Tab öffnen |
| Spec aus Bestandsaufnahme | Band „Bestandsaufnahme – noch nicht geprüft“ ([Bestandsaufnahme](../bestandsaufnahme.md)) | Als geprüft markieren |
| Dashboard nicht erreichbar | „Aufträge nicht abrufbar.“ (im Band, Lesen und Bearbeiten gehen weiter) | Erneut versuchen |
| Interne Seiten (`chrome://`) | „Auf dieser Seite ist SpecBridge nicht verfügbar.“ | – |

## Akzeptanzkriterien

- Angenommen die Seite `kunden/liste.md` gehört zum Modul `kunden` mit `_modul.md` und `_daten.md`, wenn das Panel sie anzeigt, dann gibt es die Ebenen Global, Modul und Seite, und die Ebene Modul hat die Tabs „Modul“ und „Daten“.
- Angenommen das Hauptmenü trägt `data-spec-action="global.menu"`, dokumentiert in `global/layout.md`, wenn der Entwickler es im Inspektor anklickt, dann wechselt das Panel zur Ebene Global und zeigt den Abschnitt.
- Angenommen die Spec von `customers.index` enthält die Aktionen „Kunde löschen“ und „Kunde anlegen“, wenn das Panel sie anzeigt, dann gibt es die Tabs „Seite“, „Kunde löschen“ und „Kunde anlegen“.
- Angenommen die Seite enthält einen Button mit `data-spec-action="customers.export"`, der nirgends dokumentiert ist, wenn das Panel die Spec anzeigt, dann erscheint ein ausgegrauter Tab „customers.export – nicht dokumentiert“.
- Angenommen das Panel zeigt `/kunden/1/bearbeiten`, wenn der Entwickler per `wire:navigate` auf `/kunden` wechselt, dann zeigt das Panel ohne Zutun die Spec der Kundenliste.
- Angenommen es gibt ungespeicherte Änderungen, wenn der Entwickler die Seite wechselt, dann bleibt die bearbeitete Spec sichtbar und das Banner erscheint.
- Angenommen die Route hat keine Zuordnung, wenn das Panel lädt, dann nennt es den Routennamen, zeigt das Code-Beispiel und bietet „Spec anlegen“ an.
- Angenommen eine Spec enthält `<img src=x onerror=alert(1)>`, wenn sie angezeigt wird, dann wird kein Skript ausgeführt.
