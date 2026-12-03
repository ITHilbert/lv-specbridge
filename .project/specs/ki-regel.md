# Spec-Regel für KI-Agenten

Eine globale core-Rule bringt allen KI-Agenten das Spec-Format bei. Sie wird im Wiki gepflegt, wie die übrigen core-Regeln.

## Ablage
<!-- spec-action: ki-regel.ablage -->

- Name: `core-specs` (Rule, global für alle Projekte).
- Quelle: Wiki, von dort in die Projekte verteilt wie die anderen core-Regeln.
- Sie gilt für Projekte mit `.project/specs/` bzw. installiertem `ithilbert/lv-specbridge`.
- Folgeänderungen an bestehenden Skills und Regeln: `core-projekt-dokumentation` (Glossar und fachliches Datenmodell liegen jetzt in den Specs, Doku verweist), Projektvorlage der `CLAUDE.md` (Stack per `@.project/specs/global/technik.md`), Rules/Skills, die „Stack in CLAUDE.md“ nennen, und die Skills `neues-feature` und `bugfix` (siehe [Ablauf im Graph](#ablauf-im-graph)).

## Inhalt
<!-- spec-action: ki-regel.inhalt -->

Die Rule hält sich an das kurze Format der übrigen Regeln (Bedingung → Handlung) und verweist für Details auf [spec-format.md](spec-format.md). Sie legt fest:

1. **Specs zuerst lesen:** Vor jeder Änderung liest der Agent die betroffene Feature-Spec, die darin unter „Daten“ verlinkten Domain-Specs und die Global-Specs, die das Thema berühren (mindestens `global/bedienung.md` bei Oberflächen). Welche Feature-Spec zu einer Route gehört, verrät das Makro `->spec()` oder `.project/specs/routes.json`; zu einem Bedienelement die Aktions-ID.
2. **Spec ist maßgeblich:** Widerspricht der Code der Spec, gilt die Spec. Ist die Spec unklar oder unvollständig, fragt der Agent, statt zu raten.
3. **Spec mitpflegen, an der richtigen Stelle, nichts doppelt:**
   - Was eine Funktion können muss, Regeln, Validierungen, Akzeptanzkriterien → Feature-Spec.
   - Felder, Zustände, Beziehungen eines Geschäftsobjekts → `domain/`.
   - Konventionen für die ganze App (Anordnung von Buttons, Meldungen, Sprache, Stack) → `global/`. Nur Konventionen ohne eigene Logik; Anmeldung oder Rechteprüfung sind Features.
   - Faustregel: Gilt die Aussage auch per API oder MCP, gehört sie ins Feature. Weicht eine einzelne Seite von `global/` ab, steht nur die Abweichung im Abschnitt `## Oberfläche` des Features.
4. **Format einhalten:** Gliederung der Vorlagen, Aktionsabschnitte mit Marker, Akzeptanzkriterien „Angenommen …, wenn …, dann …“.
5. **Aktions-IDs sind stabil:** nie umbenennen oder löschen, solange `data-spec-action`-Attribute oder andere Specs darauf verweisen; eine ID nur einmal pro Projekt.
6. **Zuordnen:** Neue Seite → der passenden Feature-Spec zuordnen, neue Feature-Spec nur für eine neue fachliche Funktion (lokale Projekte: Makro, im Internet gehostete Projekte: `routes.json`). Neue Aktion → Abschnitt mit Marker im Feature und `data-spec-action` bzw. `@specAction` am Element. Steht in einer Spec „Offen: Attribut … ergänzen“, setzt der Agent das Attribut und entfernt die Zeile.
7. **Prüfen:** Nach Änderungen an Routen, Specs oder Aktionen `php artisan specbridge:check` ausführen, Fehler und Warnungen beheben.
8. **Änderungsaufträge abarbeiten** (siehe unten). **Bestandsaufnahme** nach [bestandsaufnahme.md](bestandsaufnahme.md); ungeprüfte Specs (`spec-status: ungeprueft`) sind Hinweise, nicht Wahrheit: Bei Widerspruch zum Code fragt der Agent.
9. **Nicht anfassen:** keine Aktionsmarker in Codeblöcke verschieben, keine HTML-Inhalte in Specs, die Routen-Tabelle nur bei echten Änderungen anpassen.

## Änderungsauftrag abarbeiten
<!-- spec-action: ki-regel.auftrag -->

Spec-Änderungen aus dem Browser kommen als Dashboard-Task vom Typ `spec_anpassung` ([Änderungsaufträge](erweiterung/auftraege.md), [Dashboard-Erweiterung](dashboard-erweiterung.md)). Der Agent:

1. liest den Auftrag mit `spec-aenderung-show-tool` (Basis, neue Fassung, Diff, Notiz, Aktionen, Zuordnung),
2. vergleicht die Spec auf `main` mit der Basis:
   - gleich: neue Fassung übernehmen,
   - verschieden: Fassungen zusammenführen (3-Wege, z. B. `git merge-file`); widersprechen sich Änderungen, fragt er im Task-Chat, statt zu entscheiden,
3. übernimmt eine mitgeschickte Zuordnung in `.project/specs/routes.json` bzw. legt eine neue Spec-Datei an,
4. setzt die geänderten Anforderungen im Code um, Spec und Code im selben Branch, Commits mit `#<Task-ID>`,
5. prüft die Akzeptanzkriterien der geänderten Abschnitte und führt `specbridge:check` aus,
6. schließt den Task nach dem normalen Ablauf ab (Merge, Status).

Die neue Fassung ist Joergs Wunsch, aber kein Freibrief: Ist sie unklar oder widerspricht sie anderen Specs, fragt der Agent.

## Ablauf im Graph
<!-- spec-action: ki-regel.graph -->

Anforderung an `~/projekte/Agents/claude/graph/ablauf.yaml` (eigenes Projekt, eigener Task).

**Grundsatz: Ein Arbeitsauftrag ändert den Bauplan, er hat keine eigene Spec.** In Projekten mit `.project/specs/` gilt für jeden Task, der Verhalten ändert (`feature`, `bugfix`, `spec_anpassung`):

- Der Knoten, der heute `.project/features/<slug>/spec.md` schreibt, schreibt stattdessen die Änderung direkt in die betroffenen Feature-, Domain- oder Global-Specs und committet sie im Task-Branch als ersten Commit. Der Diff dieses Commits ist die Anforderung des Tasks.
- Akzeptanzkriterien des Tasks sind die neuen oder geänderten Akzeptanzkriterien im Diff. Ein Bugfix verweist auf das verletzte Kriterium der Feature-Spec; fehlt es, ergänzt er es.
- Was nur den Auftrag betrifft (Nicht-Ziele, Entscheidungsspielraum, Randfälle, die keine dauerhafte Regel sind), steht in der Task-Beschreibung bzw. im Task-Chat, nicht in einer Datei.
- `plan.md` und `pruefung.md` bleiben Arbeitsnotizen des Agents unter `.project/features/<slug>/`; der Ordner enthält keine `spec.md` mehr. Ob der Ordner einen anderen Namen bekommt, um Verwechslung mit `.project/specs/features/` zu vermeiden, entscheidet der Graph-Task.
- Freigabe im Modus `moderator`: Joerg gibt den Spec-Diff frei statt einer Auftrags-Spec.
- Projekte ohne `.project/specs/` arbeiten wie bisher.

Zusätzlich für `spec_anpassung`:

- Neue Art `spec_anpassung: [spec, plan, umsetzung, tests, doku, nachziehen, merge]`.
- Neuer Knoten **`spec`** vor `plan`: liest den Auftrag (`spec-aenderung-show-tool`), übernimmt die Spec-Änderung nach den Schritten 2 und 3 oben und committet sie im Task-Branch. Widersprechen sich Fassungen, endet der Lauf mit einer Frage im Task-Chat. Ergibt der Auftrag keine Änderung am Verhalten (nur Formulierung), endet der Ablauf nach `spec` mit `nachziehen, merge`.
- `plan` arbeitet mit dem Diff der Spec als Anforderung.
- `spec_anpassung` steht in `nachweis` (je Kriterium ein Nachweis vor „erledigt“) und in `volle_suite`.
- Im Modus `moderator` hält der Lauf wie bei `feature` zur Freigabe des Plans.

## Akzeptanzkriterien

- Angenommen ein Agent soll das Löschen von Kunden ändern, wenn er beginnt, dann liest er `features/kunden/verwalten.md` (Abschnitt mit `customers.delete`), die dort verlinkte `domain/kunde.md` und `global/bedienung.md`.
- Angenommen eine Änderung führt den Zustand „archiviert“ für Kunden ein, wenn der Agent sie abschließt, dann steht der Zustand in `domain/kunde.md`, und die Regel, wer archivieren darf, im Feature.
- Angenommen der Löschen-Button soll auf einer einzigen Seite oben statt unten stehen, wenn der Agent das festhält, dann steht es im Abschnitt `## Oberfläche` des Features, und `global/bedienung.md` bleibt unverändert.
- Angenommen ein Task vom Typ `feature` in einem Projekt mit `.project/specs/`, wenn der Agent ihn beginnt, dann ist der erste Commit im Branch eine Änderung an `.project/specs/`, und unter `.project/features/<slug>/` entsteht keine `spec.md`.
- Angenommen ein Bugfix verletzt ein vorhandenes Akzeptanzkriterium, wenn der Agent ihn abschließt, dann nennt die Prüfung dieses Kriterium aus der Feature-Spec.
- Angenommen ein Agent legt eine neue Seite an, wenn er fertig ist, dann ist sie einer Feature-Spec zugeordnet, und `specbridge:check` meldet keine Fehler.
- Angenommen ein Änderungsauftrag beruht auf einer älteren Fassung, und auf `main` wurde inzwischen ein anderer Abschnitt geändert, wenn der Agent ihn abarbeitet, dann enthält die Spec danach beide Änderungen.
- Angenommen ein Task vom Typ `spec_anpassung` steht auf `freigabe`, wenn automode ihn claimt, dann läuft zuerst der Knoten `spec`, und die übernommene Spec ist im Branch committet, bevor `plan` beginnt.
- Angenommen ein Änderungsauftrag widerspricht einer Änderung auf `main` im selben Abschnitt, wenn der Agent ihn abarbeitet, dann fragt er im Task-Chat und setzt nichts um.
- Angenommen eine Spec ist bei einem Punkt unklar, wenn der Agent auf diese Stelle trifft, dann fragt er nach, statt eine Annahme zu treffen.
