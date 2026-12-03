# Editor

Im Modus „Bearbeiten“ wird die Spec direkt im Side-Panel geändert und über das Package gespeichert.

## Markdown-Editor
<!-- spec-action: erweiterung.editor.bearbeiten -->

- Ein echter Markdown-Editor (CodeMirror), lokal in der Erweiterung eingebunden, ohne Cloud oder CDN:
  - Syntaxhervorhebung für Markdown, Zeilennummern, Zeilenumbruch,
  - Suchen und Ersetzen, Rückgängig/Wiederholen,
  - Aktionsmarker `<!-- spec-action: … -->` sind farblich hervorgehoben.
- Der Editor enthält immer die ganze Datei. Im Tab einer Aktion springt er zu ihrem Abschnitt, hebt ihn hervor und klappt die übrigen Abschnitte ein.
- „Vorschau“ zeigt die gerenderte Fassung des aktuellen Stands, ohne zu speichern.
- Tastenkürzel: `Strg+S` speichert, `Strg+F` sucht, `Esc` schließt die Suche.

## Abschnitt anlegen
<!-- spec-action: erweiterung.editor.abschnitt-anlegen -->

- Für eine nicht dokumentierte Aktion (ausgegrauter Tab) oder ein Element ohne Aktions-ID fügt der Editor einen Abschnitt mit Überschrift und Marker ein. Welche Spec, welche Überschrift und welche ID, fragt der Dialog aus dem [Inspektionsmodus](inspektionsmodus.md#abschnitt-anlegen).
- Der Abschnitt landet unter „## Aktionen“. Fehlt diese Überschrift, wird sie vor „## Akzeptanzkriterien“ angelegt, sonst am Ende.
- Der Abschnitt ist danach ungespeichert, bis der Entwickler speichert.

## Speichern
<!-- spec-action: erweiterung.editor.speichern -->

Gilt im Speichermodus „Direkt“. Im Modus „Auftrag“ ersetzt **Auftrag senden** das Speichern ([Änderungsaufträge](auftraege.md)); `Strg+S` öffnet dann den Dialog zum Senden. Entwürfe, Rückfragen bei Seitenwechsel und Tabs gelten in beiden Modi.

- Speichert die ganze Datei mit dem ETag, den sie beim Laden hatte.
- Erfolgreich: Statuszeile „Gespeichert um 14:02“, neue Fassung wird angezeigt, Entwurf gelöscht.
- Während des Speicherns ist der Button gesperrt (kein doppeltes Speichern).

## Ungespeicherte Änderungen
<!-- spec-action: erweiterung.editor.ungespeichert -->

- Weicht der Editorinhalt von der geladenen Fassung ab, zeigt das Panel einen Punkt am Dateinamen und „ungespeichert“ in der Statuszeile.
- Entwürfe werden laufend (spätestens nach einer Sekunde Pause) lokal in der Erweiterung gespeichert, je Projekt und Spec.
- Öffnet der Entwickler eine Spec, zu der ein Entwurf existiert, fragt das Panel: „Es gibt einen ungespeicherten Entwurf vom … Wiederherstellen oder verwerfen?“
- Ein Seitenwechsel bei ungespeicherten Änderungen wechselt nicht stillschweigend ([Side-Panel](side-panel.md)).
- Auch beim Wechsel zwischen Specs im Panel (Link, „Alle Specs“) erscheint dieselbe Rückfrage.

## Konflikt
<!-- spec-action: erweiterung.editor.konflikt -->

Nur im Modus „Direkt“. Im Modus „Auftrag“ führt der Agent die Fassungen zusammen ([KI-Regel](../ki-regel.md)).

Antwortet das Package mit 409, wurde die Datei inzwischen außerhalb geändert (z. B. durch einen KI-Agenten oder die IDE).

- Das Panel zeigt beide Fassungen nebeneinander bzw. untereinander mit hervorgehobenen Unterschieden: „Externe Fassung“ und „Meine Fassung“.
- Optionen:
  - **Externe Fassung übernehmen:** Meine Änderungen werden verworfen (bleiben als Entwurf, bis eine neue Fassung gespeichert ist).
  - **Meine Fassung kopieren:** kopiert meinen Text in die Zwischenablage.
  - **Trotzdem überschreiben:** nach Bestätigung („Die externe Änderung geht verloren.“) wird meine Fassung mit dem ETag der externen Fassung gespeichert. Hat sich die Datei inzwischen erneut geändert, kommt wieder ein Konflikt.
- Ohne eine dieser Entscheidungen wird nie gespeichert.

## Akzeptanzkriterien

- Angenommen der Entwickler ändert eine Zeile, wenn er `Strg+S` drückt, dann ist die Datei auf der Platte aktualisiert und die Statuszeile zeigt die Uhrzeit.
- Angenommen der Entwickler ist im Tab „Kunde löschen“ und klickt „Bearbeiten“, dann steht der Cursor im Abschnitt „Kunde löschen“ und die anderen Abschnitte sind eingeklappt.
- Angenommen ein KI-Agent hat die Datei nach dem Laden geändert, wenn der Entwickler speichert, dann erscheint die Konfliktansicht, und die Datei des Agenten bleibt unverändert, bis der Entwickler „Trotzdem überschreiben“ bestätigt.
- Angenommen der Entwickler schließt das Panel mit ungespeicherten Änderungen, wenn er es wieder öffnet, dann wird ihm der Entwurf zur Wiederherstellung angeboten.
- Angenommen eine Spec enthält ein Codebeispiel mit `<script>`, wenn sie im Editor bearbeitet wird, dann wird der Text unverändert angezeigt und nichts ausgeführt.
- Angenommen der Editor ist offen, wenn die Erweiterung ohne Internetverbindung läuft, dann funktioniert er vollständig.
