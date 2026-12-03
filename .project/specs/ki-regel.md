# Spec-Regel für KI-Agenten

Eine globale core-Rule bringt allen KI-Agenten das Spec-Format bei. Sie wird im Wiki gepflegt, wie die übrigen core-Regeln.

## Ablage
<!-- spec-action: ki-regel.ablage -->

- Name: `core-specs` (Rule, global für alle Projekte).
- Quelle: Wiki, von dort in die Projekte verteilt wie die anderen core-Regeln.
- Sie gilt für Projekte mit `.project/specs/` bzw. installiertem `ithilbert/lv-specbridge`.
- Folgeänderungen an bestehenden Skills und Regeln: `core-projekt-dokumentation` (Glossar und fachliches Datenmodell liegen jetzt in den Specs, Doku verweist), Projektvorlage der `CLAUDE.md` (Stack per `@.project/specs/global/technik.md`), Rules/Skills, die „Stack in CLAUDE.md“ nennen.

## Inhalt
<!-- spec-action: ki-regel.inhalt -->

Die Rule hält sich an das kurze Format der übrigen Regeln (Bedingung → Handlung) und verweist für Details auf [spec-format.md](spec-format.md). Sie legt fest:

1. **Specs zuerst lesen, von oben nach unten:** Vor jeder Änderung liest der Agent die betroffenen Global-Specs, die Modul-Spec (`_modul.md`, `_daten.md`) und die Seiten-Spec. Welche Seiten-Spec zu einer Route gehört, verrät das Makro `->spec()` oder `.project/specs/routes.json`.
2. **Spec ist maßgeblich:** Widerspricht der Code der Spec, gilt die Spec. Ist die Spec unklar oder unvollständig, fragt der Agent, statt zu raten.
3. **Spec mitpflegen:** Ändert sich Verhalten mit Zustimmung des Entwicklers, passt der Agent die Spec im selben Arbeitsschritt an, auf der richtigen Ebene: was für alle Seiten eines Moduls gilt, in `_modul.md`; Daten in `_daten.md`; App-weites unter `global/`. Nichts doppelt.
3a. **Feature abschließen:** Feature-Specs (`.project/features/…`) sind Änderungsvorhaben. Wer ein Feature abschließt, führt die betroffenen Global-, Modul- und Seiten-Specs nach; danach gelten diese.
4. **Format einhalten:** Gliederung, Aktionsabschnitte mit Marker, Akzeptanzkriterien „Angenommen …, wenn …, dann …“.
5. **Aktions-IDs sind stabil:** nie umbenennen oder löschen, solange `data-spec-action`-Attribute oder andere Specs darauf verweisen; eine ID nur einmal pro Projekt.
6. **Zuordnen:** Neue Seite → Spec anlegen und zuordnen (lokale Projekte: Makro, im Internet gehostete Projekte: `routes.json`). Neue Aktion → Abschnitt mit Marker in der Spec und `data-spec-action` bzw. `@specAction` am Element.
7. **Prüfen:** Nach Änderungen an Routen, Specs oder Aktionen `php artisan specbridge:check` ausführen, Fehler beheben.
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

Anforderung an `~/projekte/Agents/claude/graph/ablauf.yaml` (eigenes Projekt, eigener Task):

- Neue Art `spec_anpassung: [spec, plan, umsetzung, tests, doku, nachziehen, merge]`.
- Neuer Knoten **`spec`** vor `plan`: liest den Auftrag (`spec-aenderung-show-tool`), übernimmt die Spec-Änderung nach den Schritten 2 und 3 oben und committet sie im Task-Branch. Widersprechen sich Fassungen, endet der Lauf mit einer Frage im Task-Chat. Ergibt der Auftrag keine Änderung am Verhalten (nur Formulierung), endet der Ablauf nach `spec` mit `nachziehen, merge`.
- `plan` arbeitet mit dem Diff der Spec als Anforderung. Die Akzeptanzkriterien der geänderten Abschnitte sind die Kriterien des Tasks.
- `spec_anpassung` steht in `nachweis` (je Kriterium ein Nachweis vor „erledigt“) und in `volle_suite`.
- Im Modus `moderator` hält der Lauf wie bei `feature` zur Freigabe des Plans.

## Akzeptanzkriterien

- Angenommen ein Agent soll das Löschen von Kunden ändern, wenn er beginnt, dann liest er `global/bedienung.md`, `kunden/_modul.md`, `kunden/_daten.md` und den Abschnitt mit `customers.delete`.
- Angenommen ein Feature führt den Zustand „archiviert“ für Kunden ein, wenn der Agent es abschließt, dann steht der Zustand in `kunden/_daten.md` und nicht nur in der Feature-Spec.
- Angenommen ein Agent legt eine neue Seite an, wenn er fertig ist, dann existiert ihre Spec, sie ist zugeordnet, und `specbridge:check` meldet keine Fehler.
- Angenommen ein Änderungsauftrag beruht auf einer älteren Fassung, und auf `main` wurde inzwischen ein anderer Abschnitt geändert, wenn der Agent ihn abarbeitet, dann enthält die Spec danach beide Änderungen.
- Angenommen ein Task vom Typ `spec_anpassung` steht auf `freigabe`, wenn automode ihn claimt, dann läuft zuerst der Knoten `spec`, und die übernommene Spec ist im Branch committet, bevor `plan` beginnt.
- Angenommen ein Änderungsauftrag widerspricht einer Änderung auf `main` im selben Abschnitt, wenn der Agent ihn abarbeitet, dann fragt er im Task-Chat und setzt nichts um.
- Angenommen eine Spec ist bei einem Punkt unklar, wenn der Agent auf diese Stelle trifft, dann fragt er nach, statt eine Annahme zu treffen.
