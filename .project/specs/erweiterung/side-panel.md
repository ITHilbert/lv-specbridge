# Side-Panel

Das Side-Panel zeigt die Feature-Spec der aktuell geöffneten Seite, die Domain-Objekte, mit denen sie arbeitet, und die globalen Konventionen. Es öffnet sich per Klick auf das Erweiterungssymbol und folgt dem aktiven Tab des Fensters.

## Aufbau

```
┌──────────────────────────────────────────┐
│ Kunden-App · customers.index             │  Projekt · Route
│ features/kunden/verwalten.md     ⟳  ☰   │  Spec-Pfad · Neu laden · Alle Specs
│ [Lesen|Bearbeiten]  [🔍 Inspizieren] [💾] │  💾 = Speichern bzw. Auftrag senden
├──────────────────────────────────────────┤
│ 2 offene Aufträge: #2601 · #2610   Diff  │  nur bei offenen Aufträgen
├──────────────────────────────────────────┤
│ ▸Features │ Domain │ Global               │  Bereiche
├──────────────────────────────────────────┤
│ Kunden verwalten │ Kunde löschen │ …     │  Tabs des Bereichs
├──────────────────────────────────────────┤
│                                          │
│   gerenderte Spec bzw. Editor            │
│                                          │
├──────────────────────────────────────────┤
│ Statuszeile: gespeichert 14:02 / Fehler  │
└──────────────────────────────────────────┘
```

## Bereiche
<!-- spec-action: erweiterung.panel.bereiche -->

Über den Tabs wählt der Entwickler den Bereich ([Spec-Format](../spec-format.md#spec-arten)):

- **Features** (beim Laden aktiv): die der Route zugeordnete Feature-Spec, dazu jede weitere Feature-Spec, in der eine Aktion der Seite dokumentiert ist (gefunden über die `data-spec-action`-Attribute der Seite). Die zugeordnete steht zuerst.
- **Domain:** ein Tab je Domain-Spec, die eine Feature-Spec des Bereichs im Abschnitt „Daten“ verlinkt. Verlinkte, aber fehlende Dateien erscheinen als „fehlt“ mit „Anlegen“.
- **Global:** ein Tab je Datei unter `global/` (Layout, Bedienung, Begriffe, Sprache, Technik …).
- Jeder Bereich zeigt Band, Editor und Aufträge genauso. Bearbeiten und Änderungsaufträge funktionieren in allen Bereichen.
- Der Inspektor wechselt automatisch in den Bereich, in dem die angeklickte Aktion dokumentiert ist (z. B. Hauptmenü → Global/Layout).

## Tabs
<!-- spec-action: erweiterung.panel.tabs -->

- Im Bereich Features hat jede Feature-Spec einen Tab mit ihrem Titel, der die ganze Spec zeigt.
- Für jede Aktion einer Feature-Spec (Abschnitt mit Aktionsmarker), deren Element auf der Seite vorkommt, gibt es einen eigenen Tab, benannt nach der Überschrift. Er zeigt nur diesen Abschnitt bis zur nächsten Überschrift gleicher oder höherer Ebene und nennt die Datei, wenn es nicht die zugeordnete Spec ist. Aktionen der zugeordneten Spec ohne Element auf der Seite (z. B. API-only) erscheinen ebenfalls.
- Tabs von Aktionen, die ein offener Änderungsauftrag betrifft, tragen einen Punkt ([Änderungsaufträge](auftraege.md)).
- Elemente der Seite mit `data-spec-action`, die in keiner Spec dokumentiert sind, erscheinen als ausgegraute Tabs „nicht dokumentiert“. Ein Klick bietet „Abschnitt anlegen“ an ([Inspektionsmodus](inspektionsmodus.md#abschnitt-anlegen)).
- Der Inspektionsmodus aktiviert den Tab der angeklickten Aktion ([Inspektionsmodus](inspektionsmodus.md)).
- Bei vielen Tabs scrollen sie horizontal, ein Menü listet alle.

## Anzeigen
<!-- spec-action: erweiterung.panel.anzeigen -->

- Das Panel ermittelt über `resolve` die Route und lädt die zugeordnete Spec.
- Arbeitet die Instanz mit Arbeitskopie, steht unter dem Spec-Pfad „Arbeitskopie seit Update vom 03.12., 14:02“; weicht die Spec von der Quelle ab, zusätzlich „eigene Änderungen“.
- Darstellung: Überschriften, Listen, Tabellen, Codeblöcke, Links. Das HTML kommt vom Package und wird zusätzlich über eine Allowlist bereinigt.
- Links auf andere Specs öffnen diese im Panel; ein Zurück-Button führt zur zugeordneten Feature-Spec. Externe Links öffnen in einem neuen Tab.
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
| Datei fehlt | „Die Spec `features/kunden/verwalten.md` gibt es noch nicht.“ | Spec anlegen |
| Anmeldung (z. B. Authelia) verlangt: Antwort ist HTML oder Weiterleitung statt JSON | „Bitte zuerst bei der App anmelden (z. B. Authelia).“ | App in neuem Tab öffnen |
| Spec aus Bestandsaufnahme | Band „Bestandsaufnahme – noch nicht geprüft“ ([Bestandsaufnahme](../bestandsaufnahme.md)) | Als geprüft markieren |
| Dashboard nicht erreichbar | „Aufträge nicht abrufbar.“ (im Band, Lesen und Bearbeiten gehen weiter) | Erneut versuchen |
| Interne Seiten (`chrome://`) | „Auf dieser Seite ist SpecBridge nicht verfügbar.“ | – |

## Akzeptanzkriterien

- Angenommen `customers.index` ist `features/kunden/verwalten.md` zugeordnet, und diese verlinkt im Abschnitt „Daten“ `domain/kunde.md`, wenn das Panel die Seite anzeigt, dann gibt es die Bereiche Features, Domain und Global, Features ist aktiv, und Domain hat den Tab „Kunde“.
- Angenommen die Kundenliste enthält einen Button `data-spec-action="rechnungen.erstellen"`, dokumentiert in `features/rechnungen/stellen.md`, wenn das Panel die Seite anzeigt, dann hat der Bereich Features die Tabs „Kunden verwalten“ und „Rechnung stellen“, und der Tab der Aktion nennt `features/rechnungen/stellen.md`.
- Angenommen das Hauptmenü trägt `data-spec-action="global.menu"`, dokumentiert in `global/layout.md`, wenn der Entwickler es im Inspektor anklickt, dann wechselt das Panel zum Bereich Global und zeigt den Abschnitt.
- Angenommen die Feature-Spec von `customers.index` enthält die Aktionen „Kunde löschen“ und „Kunde anlegen“, wenn das Panel sie anzeigt, dann gibt es die Tabs „Kunden verwalten“, „Kunde löschen“ und „Kunde anlegen“.
- Angenommen die Feature-Spec verlinkt `domain/vertrag.md`, die es nicht gibt, wenn das Panel sie anzeigt, dann zeigt der Bereich Domain „Vertrag – fehlt“ mit „Anlegen“.
- Angenommen die Seite enthält einen Button mit `data-spec-action="customers.export"`, der nirgends dokumentiert ist, wenn das Panel die Spec anzeigt, dann erscheint ein ausgegrauter Tab „customers.export – nicht dokumentiert“.
- Angenommen das Panel zeigt `/kunden/1/bearbeiten`, wenn der Entwickler per `wire:navigate` auf `/kunden` wechselt, dann zeigt das Panel ohne Zutun die Spec der Kundenliste.
- Angenommen es gibt ungespeicherte Änderungen, wenn der Entwickler die Seite wechselt, dann bleibt die bearbeitete Spec sichtbar und das Banner erscheint.
- Angenommen die Route hat keine Zuordnung, wenn das Panel lädt, dann nennt es den Routennamen, zeigt das Code-Beispiel und bietet „Spec anlegen“ an.
- Angenommen eine Spec enthält `<img src=x onerror=alert(1)>`, wenn sie angezeigt wird, dann wird kein Skript ausgeführt.
