# Bestandsaufnahme

Bestehende Projekte (z. B. IST-Zeiten) haben noch keine Specs. Ein Agent erstellt sie einmalig pro Projekt aus dem vorhandenen Code. Danach werden sie wie jede andere Spec gepflegt.

## Auftrag
<!-- spec-action: bestandsaufnahme.auftrag -->

- Ausgelöst durch einen Dashboard-Task im Projekt („Specs – Bestandsaufnahme erstellen“), angelegt von Joerg oder auf seine Anweisung.
- Voraussetzung: `ithilbert/lv-specbridge` ist im Projekt installiert.

## Ablauf
<!-- spec-action: bestandsaufnahme.ablauf -->

1. `php artisan specbridge:routes --missing` listet alle Seiten ohne Spec: benannte GET-Routen mit HTML-Antwort, ohne API-, Asset- und Package-interne Routen. Je Route: Name, URI, Controller, View (soweit ermittelbar), Zuordnung.
2. Der Agent legt die drei Arten an ([Spec-Format](spec-format.md#spec-arten)):
   - **Global:** `global/*.md` aus Layouts, Navigation, wiederkehrenden Bedienmustern, Übersetzungen und den bestehenden Quellen. Nur Konventionen ohne eigene Logik. **Umzug:** `.project/doku/13_Glossar.md` → `global/begriffe.md`, Stack aus der `CLAUDE.md` → `global/technik.md`. Die alten Stellen verweisen danach auf die Specs, die `CLAUDE.md` bindet `@.project/specs/global/technik.md` ein.
   - **Domain:** je Geschäftsobjekt `domain/<objekt>.md` aus Models, Migrationen und Enums, dazu `domain/uebersicht.md`. **Umzug:** fachlicher Teil von `.project/doku/05_Datenbankschema.md`.
   - **Features:** je fachlicher Funktion eine Feature-Spec unter `features/<bereich>/`, abgeleitet aus UseCases, Controllern, Form-Requests und Policies; Bereich = Modul im Code (`module/<modul>`), sonst fachlich gruppiert. Alle Routen einer Funktion (z. B. `customers.index`, `customers.edit`, `customers.destroy`) werden derselben Feature-Spec zugeordnet. Querschnittsfunktionen wie Anmeldung oder Rechteprüfung sind ebenfalls Features.
3. Inhalt: das **Ist-Verhalten** laut Code (UseCases, Controller, Form-Requests, Policies, Views, Vue-Komponenten) und den bisherigen Auftrags-Specs unter `.project/features/`, die dabei als Quelle dienen. Oberflächen-Details nur, wenn sie von `global/` abweichen. Nicht Belegbares landet unter „Offene Punkte“, nicht als Behauptung.
4. Jede Aktion (Buttons, Formulare, Lösch- und Speicher-Routen) bekommt einen Abschnitt mit Marker in ihrer Feature-Spec. Am Element im View ergänzt der Agent `data-spec-action` bzw. `@specAction`. Das ist reines Markup, die Logik bleibt unverändert.
5. Zuordnung: lokale Projekte per Makro `->spec()`, Routen aus Fremdpaketen und im Internet gehostete Projekte per `routes.json` ([Routenzuordnung](package/routenzuordnung.md)).
6. Jede so erzeugte Spec trägt oben den Marker `<!-- spec-status: ungeprueft -->`.
7. `php artisan specbridge:check` läuft ohne Fehler, die Testsuite bleibt grün.
8. Arbeit in Paketen: zuerst Global und Domain, danach höchstens etwa 5 Features pro Task bzw. Commit, damit Joerg in Etappen prüfen kann. Weitere Pakete als Folge-Tasks.

## Prüfung durch Joerg
<!-- spec-action: bestandsaufnahme.pruefen -->

- Das Side-Panel zeigt bei Specs mit `spec-status: ungeprueft` ein Band: „Bestandsaufnahme – noch nicht geprüft“ und den Button **Als geprüft markieren**.
- „Als geprüft markieren“ entfernt den Marker. Das ist eine normale Änderung (Modus „Direkt“: speichern; Modus „Auftrag“: Auftrag mit dieser Änderung).
- `php artisan specbridge:check --ungeprueft` listet alle noch ungeprüften Specs.

## Akzeptanzkriterien

- Angenommen IST-Zeiten hat 25 Seiten ohne Spec, wenn `specbridge:routes --missing` läuft, dann listet der Befehl genau diese Seiten mit Name, URI und Controller.
- Angenommen das Projekt hat `.project/doku/13_Glossar.md`, wenn die Bestandsaufnahme abgeschlossen ist, dann stehen die Begriffe in `global/begriffe.md`, und die alte Datei verweist nur noch darauf.
- Angenommen das Projekt nutzt `ithilbert/module` mit dem Modul `rechnungen` und dem Model `Rechnung`, wenn die Bestandsaufnahme abgeschlossen ist, dann gibt es `domain/rechnung.md`, die Feature-Specs liegen unter `features/rechnungen/`, und alle Rechnungsseiten sind einer davon zugeordnet.
- Angenommen der Agent hat die Bestandsaufnahme abgeschlossen, wenn `specbridge:routes --missing` erneut läuft, dann ist die Liste leer, und `specbridge:check` meldet keine Fehler.
- Angenommen eine Spec wurde per Bestandsaufnahme erzeugt, wenn Joerg die Seite öffnet, dann zeigt das Panel „noch nicht geprüft“.
- Angenommen der Code einer Seite lässt eine Regel nicht erkennen, wenn der Agent die Spec schreibt, dann steht der Punkt unter „Offene Punkte“.
- Angenommen der Agent ergänzt `data-spec-action` in Views, wenn die Testsuite läuft, dann bleibt sie grün, und das gerenderte Verhalten der Seite ist unverändert.
