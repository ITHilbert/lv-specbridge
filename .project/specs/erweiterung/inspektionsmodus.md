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
- Ein Schild am Rahmen zeigt die Aktions-ID und, falls bekannt, die Überschrift aus der Spec. Hat das Element kein Attribut, steht dort „ohne Aktions-ID“.
- Undokumentierte Aktionen werden in einer anderen Farbe umrandet.

## Element auswählen
<!-- spec-action: erweiterung.inspektor.auswaehlen -->

- Ein Klick wählt das Element aus; der Modus bleibt aktiv.
- Mit Aktions-ID: Das Panel aktiviert den Tab dieser Aktion im Bereich, in dem sie dokumentiert ist (Features oder Global). Steht sie in einer anderen Feature-Spec als der zugeordneten, nennt der Tab die Datei.
- Ohne Aktions-ID: Das Panel zeigt den Tab der zugeordneten Feature-Spec und bietet „Abschnitt anlegen“ an (siehe unten).
- Unbekannte Aktion: Das Panel zeigt den Hinweis „Die Aktion `…` ist in keiner Spec dokumentiert“ und bietet „Abschnitt anlegen“ an.
- Im Modus „Bearbeiten“ springt der Editor zum Abschnitt. Gibt es ungespeicherte Änderungen an einer anderen Spec, gilt die Rückfrage aus dem [Editor](editor.md).

## Abschnitt anlegen
<!-- spec-action: erweiterung.inspektor.anlegen -->

Verknüpft ein Bedienelement mit einer Spec, wenn es dort noch keinen Abschnitt gibt.

1. Ein kleiner Dialog fragt:
   - **Spec:** die zugeordnete Feature-Spec (vorbelegt), eine andere Feature-Spec des Bereichs, eine Global-Spec oder „Neues Feature …“ (Pfad und Titel wie bei [Spec anlegen](spec-anlegen.md)),
   - **Überschrift:** vorbelegt mit der Beschriftung des Elements (Text, `aria-label` oder `title`),
   - **Aktions-ID:** bei Elementen mit Attribut fest; ohne Attribut vorgeschlagen aus Spec und Beschriftung (`kunden.export`), änderbar. Das Panel prüft, dass die ID noch nirgends vorkommt.
2. Das Panel fügt unter `## Aktionen` einen Abschnitt mit Überschrift und Marker ein (fehlt `## Aktionen`, vor `## Akzeptanzkriterien`, sonst am Ende) und öffnet die Spec im Modus „Bearbeiten“ an dieser Stelle. Gespeichert bzw. als Auftrag gesendet wird wie bei jeder Änderung.
3. Hatte das Element kein Attribut, steht im Abschnitt die Zeile `- Offen: Attribut data-spec-action="kunden.export" am Element „Exportieren“ ergänzen.` Der Agent setzt das Attribut im Code, wenn er die Änderung umsetzt ([KI-Regel](../ki-regel.md)); im Modus „Auftrag“ steht der Hinweis zusätzlich in der Notiz des Auftrags.

Der Browser ändert nie den Code der Anwendung, nur Specs.

## Keine versehentlichen Aktionen
<!-- spec-action: erweiterung.inspektor.schutz -->

Solange der Modus aktiv ist:

- Eine unsichtbare Fläche über der ganzen Seite fängt alle Maus-, Zeiger- und Touch-Ereignisse ab. Klicks erreichen die Seite nicht, also werden keine Buttons, Links oder Formulare ausgelöst.
- Zusätzlich werden Klick-, Maus-, Zeiger-, Touch-, Absende- und Tastatur-Ereignisse (Enter, Leertaste) blockiert, bevor die Seite sie sieht.
- Scrollen bleibt möglich.
- Nach dem Beenden verhält sich die Seite wieder normal; es bleiben keine Rahmen, Hinweise oder Ereignis-Sperren zurück.
- Der Modus funktioniert ohne Änderungen am Projekt. Ohne `data-spec-action`-Attribute öffnet jeder Klick die zugeordnete Feature-Spec.

## Akzeptanzkriterien

- Angenommen der Inspektionsmodus ist aktiv, wenn der Entwickler auf „Kunde löschen“ (`data-spec-action="customers.delete"`) klickt, dann wird kein Request gesendet, kein Bestätigungsdialog geöffnet, und das Panel zeigt den Tab „Kunde löschen“.
- Angenommen der Modus ist aktiv, wenn der Entwickler nacheinander auf „Löschen“ und „Bearbeiten“ klickt, dann zeigt das Panel nacheinander beide Abschnitte, und der Modus bleibt an.
- Angenommen der Fokus liegt auf einem Absende-Button, wenn der Entwickler im Modus Enter drückt, dann wird das Formular nicht abgeschickt.
- Angenommen ein Vue-Komponenten-Button trägt `data-spec-action`, wenn der Entwickler auf das Icon im Button klickt, dann wird die Aktion des Buttons erkannt.
- Angenommen eine Seite hat keine Attribute, wenn der Entwickler irgendwo klickt, dann zeigt das Panel den Tab der zugeordneten Feature-Spec.
- Angenommen der Button `data-spec-action="customers.export"` ist nirgends dokumentiert, wenn der Entwickler ihn anklickt und „Abschnitt anlegen“ in `features/kunden/verwalten.md` bestätigt, dann steht dort unter „## Aktionen“ ein Abschnitt mit Marker `customers.export`, und der Editor steht an dieser Stelle.
- Angenommen ein Button „Exportieren“ hat kein Attribut, wenn der Entwickler „Abschnitt anlegen“ mit der vorgeschlagenen ID `kunden.export` bestätigt, dann enthält der Abschnitt den Marker und den offenen Punkt „Attribut … ergänzen“, und der Code der Anwendung bleibt unverändert.
- Angenommen die ID `kunden.export` steht schon in einer anderen Spec, wenn der Entwickler sie im Dialog wählt, dann lehnt das Panel sie ab und nennt die Fundstelle.
- Angenommen der Modus ist aktiv, wenn der Entwickler Esc drückt, dann verschwinden Rahmen und Hinweis, und ein Klick auf „Löschen“ löst wieder die normale Aktion aus.
