# Änderungsaufträge

Ins Repo schreibt nur der Agent, in seinem normalen Ablauf aus Branch, Umsetzung und Merge. Eine im Browser geänderte Spec wird deshalb als **Änderungsauftrag** an das Agent-Dashboard geschickt. Der Agent übernimmt die Spec-Änderung ins Repo, setzt den Code um und führt beides zusammen.

*Warum:* Würde die App selbst ins Repo schreiben, gäbe es neben Joerg und dem Agent einen dritten Schreiber. Die Spec änderte sich dann unter laufender Arbeit, ohne Review und ohne passenden Code. Bei Instanzen im K3s (`*.lan`) landet eine Datei-Änderung zudem nur im Container und ist beim nächsten Deploy verloren.

## Speichermodus je Projekt

| Modus | Speichern bedeutet | Standard für |
|---|---|---|
| **Direkt** | Datei im Repo-Checkout überschreiben ([Editor](editor.md)) | `localhost`, `127.0.0.1`, `*.test` |
| **Auftrag** | erst Änderungsauftrag ans Dashboard senden, dann die [Arbeitskopie](../package/spec-api.md#arbeitskopie) der Instanz schreiben | alle anderen Hosts, z. B. `*.lan` |

Der Modus ist in den [Projekteinstellungen](projekte.md) änderbar. Meldet das Package eine Arbeitskopie in `storage`, ist nur „Auftrag“ möglich: Eine Änderung nur in der Kopie ginge beim nächsten Update verloren.

So sieht der Entwickler auf der Instanz immer seinen aktuellen Stand: Was er gespeichert hat, steht in der Arbeitskopie und liegt zugleich als Auftrag beim Agent. Die nächste Änderung baut darauf auf. Kommt ein Update, gilt wieder der Stand des Branches.

## Auftrag senden
<!-- spec-action: erweiterung.auftrag.senden -->

Im Modus „Auftrag“ heißt der Speichern-Button **Auftrag senden**. Im Modus „Direkt“ gibt es ihn zusätzlich, für Änderungen, die ein Agent umsetzen soll.

1. Ein Dialog zeigt den Diff gegenüber der Basis und ein Feld **Notiz** (optional, z. B. „Hier fehlt eine Sicherheitsabfrage“).
2. Die Erweiterung schickt an das Dashboard:
   - Projekt (Dashboard-Projekt aus den Projekteinstellungen),
   - Spec-Pfad,
   - **Basis:** die Fassung, auf der die Änderung beruht (Inhalt und ETag),
   - **neue Fassung:** der vollständige Editorinhalt,
   - Notiz, Seiten-URL, Routenname, betroffene Aktions-IDs (Abschnitte mit Unterschieden),
   - gegebenenfalls Zuordnung für `routes.json` (bei [Spec anlegen](spec-anlegen.md)).
3. Das Dashboard legt einen Task an oder ergänzt einen offenen ([Dashboard-Erweiterung](../dashboard-erweiterung.md)).
4. **Erst wenn das Dashboard den Auftrag bestätigt hat**, speichert die Erweiterung die neue Fassung in der Arbeitskopie (gleiches Verfahren wie „Direkt“, mit ETag). Scheitert der Auftrag, wird nichts gespeichert, und die Änderung bleibt als Entwurf im Panel. So enthält die Arbeitskopie nie etwas, das nicht auch beim Agent liegt.
5. Das Panel zeigt: „Auftrag #2601 gesendet und gespeichert“ mit Link auf den Task. Der lokale Entwurf wird gelöscht.

Basis ist immer die Fassung, die der Editor geladen hat. Bei einer Arbeitskopie enthält sie bereits die eigenen früheren Aufträge. Entspricht sie der neuen Fassung eines offenen, noch nicht übernommenen Auftrags (gleicher ETag), schickt die Erweiterung dessen Task-ID mit (`weiter_auf_task_id`), und das Dashboard ergänzt diesen Auftrag.

## Offene Aufträge anzeigen
<!-- spec-action: erweiterung.auftrag.anzeigen -->

- Zu jeder Spec fragt das Panel die offenen Aufträge beim Dashboard ab (Status `entwurf`, `nachfragen`, `wartet`, `freigabe`, `in_bearbeitung`, `uebergeben`).
- Gibt es welche, zeigt das Panel über der Spec ein Band: „2 offene Aufträge: #2601 in Bearbeitung, #2610 freigegeben“ mit Link je Task und den Ansichten **Diff** und **Neue Fassung**.
- In den Tabs je Aktion trägt der Tab einer betroffenen Aktion einen Punkt.
- Wechselt ein Auftrag auf `erledigt`, verschwindet er aus dem Band. Die Instanz zeigt die Änderung erst nach dem nächsten Deploy; bis dahin steht im Band „erledigt, noch nicht ausgerollt“, solange die Fassung der Instanz von der neuen Fassung abweicht.
- Ist das Dashboard nicht erreichbar, zeigt das Band „Aufträge nicht abrufbar“. Lesen und Bearbeiten funktionieren weiter.

## Weiterarbeiten nach Update
<!-- spec-action: erweiterung.auftrag.weiterarbeiten -->

- Hat ein Update die Arbeitskopie zurückgesetzt, bevor ein Auftrag im Branch angekommen ist, fehlt dessen Änderung in der Kopie. Das Band zeigt ihn dann als „offen, noch nicht im Branch“.
- Klickt der Entwickler in diesem Fall auf „Bearbeiten“, fragt das Panel: **Auf offenem Auftrag weiterarbeiten** (Editor startet mit dessen neuer Fassung) oder **Auf aktuellem Stand** (Fassung der Arbeitskopie).
- Ohne Arbeitskopie (Modus „Direkt“ mit zusätzlichem Auftrag) gilt dieselbe Frage, sobald offene Aufträge existieren.
- Beim Senden entscheidet das Dashboard, ob der offene Auftrag ergänzt oder ein neuer angelegt wird ([Dashboard-Erweiterung](../dashboard-erweiterung.md)). Das Panel nennt das Ergebnis: „Auftrag #2601 ergänzt“ bzw. „Neuer Auftrag #2612, folgt auf #2601“.

## Einrichtung

- In den Optionen der Erweiterung: Dashboard-Adresse (Standard `https://dashboard.lan`) und Dashboard-Token, einmal für alle Projekte. Der Token bleibt lokal in der Erweiterung.
- Je Projekt: das zugehörige Dashboard-Projekt, ausgewählt aus der Liste der Dashboard-Projekte.
- Ohne Dashboard-Einrichtung gibt es nur den Modus „Direkt“, der Button „Auftrag senden“ fehlt.
- Das Dashboard ist eines von möglichen Auftragszielen. Die Erweiterung spricht es über eine austauschbare Schnittstelle an, damit später andere Ziele dazukommen können.

## Akzeptanzkriterien

- Angenommen `kunden.lan` arbeitet mit Arbeitskopie, wenn der Entwickler die Spec ändert und „Auftrag senden“ klickt, dann entsteht im Dashboard-Projekt ein Task mit Diff und Notiz, die Arbeitskopie enthält die neue Fassung, und die Specs im Image bleiben unverändert.
- Angenommen der Entwickler hat eine Änderung gesendet, wenn er die Seite später erneut öffnet, dann zeigt das Panel die geänderte Fassung.
- Angenommen das Dashboard lehnt den Auftrag ab oder ist nicht erreichbar, wenn der Entwickler sendet, dann bleibt die Arbeitskopie unverändert, und die Änderung bleibt als Entwurf erhalten.
- Angenommen ein Update hat die Arbeitskopie zurückgesetzt und Auftrag #2601 ist noch nicht im Branch, wenn das Panel die Spec anzeigt, dann steht #2601 im Band als „offen, noch nicht im Branch“.
- Angenommen zur Spec gibt es einen offenen, noch nicht übernommenen Auftrag, wenn der Entwickler auf ihm weiterarbeitet und erneut sendet, dann wird derselbe Task ergänzt, und es entsteht kein zweiter.
- Angenommen ein Agent bearbeitet Auftrag #2601 gerade, wenn der Entwickler eine weitere Änderung sendet, dann entsteht ein neuer Task, der #2601 als Vorbedingung hat.
- Angenommen zwei offene Aufträge betreffen die Spec, wenn das Panel sie anzeigt, dann zeigt das Band beide mit Status und Link, und die Tabs der betroffenen Aktionen tragen einen Punkt.
- Angenommen ein Auftrag ist erledigt, das Image aber noch nicht neu ausgerollt, wenn das Panel die Spec anzeigt, dann steht im Band „erledigt, noch nicht ausgerollt“.
