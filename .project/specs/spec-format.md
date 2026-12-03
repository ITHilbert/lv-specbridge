# Spec-Format

Regeln für den Aufbau jeder Spec-Datei, die SpecBridge verwaltet. Die [KI-Regel](ki-regel.md) verweist auf diese Datei.

## Ebenen

Specs beschreiben den **aktuellen Soll-Zustand** der Anwendung, wie ein Bauplan. Sie sind in vier Ebenen geordnet:

| Ebene | Datei | Beschreibt |
|---|---|---|
| Global | `global/*.md` | was für die ganze App gilt |
| Modul | `<modul>/_modul.md`, `<modul>/_daten.md` | Fachbereich: Zweck, Begriffe, Regeln, Abläufe, Datenmodell, gemeinsam für alle Seiten des Moduls |
| Seite | `<modul>/<seite>.md` | was eine Seite zeigt und wie man sie bedient |
| Aktion | Abschnitt mit Marker in einer Seiten-, Modul- oder Global-Spec | eine Teilfunktion, z. B. „Kunde löschen“ |

Eine untere Ebene wiederholt nichts von oben, sondern verweist darauf. Gilt etwas auf einer Seite anders als im Modul oder global, steht die Abweichung ausdrücklich in der Seiten-Spec.

**Feature-Specs** (`.project/features/<feature>/spec.md`) sind keine Ebene, sondern Änderungsvorhaben („Umbauantrag“). Sie bleiben im Ablauf der Agents. Wer ein Feature abschließt, führt die betroffenen Global-, Modul- und Seiten-Specs nach; maßgeblich ist danach der Bauplan, nicht die Feature-Spec. Ein [Änderungsauftrag](erweiterung/auftraege.md) aus dem Panel setzt direkt am Bauplan an.

## Ablage

```
.project/specs/
├── global/
│   ├── layout.md          Layout, Navigation, Kopf, Fuß
│   ├── bedienung.md       Bedienregeln (Löschen, Meldungen, Formulare, Tabellen)
│   ├── rollen.md          Rollen und Rechte, Anmeldung, Mandanten
│   ├── begriffe.md        Glossar
│   ├── sprache.md         Sprache, Ton, Übersetzungen
│   ├── technik.md         Tech-Stack und Architektur
│   └── datenmodell.md     Übersicht aller Module und ihrer Beziehungen
├── kunden/                Modul, Name wie module/<modul> im Code
│   ├── _modul.md          Modul-Spec
│   ├── _daten.md          Datenmodell des Moduls
│   ├── liste.md           Seiten-Spec
│   └── bearbeiten.md      Seiten-Spec
├── startseite.md          Seite ohne Modul
└── routes.json            Zuordnungen ohne Makro
```

- Pfad konfigurierbar, Standard `.project/specs/`. `.project/` gehört immer zum Repo.
- **Modul = erster Ordner** unter `.project/specs/` (außer `global`). Eine Seiten-Spec unter `kunden/` gehört zum Modul `kunden`; tiefere Unterordner bleiben im selben Modul. Seiten-Specs direkt unter `.project/specs/` haben kein Modul.
- Dateien mit führendem `_` sind Modul-Ebene (`_modul.md`, `_daten.md`), alle anderen `.md` in einem Modulordner sind Seiten-Specs. Weitere `_*.md` sind erlaubt (z. B. `_ablaeufe.md`) und zählen zur Modul-Ebene.
- Die globalen Dateien sind Empfehlung, nicht Pflicht. Weitere `global/*.md` sind erlaubt.
- Dateinamen: Kleinbuchstaben, Ziffern, `-`, `_`, Endung `.md`. Versteckte Dateien und Verzeichnisse (Name beginnt mit `.`) sind ausgeschlossen.

### Eine Quelle je Thema

- `global/technik.md` ist die Quelle für den Tech-Stack. Die `CLAUDE.md` des Projekts bindet sie per `@.project/specs/global/technik.md` ein, statt den Stack selbst zu führen.
- `global/begriffe.md` ersetzt `.project/doku/13_Glossar.md`; die Doku verweist darauf.
- Das **fachliche** Datenmodell steht in `_daten.md` und `global/datenmodell.md`. Technische Details (Spaltentypen, Indizes) stehen in den Migrationen bzw. der technischen Doku, die auf die Specs verweist.
- Den Umzug bestehender Inhalte erledigt die [Bestandsaufnahme](bestandsaufnahme.md).

## Vorlagen

### Seiten-Spec

Jede neue Seiten-Spec entsteht aus dieser Vorlage ([Spec anlegen](erweiterung/spec-anlegen.md)):

```markdown
# Kunden bearbeiten

| Route | Methoden | URI | Controller |
|---|---|---|---|
| `customers.edit` | GET | `/kunden/{id}/bearbeiten` | `CustomerController@edit` |

## Zweck
Wozu dient die Seite, wer nutzt sie?

## Verhalten
Was zeigt die Seite, wie läuft die Bedienung ab?

## Felder und Inhalte
Welche Felder aus [_daten.md](_daten.md) die Seite zeigt oder bearbeitet, und was hier abweicht.

## Aktionen

### Kunde speichern
<!-- spec-action: customers.update -->

- …

## Akzeptanzkriterien
- Angenommen …, wenn …, dann …

## Offene Punkte
```

- Die Routen-Tabelle ist eine Momentaufnahme beim Anlegen. Maßgeblich für die Zuordnung ist allein das Makro oder die Zuordnungsdatei ([Routenzuordnung](package/routenzuordnung.md)).
- Abschnitte dürfen ergänzt, umbenannt oder weggelassen werden. Pflicht ist nur die Überschrift erster Ebene.

### Modul-Spec (`_modul.md`)

```markdown
# Kunden

## Zweck
Wozu dient das Modul, wer nutzt es?

## Begriffe
Fachbegriffe des Moduls (ergänzend zu [global/begriffe.md](../global/begriffe.md)).

## Regeln
Fachliche Regeln, die für alle Seiten des Moduls gelten.

## Abläufe
Abläufe über mehrere Seiten (z. B. anlegen → prüfen → freigeben).

## Seiten
- [Kundenliste](liste.md)
- [Kunde bearbeiten](bearbeiten.md)

## Akzeptanzkriterien

## Offene Punkte
```

### Datenmodell (`_daten.md`)

```markdown
# Kunden – Daten

## Kunde
| Feld | Pflicht | Bedeutung und Regeln |
|---|---|---|
| Name | ja | … |

### Zustände
| Zustand | Bedeutung | Übergänge |
|---|---|---|

### Beziehungen
- gehört zu einem Mandanten, hat viele Projekte ([Projekte](../projekte/_daten.md))
```

Fachlich, nicht technisch: Was die Daten bedeuten und welche Regeln gelten, keine Spaltentypen.

## Aktionen

Eine Aktion ist eine Teilfunktion einer Seite, eines Moduls oder der ganzen App (z. B. Hauptmenü in `global/layout.md`), auch wenn sie über eine eigene Route ohne View läuft (z. B. ein DELETE-Request, der zur Liste zurückleitet).

- Jede Aktion steht in einem eigenen Abschnitt mit Überschrift (empfohlen: `###` unter `## Aktionen`).
- Direkt unter der Überschrift steht auf einer eigenen Zeile der Aktionsmarker:
  `<!-- spec-action: customers.delete -->`
- Der Marker gehört immer zur **nächsten vorausgehenden Überschrift**. Mehrere Marker in einem Abschnitt sind erlaubt, wenn der Abschnitt mehrere Aktionen beschreibt.
- Die ID bleibt stabil, auch wenn die Überschrift umbenannt wird.
- ID-Format: `A–Z a–z 0–9 _ . : -`, höchstens 128 Zeichen. Empfehlung: Routenname der Aktion, falls vorhanden (`customers.delete`), sonst `bereich.aktion`.
- Jede ID darf im ganzen Projekt nur einmal vorkommen. Eine Aktion darf in einer anderen Spec dokumentiert sein als die Seite, auf der ihr Button liegt.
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
- Links auf andere Specs (`[siehe](../kunden/liste.md)`) öffnen die verlinkte Spec im Side-Panel.

## Akzeptanzkriterien

- Angenommen eine Spec enthält unter „### Kunde löschen“ den Marker `customers.delete`, wenn die Überschrift in „### Kunden entfernen“ umbenannt wird, dann findet der Inspektionsmodus den Abschnitt weiterhin über die ID.
- Angenommen ein Marker steht in einem Codeblock, wenn die Spec ausgewertet wird, dann wird daraus keine Aktion.
- Angenommen dieselbe ID steht in zwei Specs, wenn `php artisan specbridge:check` läuft, dann meldet der Befehl beide Fundstellen als Fehler.
- Angenommen eine Spec enthält `<script>` oder einen `javascript:`-Link, wenn sie im Side-Panel angezeigt wird, dann wird nichts davon ausgeführt oder als Link dargestellt.
