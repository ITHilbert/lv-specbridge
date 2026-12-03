# Spec anlegen

Fehlt die Spec einer Seite, legt das Panel sie per Klick aus einer Vorlage an. Die Vorlage beschreibt [spec-format.md](../spec-format.md).

## Spec anlegen
<!-- spec-action: erweiterung.spec.anlegen -->

Auslöser: Button „Spec anlegen“ im Panel, wenn

- die Route eine Zuordnung hat, die Datei aber fehlt, oder
- die Route keine Zuordnung hat.

Ablauf:

1. Das Panel zeigt einen kleinen Dialog:
   - **Dateipfad:** vorbelegt mit der Zuordnung bzw. aus dem Routennamen (`customers.edit` → `customers/edit.md`), änderbar,
   - **Titel:** vorbelegt aus Routenname oder dem Seitentitel des Tabs, änderbar,
   - **Aktionen übernehmen:** Liste aller Elemente der Seite mit `data-spec-action` (ID und Beschriftung), alle angehakt,
   - **Zuordnung eintragen:** angehakt, wenn die Route noch keine Zuordnung hat.
2. Das Package legt die Datei an:
   - Titel als Überschrift,
   - Routen-Tabelle: Routenname, Methoden, URI, Controller,
   - Gliederung: Zweck, Verhalten, Felder und Inhalte, Aktionen, Akzeptanzkriterien, Offene Punkte,
   - je übernommener Aktion ein Abschnitt mit Marker; Aktionen, die schon in einer anderen Spec stehen, werden ausgelassen und im Ergebnis genannt.
3. Ist „Zuordnung eintragen“ angehakt, schreibt das Package den Eintrag in `.project/specs/routes.json` ([Routenzuordnung](../package/routenzuordnung.md)).
4. Das Panel öffnet die neue Spec im Modus „Bearbeiten“.

Im Speichermodus „Auftrag“ liefert das Package zuerst nur den Vorlagentext (`POST /template`), das Panel öffnet ihn im Editor. „Auftrag senden“ schickt ihn mit leerer Basis und der Zuordnung als Änderungsauftrag ([Änderungsaufträge](auftraege.md)). Erst danach legt das Package Datei und Zuordnung in der Arbeitskopie an, damit die Seite auf der Instanz sofort ihre Spec zeigt. Ins Repo bringt sie der Agent.

Modul- und Global-Specs:

- Fehlt in einem Modulordner `_modul.md` oder `_daten.md`, bietet die Ebene „Modul“ „Anlegen“ an. Das Package erzeugt sie aus den Vorlagen in [spec-format.md](../spec-format.md#vorlagen); `_modul.md` listet dabei die Seiten-Specs des Ordners.
- Neue Global-Specs entstehen über „Alle Specs → Neue Spec“ mit einem Pfad unter `global/`.
- Der vorgeschlagene Pfad einer neuen Seiten-Spec liegt im Ordner des Moduls, sofern es sich aus anderen Specs oder dem Controller-Namespace (`Module\<Modul>\…`) ableiten lässt; sonst aus dem Routennamen.

Hinweise:

- Eine bestehende Datei wird nie überschrieben. Existiert sie inzwischen, öffnet das Panel sie und meldet das.
- Routendateien (`routes/*.php`) werden nie automatisch geändert. Wer lieber das Makro nutzt, bekommt nach dem Anlegen das passende Code-Beispiel zum Kopieren.

## Akzeptanzkriterien

- Angenommen `customers.edit` hat keine Zuordnung und die Seite enthält Buttons mit `customers.update` und `customers.delete`, wenn der Entwickler „Spec anlegen“ bestätigt, dann entsteht `customers/edit.md` mit Titel, Routen-Tabelle, Gliederung und zwei Aktionsabschnitten mit Markern, und `routes.json` enthält `"customers.edit": "customers/edit.md"`.
- Angenommen `customers.delete` ist bereits in `customers/index.md` dokumentiert, wenn eine neue Spec mit dieser Aktion angelegt wird, dann erhält die neue Spec keinen zweiten Marker, und das Panel nennt die vorhandene Fundstelle.
- Angenommen die Route hat schon ein Makro `->spec('kunden/edit.md')`, wenn die fehlende Datei angelegt wird, dann wird `kunden/edit.md` angelegt und `routes.json` nicht verändert.
- Angenommen `kunden.lan` steht auf Modus „Auftrag“, wenn der Entwickler eine fehlende Spec anlegt und den Auftrag sendet, dann entsteht ein Dashboard-Task mit der Vorlage als neuer Fassung und dem Zuordnungseintrag, die Arbeitskopie enthält Datei und Zuordnung, und die Specs im Image bleiben unverändert.
- Angenommen die Datei wurde gerade von jemand anderem angelegt, wenn der Entwickler „Spec anlegen“ bestätigt, dann bleibt die vorhandene Datei unverändert und wird geöffnet.
