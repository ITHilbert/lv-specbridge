# Dashboard-Erweiterung: Spec-Änderungsaufträge

Anforderung an das Agent-Dashboard (`dashboard.lan`, Projekt `~/projekte/it-hilbert/dashboard`, Modul `agentdashboard`). Umgesetzt wird sie im Dashboard-Projekt, ausgelöst durch einen Task dort. Diese Datei ist die Vorlage für dessen Beschreibung und Akzeptanzkriterien.

## Ausgangslage im Dashboard

- Tasks haben eine Beschreibung von höchstens 5000 Zeichen; eine ganze Spec passt nicht hinein.
- Tokens gelten für alle Projekte (ADR 0099), ein Token in der Erweiterung genügt.
- Projekte kennen ihr Repo (`github_repo`) und verknüpfen Commits per `#<Task-ID>` (ADR 0095).
- Vorbedingungen (`depends_on_task_ids`), Anhänge, Projekt-Ereigniskanal und MCP-Werkzeuge sind vorhanden.
- Von Agents angelegte Tasks werden umgesetzt, wenn die Beschreibung mit „Auftrag Joerg, <Datum>:“ beginnt (Skill `agent-dashboard`).
- Der Task-Typ (`TaskTyp`) steuert den Ablauf der Agents: `art` in `~/projekte/Agents/claude/graph/ablauf.yaml` ordnet jedem Typ seine Knoten zu.

## Neuer Task-Typ „Spec-Anpassung“
<!-- spec-action: dashboard.spec-anpassung.typ -->

- `TaskTyp::SpecAnpassung`, Wert `spec_anpassung`, Bezeichnung „Spec-Anpassung“, Kurzbeschreibung „Änderung an einer Spec aus SpecBridge – Spec übernehmen und umsetzen“.
- Ein Task dieses Typs hat immer genau einen Änderungsauftrag (Abschnitt unten). Der Agent braucht nur die Task-ID: `spec-aenderung-show-tool {task_id}` liefert, was sich geändert hat.
- Angelegt wird der Typ nur über den Endpunkt für Änderungsaufträge. In Formularen und bei `task-update-type-tool` ist er nicht wählbar, weil ohne Auftrag nichts zu übernehmen wäre. Umgekehrt darf ein Agent einen Spec-Anpassungs-Task auf einen anderen Typ umstellen (z. B. `frage`); der Auftrag bleibt am Task.
- Filter und Listen (`task-list-tool`, Web) kennen den Typ wie jeden anderen.

## Änderungsauftrag speichern
<!-- spec-action: dashboard.spec-aenderung.einreichen -->

Neuer Endpunkt (REST, `auth:sanctum`): `POST /api/v1/agent-dashboard/projects/{projectId}/spec-aenderungen`

| Feld | Pflicht | Regeln |
|---|---|---|
| `spec_pfad` | ja | relativer Spec-Pfad wie in SpecBridge (`.md`, kein `..`) |
| `basis_inhalt` | ja | Fassung, auf der die Änderung beruht; leer bei neuer Spec |
| `basis_etag` | ja | SHA-256 von `basis_inhalt` |
| `neuer_inhalt` | ja | vollständige neue Fassung, höchstens 1 MB |
| `notiz` | nein | Freitext, höchstens 5000 Zeichen |
| `aktionen` | nein | betroffene Aktions-IDs |
| `seiten_url`, `route` | nein | Herkunft |
| `zuordnung` | nein | Eintrag für `.project/specs/routes.json` (`route` → `spec_pfad`) |
| `weiter_auf_task_id` | nein | offener Auftrag, auf dem weitergearbeitet wurde |

Verhalten:

1. Gibt es für Projekt und Spec-Pfad einen offenen Auftrag, der **noch nicht geclaimt** ist (`entwurf`, `nachfragen`, `wartet`, `freigabe`), und beruht die Einreichung auf ihm (`weiter_auf_task_id`), wird er **ergänzt**: neue Fassung ersetzt die alte, die Basis bleibt, die Notiz wird angehängt, der Diff neu berechnet, Protokolleintrag „Spec-Änderung ergänzt“.
2. Ist der passende Auftrag schon geclaimt oder übergeben (`in_bearbeitung`, `uebergeben`), entsteht ein **neuer Task**, der ihn als Vorbedingung hat (`wartet`).
3. Sonst entsteht ein **neuer Task**:
   - Titel: `Spec <Titel der Spec> – Änderung umsetzen` (Bereich/Objekt – Aktion),
   - Beschreibung: beginnt mit „Auftrag Joerg, <Datum>: Spec-Änderung aus SpecBridge.“, danach Spec-Pfad, Seite, Route, Notiz, betroffene Aktionen, geänderte Akzeptanzkriterien und der Diff; ist er zu lang, wird er gekürzt mit Verweis auf das MCP-Werkzeug,
   - Typ `spec_anpassung`, Status `freigabe`, Priorität Standard,
   - Ersteller: der Mensch, dem der Token gehört.
4. Antwort: Task-ID, Status, ergänzt oder neu, Link `https://dashboard.lan/tasks/tasks/{id}`.

Die Fassungen werden in einer eigenen Tabelle gespeichert, nicht in der Beschreibung und nicht als Anhang, damit sie strukturiert abfragbar sind.

## Offene Aufträge abfragen
<!-- spec-action: dashboard.spec-aenderung.abfragen -->

`GET /api/v1/agent-dashboard/projects/{projectId}/spec-aenderungen?spec_pfad=…&offen=1`

Liefert je Auftrag: Task-ID, Status, Spec-Pfad, Basis-ETag, ETag der neuen Fassung, Notiz, Aktionen, eingereicht am, zuletzt ergänzt am; mit `mit_inhalt=1` zusätzlich beide Fassungen und den Diff. Ohne `spec_pfad` alle Aufträge des Projekts.

## Werkzeug für Agents
<!-- spec-action: dashboard.spec-aenderung.agent -->

- MCP: `spec-aenderung-show-tool` `{task_id}` liefert Spec-Pfad, Basis, neue Fassung, Diff, Notiz, Aktionen, Zuordnung. REST: `GET /tasks/{task}/spec-aenderung`.
- `task-show-tool` nennt bei Tasks vom Typ `spec_anpassung` zusätzlich Spec-Pfad, betroffene Aktionen und den gekürzten Diff, sodass der Agent schon beim ersten Lesen sieht, worum es geht.
- In der Web-Ansicht des Tasks steht ein Abschnitt „Spec-Änderung“ mit Diff-Ansicht und den Buttons „Neue Fassung kopieren“ und „Basis kopieren“.

## Akzeptanzkriterien

- Angenommen ein Mensch legt im Web einen Task an, wenn er den Typ wählt, dann ist „Spec-Anpassung“ nicht in der Auswahl.
- Angenommen Projekt 6 hat keinen offenen Auftrag für `features/kunden/verwalten.md`, wenn ein Änderungsauftrag eingereicht wird, dann entsteht ein Task vom Typ `spec_anpassung` auf `freigabe`, dessen Beschreibung mit „Auftrag Joerg, <Datum>:“ beginnt und den Diff enthält, und beide Fassungen sind über `spec-aenderung-show-tool` abrufbar.
- Angenommen es gibt den ungeclaimten Auftrag #2601 für `features/kunden/verwalten.md`, wenn eine Einreichung mit `weiter_auf_task_id: 2601` kommt, dann wird #2601 ergänzt, die Basis bleibt die ursprüngliche, und es entsteht kein neuer Task.
- Angenommen #2601 ist `in_bearbeitung`, wenn eine weitere Änderung für dieselbe Spec kommt, dann entsteht ein neuer Task auf `wartet` mit Vorbedingung #2601.
- Angenommen die neue Fassung ist 200 KB groß, wenn sie eingereicht wird, dann wird sie vollständig gespeichert, und die Task-Beschreibung bleibt unter 5000 Zeichen.
- Angenommen `spec_pfad` lautet `../.env`, wenn eingereicht wird, dann lehnt das Dashboard mit 422 ab.
- Angenommen zwei Aufträge sind offen, wenn die Erweiterung `GET …/spec-aenderungen?spec_pfad=features/kunden/verwalten.md&offen=1` abfragt, dann erhält sie beide mit Status.
