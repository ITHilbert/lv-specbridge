# Inspektionsmodus

Im Inspektionsmodus klickt der Entwickler auf Elemente der Webseite, und das Panel öffnet den passenden Spec-Abschnitt. Die Seite selbst reagiert in dieser Zeit auf keinen Klick.

## Inspektionsmodus starten
<!-- spec-action: erweiterung.inspektor.starten -->

- Button „Inspizieren“ im Panel schaltet den Modus ein und aus.
- Auf der Seite erscheint ein deutlicher Hinweis: „Inspektionsmodus aktiv – Esc beendet“.
- Der Modus bleibt aktiv, bis der Entwickler `Esc` drückt, den Button erneut klickt, die Seite neu lädt oder den Tab wechselt.

## Element hervorheben
<!-- spec-action: erweiterung.inspektor.hervorheben -->

- Beim Überfahren mit der Maus wird das erkannte Element umrandet.
- Erkannt wird das nächstgelegene Element mit `data-spec-action`, vom Element unter der Maus aufwärts, auch durch Shadow-DOM und Vue-Komponenten hindurch.
- Ein Schild am Rahmen zeigt die Aktions-ID und, falls bekannt, die Überschrift aus der Spec. Hat das Element kein Attribut, steht dort „Seiten-Spec“.
- Undokumentierte Aktionen werden in einer anderen Farbe umrandet.

## Element auswählen
<!-- spec-action: erweiterung.inspektor.auswaehlen -->

- Ein Klick wählt das Element aus; der Modus bleibt aktiv.
- Mit Aktions-ID: Das Panel aktiviert den Tab dieser Aktion. Steht sie in einer anderen Spec, öffnet es diese Spec mit dem Abschnitt.
- Ohne Aktions-ID: Das Panel zeigt den Tab „Seite“.
- Unbekannte Aktion: Das Panel zeigt den Hinweis „Die Aktion `…` ist in keiner Spec dokumentiert“ und bietet „Abschnitt anlegen“ an ([Editor](editor.md)).
- Im Modus „Bearbeiten“ springt der Editor zum Abschnitt. Gibt es ungespeicherte Änderungen an einer anderen Spec, gilt die Rückfrage aus dem [Editor](editor.md).

## Keine versehentlichen Aktionen
<!-- spec-action: erweiterung.inspektor.schutz -->

Solange der Modus aktiv ist:

- Eine unsichtbare Fläche über der ganzen Seite fängt alle Maus-, Zeiger- und Touch-Ereignisse ab. Klicks erreichen die Seite nicht, also werden keine Buttons, Links oder Formulare ausgelöst.
- Zusätzlich werden Klick-, Maus-, Zeiger-, Touch-, Absende- und Tastatur-Ereignisse (Enter, Leertaste) blockiert, bevor die Seite sie sieht.
- Scrollen bleibt möglich.
- Nach dem Beenden verhält sich die Seite wieder normal; es bleiben keine Rahmen, Hinweise oder Ereignis-Sperren zurück.
- Der Modus funktioniert ohne Änderungen am Projekt. Ohne `data-spec-action`-Attribute öffnet jeder Klick die Seiten-Spec.

## Akzeptanzkriterien

- Angenommen der Inspektionsmodus ist aktiv, wenn der Entwickler auf „Kunde löschen“ (`data-spec-action="customers.delete"`) klickt, dann wird kein Request gesendet, kein Bestätigungsdialog geöffnet, und das Panel zeigt den Tab „Kunde löschen“.
- Angenommen der Modus ist aktiv, wenn der Entwickler nacheinander auf „Löschen“ und „Bearbeiten“ klickt, dann zeigt das Panel nacheinander beide Abschnitte, und der Modus bleibt an.
- Angenommen der Fokus liegt auf einem Absende-Button, wenn der Entwickler im Modus Enter drückt, dann wird das Formular nicht abgeschickt.
- Angenommen ein Vue-Komponenten-Button trägt `data-spec-action`, wenn der Entwickler auf das Icon im Button klickt, dann wird die Aktion des Buttons erkannt.
- Angenommen eine Seite hat keine Attribute, wenn der Entwickler irgendwo klickt, dann zeigt das Panel den Tab „Seite“.
- Angenommen der Modus ist aktiv, wenn der Entwickler Esc drückt, dann verschwinden Rahmen und Hinweis, und ein Klick auf „Löschen“ löst wieder die normale Aktion aus.
