# Spec-Format

Regeln für den Aufbau jeder Spec-Datei, die SpecBridge verwaltet. Die [KI-Regel](ki-regel.md) verweist auf diese Datei.

## Spec-Arten

Specs beschreiben den **aktuellen Soll-Zustand** der Anwendung, wie ein Bauplan. Es gibt drei Arten:

| Art | Ordner | Beschreibt |
|---|---|---|
| Global | `global/` | Konventionen für die ganze App: Layout, Bedienregeln (wo Buttons sitzen, wie Löschen bestätigt wird), Sprache, Begriffe, Tech-Stack |
| Domain | `domain/` | Geschäftsobjekte: Felder und ihre Bedeutung, Zustände, Beziehungen |
| Feature | `features/` | eine fachliche Funktion: was sie können muss, Regeln, Validierungen, Abläufe, Akzeptanzkriterien |

Dazu kommt die **Aktion**: ein Abschnitt mit Marker in einer Feature- oder Global-Spec, z. B. „Kunde löschen“. Sie verbindet ein Bedienelement der Seite mit seiner Beschreibung.

Grundregeln:

- **Nichts doppelt.** Eine Feature-Spec wiederholt keine Konvention aus `global/` und kein Feld aus `domain/`, sondern verlinkt darauf.
- **Global = Konventionen ohne eigene Logik.** Alles mit eigenem Verhalten ist ein Feature, auch wenn es überall vorkommt (Anmeldung, Rechteprüfung, Mandantenwechsel). Rollen als Geschäftsobjekt stehen in `domain/`.
- **Faustregel Feature oder Oberfläche:** Gilt eine Aussage auch ohne Oberfläche, also per API oder MCP, gehört sie in den fachlichen Teil des Features („Löschen nur nach Bestätigung, gesperrt bei offenen Rechnungen“). Wie etwas aussieht, regelt `global/` („Löschen-Button unten rechts, rot“).
- **Keine View-Specs.** Den Aufbau einzelner Seiten beschreibt der Code (Blade, Vue). Weicht eine Seite von den globalen Konventionen ab oder ist sie aufwendig (Assistent, Dashboard mit Kacheln), bekommt ihr Feature einen Abschnitt `## Oberfläche`, der nur das Abweichende nennt.

**Was ist ein Feature?** Eine fachliche Funktion mit eigenen Akzeptanzkriterien, die man benennen kann, z. B. „Kunden verwalten“, „Rechnung stellen“, „Anmelden“. Teilfunktionen wie Anlegen, Bearbeiten und Löschen sind Abschnitte darin. Wird ein Abschnitt zu groß, bekommt er eine eigene Datei (`features/kunden/loeschen.md`). Ein Feature entspricht meist einem UseCase oder einer Gruppe von UseCases; Web, API und MCP nutzen dasselbe Feature.

**Abgrenzung zu Arbeitsaufträgen:** Feature-Specs unter `.project/specs/features/` sind dauerhaft und beschreiben, was gilt. Ein Arbeitsauftrag (Dashboard-Task) ändert sie; der Git-Diff zeigt, was neu ist. Die Arbeitsordner des Agent-Graphs unter `.project/features/<slug>/` sind keine Specs ([KI-Regel](ki-regel.md#ablauf-im-graph)).

## Ablage

```
.project/specs/
├── global/
│   ├── layout.md          Layout, Navigation, Kopf, Fuß
│   ├── bedienung.md       Bedienregeln (Buttons, Löschen, Meldungen, Formulare, Tabellen)
│   ├── begriffe.md        Glossar
│   ├── sprache.md         Sprache, Ton, Übersetzungen
│   └── technik.md         Tech-Stack und Architektur
├── domain/
│   ├── uebersicht.md      alle Geschäftsobjekte und ihre Beziehungen
│   ├── kunde.md
│   └── rolle.md
├── features/
│   ├── kunden/
│   │   ├── verwalten.md   Kunden suchen, anlegen, bearbeiten, löschen
│   │   └── import.md
│   └── anmelden.md
└── routes.json            Zuordnungen ohne Makro
```

- Pfad konfigurierbar, Standard `.project/specs/`. `.project/` gehört immer zum Repo.
- **Die Art ergibt sich aus dem ersten Ordner:** `global/`, `domain/`, `features/`. Unterordner (`features/kunden/`) gruppieren nur, sie haben keine eigene Bedeutung.
- Dateien außerhalb dieser drei Ordner (außer `routes.json`) gehören nicht zur Struktur. Das Panel zeigt sie als Feature an, `specbridge:check` warnt.
- Die Dateien in `global/` und `domain/` sind Empfehlung, nicht Pflicht. Weitere sind erlaubt.
- Dateinamen: Kleinbuchstaben, Ziffern, `-`, `_`, Endung `.md`. Versteckte Dateien und Verzeichnisse (Name beginnt mit `.`) sind ausgeschlossen.

### Verweise

- Specs verweisen mit normalen Markdown-Links aufeinander, relativ zum Ort der Datei: `[Kunde](../../domain/kunde.md)`. Solche Links funktionieren auch auf GitHub.
- Eine Feature-Spec verlinkt die Domain-Objekte, mit denen sie arbeitet, im Abschnitt `## Daten`. Das Panel zeigt diese Objekte im Bereich „Domain“ ([Side-Panel](erweiterung/side-panel.md)).
- Links werden nur eine Stufe weit ausgewertet: vom Feature zur Domain. Weitere Verweise sind normale Links.
- `specbridge:check` meldet Links auf Specs, die es nicht gibt.

### Eine Quelle je Thema

- `global/technik.md` ist die Quelle für den Tech-Stack. Die `CLAUDE.md` des Projekts bindet sie per `@.project/specs/global/technik.md` ein, statt den Stack selbst zu führen.
- `global/begriffe.md` ersetzt `.project/doku/13_Glossar.md`; die Doku verweist darauf.
- Das **fachliche** Datenmodell steht in `domain/`. Technische Details (Spaltentypen, Indizes) stehen in den Migrationen bzw. der technischen Doku, die auf die Specs verweist.
- Den Umzug bestehender Inhalte erledigt die [Bestandsaufnahme](bestandsaufnahme.md).

## Vorlagen

### Feature-Spec

Jede neue Feature-Spec entsteht aus dieser Vorlage ([Spec anlegen](erweiterung/spec-anlegen.md)):

```markdown
# Kunden verwalten

| Route | Methoden | URI | Controller |
|---|---|---|---|
| `customers.index` | GET | `/kunden` | `CustomerController@index` |

## Zweck
Was soll die Funktion leisten, wer nutzt sie?

## Daten
- [Kunde](../../domain/kunde.md)

## Regeln
Fachliche Regeln und Validierungen, die für alle Teilfunktionen gelten.

## Aktionen

### Kunde löschen
<!-- spec-action: customers.delete -->

- Löschen nur nach Bestätigung.
- Gesperrt, solange offene Rechnungen bestehen.

## Akzeptanzkriterien
- Angenommen …, wenn …, dann …

## Offene Punkte
```

- Die Routen-Tabelle ist eine Momentaufnahme beim Anlegen. Maßgeblich für die Zuordnung ist allein das Makro oder die Zuordnungsdatei ([Routenzuordnung](package/routenzuordnung.md)).
- Optional `## Abläufe` (über mehrere Schritte oder Seiten) und `## Oberfläche` (nur Abweichungen von `global/`).
- Abschnitte dürfen ergänzt, umbenannt oder weggelassen werden. Pflicht ist nur die Überschrift erster Ebene.

### Domain-Spec

```markdown
# Kunde

## Felder
| Feld | Pflicht | Bedeutung und Regeln |
|---|---|---|
| Name | ja | … |

## Zustände
| Zustand | Bedeutung | Übergänge |
|---|---|---|

## Beziehungen
- gehört zu einem Mandanten, hat viele Projekte ([Projekt](projekt.md))

## Offene Punkte
```

Fachlich, nicht technisch: was die Daten bedeuten und welche Regeln gelten, keine Spaltentypen.

### Global-Spec

```markdown
# Bedienung

## Regeln
…

## Offene Punkte
```

## Aktionen

Eine Aktion ist eine Teilfunktion, die ein Bedienelement auslöst, auch wenn sie über eine eigene Route ohne View läuft (z. B. ein DELETE-Request, der zur Liste zurückleitet). Sie steht in der Feature-Spec, zu der sie fachlich gehört. Aktionen ohne eigene Logik (Hauptmenü, Sprachwahl) stehen in `global/` (z. B. `global/layout.md`).

- Jede Aktion steht in einem eigenen Abschnitt mit Überschrift (empfohlen: `###` unter `## Aktionen`).
- Direkt unter der Überschrift steht auf einer eigenen Zeile der Aktionsmarker:
  `<!-- spec-action: customers.delete -->`
- Der Marker gehört immer zur **nächsten vorausgehenden Überschrift**. Mehrere Marker in einem Abschnitt sind erlaubt, wenn der Abschnitt mehrere Aktionen beschreibt.
- Die ID bleibt stabil, auch wenn die Überschrift umbenannt wird.
- ID-Format: `A–Z a–z 0–9 _ . : -`, höchstens 128 Zeichen. Empfehlung: Routenname der Aktion, falls vorhanden (`customers.delete`), sonst `bereich.aktion`.
- Jede ID darf im ganzen Projekt nur einmal vorkommen. Eine Seite darf Aktionen aus mehreren Features enthalten; das Panel findet sie über die ID.
- Der Abschnitt beschreibt, was die Aktion können muss, nicht wo der Button sitzt. Das regelt `global/bedienung.md`, Abweichungen der Abschnitt `## Oberfläche`.
- Marker in Codeblöcken zählen nicht (dienen nur als Beispiel).

Im HTML der Anwendung verweist das Attribut `data-spec-action` auf die Aktion:

```html
<button data-spec-action="customers.delete">Kunde löschen</button>
```

```blade
<button @specAction('customers.delete')>Kunde löschen</button>
```

```vue
<BaseButton data-spec-action="customers.delete">Kunde löschen</BaseButton>
```

Die Blade-Direktive `@specAction` gibt das Attribut nur aus, wenn SpecBridge aktiv ist. Das reine Attribut ist auch in Produktion harmlos.

## Status-Marker

`<!-- spec-status: ungeprueft -->` oben in der Datei kennzeichnet eine Spec, die ein Agent aus dem Bestand erzeugt hat und die noch niemand geprüft hat ([Bestandsaufnahme](bestandsaufnahme.md)). Wer sie geprüft hat, entfernt den Marker.

## Darstellung

- Markdown nach GitHub-Standard: Überschriften, Listen, Tabellen, Codeblöcke, Links.
- Roh-HTML wird nicht dargestellt (Kommentare wie Aktionsmarker bleiben in der Datei, erscheinen aber nicht in der Anzeige).
- Links auf andere Specs (`[Kunde](../../domain/kunde.md)`) öffnen die verlinkte Spec im Side-Panel.

## Akzeptanzkriterien

- Angenommen eine Spec liegt unter `domain/kunde.md`, wenn das Package sie liest, dann ist ihre Art `domain`; unter `features/kunden/verwalten.md` ist sie `feature`, unter `global/layout.md` `global`.
- Angenommen eine Feature-Spec verlinkt im Abschnitt „Daten“ auf `domain/kunde.md`, wenn das Panel das Feature anzeigt, dann erscheint „Kunde“ im Bereich Domain.
- Angenommen eine Spec liegt unter `kunden/_modul.md` (alte Struktur), wenn `specbridge:check` läuft, dann warnt der Befehl, dass die Datei außerhalb von `global/`, `domain/` und `features/` liegt.
- Angenommen eine Feature-Spec verlinkt `../../domain/vertrag.md`, die es nicht gibt, wenn `specbridge:check` läuft, dann meldet der Befehl den kaputten Link mit Datei und Zeile.
- Angenommen eine Spec enthält unter „### Kunde löschen“ den Marker `customers.delete`, wenn die Überschrift in „### Kunden entfernen“ umbenannt wird, dann findet der Inspektionsmodus den Abschnitt weiterhin über die ID.
- Angenommen ein Marker steht in einem Codeblock, wenn die Spec ausgewertet wird, dann wird daraus keine Aktion.
- Angenommen dieselbe ID steht in zwei Specs, wenn `php artisan specbridge:check` läuft, dann meldet der Befehl beide Fundstellen als Fehler.
- Angenommen eine Spec enthält `<script>` oder einen `javascript:`-Link, wenn sie im Side-Panel angezeigt wird, dann wird nichts davon ausgeführt oder als Link dargestellt.
