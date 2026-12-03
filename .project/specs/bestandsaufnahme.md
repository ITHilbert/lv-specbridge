# Bestandsaufnahme

Bestehende Projekte (z. B. IST-Zeiten) haben noch keine Seiten-Specs. Ein Agent erstellt sie einmalig pro Projekt aus dem vorhandenen Code. Danach werden sie wie jede andere Spec gepflegt.

## Auftrag
<!-- spec-action: bestandsaufnahme.auftrag -->

- Ausgelöst durch einen Dashboard-Task im Projekt („Seiten-Specs – Bestandsaufnahme erstellen“), angelegt von Joerg oder auf seine Anweisung.
- Voraussetzung: `ithilbert/lv-specbridge` ist im Projekt installiert.

## Ablauf
<!-- spec-action: bestandsaufnahme.ablauf -->

1. `php artisan specbridge:routes --missing` listet alle Seiten ohne Spec: benannte GET-Routen mit HTML-Antwort, ohne API-, Asset- und Package-interne Routen. Je Route: Name, URI, Controller, View (soweit ermittelbar), Zuordnung.
2. Der Agent legt die Ebenen an ([Spec-Format](spec-format.md#ebenen)):
   - **Global:** `global/*.md` aus Layouts, Navigation, Policies/Rollen, Übersetzungen und den bestehenden Quellen. **Umzug:** `.project/doku/13_Glossar.md` → `global/begriffe.md`, Stack aus der `CLAUDE.md` → `global/technik.md`, fachlicher Teil von `.project/doku/05_Datenbankschema.md` → `global/datenmodell.md` und `<modul>/_daten.md`. Die alten Stellen verweisen danach auf die Specs, die `CLAUDE.md` bindet `@.project/specs/global/technik.md` ein.
   - **Module:** je Modul (`module/<modul>` im Code, sonst fachlich gruppiert) `_modul.md` und `_daten.md` aus Models, Migrationen, Enums, Policies und UseCases.
   - **Seiten:** Routen, die zu einer Seite gehören (z. B. `customers.index` und `customers.destroy`), ergeben **eine Seiten-Spec** im Modulordner.
3. Inhalt: das **Ist-Verhalten** laut Code (Controller, Views, Form-Requests, Policies, Vue-Komponenten) und vorhandenen Feature-Specs unter `.project/features/`. Nicht Belegbares landet unter „Offene Punkte“, nicht als Behauptung.
4. Jede Aktion der Seite (Buttons, Formulare, Lösch- und Speicher-Routen) bekommt einen Abschnitt mit Marker. Am Element im View ergänzt der Agent `data-spec-action` bzw. `@specAction`. Das ist reines Markup, die Logik bleibt unverändert.
5. Zuordnung: lokale Projekte per Makro `->spec()`, Routen aus Fremdpaketen und im Internet gehostete Projekte per `routes.json` ([Routenzuordnung](package/routenzuordnung.md)).
6. Jede so erzeugte Spec trägt oben den Marker `<!-- spec-status: ungeprueft -->`.
7. `php artisan specbridge:check` läuft ohne Fehler, die Testsuite bleibt grün.
8. Arbeit in Paketen: höchstens etwa 10 Seiten pro Task bzw. Commit, damit Joerg in Etappen prüfen kann. Weitere Pakete als Folge-Tasks.

## Prüfung durch Joerg
<!-- spec-action: bestandsaufnahme.pruefen -->

- Das Side-Panel zeigt bei Specs mit `spec-status: ungeprueft` ein Band: „Bestandsaufnahme – noch nicht geprüft“ und den Button **Als geprüft markieren**.
- „Als geprüft markieren“ entfernt den Marker. Das ist eine normale Änderung (Modus „Direkt“: speichern; Modus „Auftrag“: Auftrag mit dieser Änderung).
- `php artisan specbridge:check --ungeprueft` listet alle noch ungeprüften Specs.

## Akzeptanzkriterien

- Angenommen IST-Zeiten hat 25 Seiten ohne Spec, wenn `specbridge:routes --missing` läuft, dann listet der Befehl genau diese Seiten mit Name, URI und Controller.
- Angenommen das Projekt hat `.project/doku/13_Glossar.md`, wenn die Bestandsaufnahme abgeschlossen ist, dann stehen die Begriffe in `global/begriffe.md`, und die alte Datei verweist nur noch darauf.
- Angenommen das Projekt nutzt `ithilbert/module` mit dem Modul `rechnungen`, wenn die Bestandsaufnahme abgeschlossen ist, dann gibt es `rechnungen/_modul.md` und `rechnungen/_daten.md`, und die Seiten-Specs der Rechnungsseiten liegen in `rechnungen/`.
- Angenommen der Agent hat die Bestandsaufnahme abgeschlossen, wenn `specbridge:routes --missing` erneut läuft, dann ist die Liste leer, und `specbridge:check` meldet keine Fehler.
- Angenommen eine Spec wurde per Bestandsaufnahme erzeugt, wenn Joerg die Seite öffnet, dann zeigt das Panel „noch nicht geprüft“.
- Angenommen der Code einer Seite lässt eine Regel nicht erkennen, wenn der Agent die Spec schreibt, dann steht der Punkt unter „Offene Punkte“.
- Angenommen der Agent ergänzt `data-spec-action` in Views, wenn die Testsuite läuft, dann bleibt sie grün, und das gerenderte Verhalten der Seite ist unverändert.
