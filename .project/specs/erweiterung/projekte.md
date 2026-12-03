# Projekte verwalten

In den Optionen der Erweiterung trägt der Entwickler seine lokalen Laravel-Projekte ein. Nur für eingetragene Projekte liest die Erweiterung die Tab-URL und spricht mit dem Package.

## Projektliste

Jedes Projekt hat:

| Feld | Pflicht | Regeln |
|---|---|---|
| Origin | ja | `http://` oder `https://`, Host, optional Port; Pfad, Query und Fragment werden entfernt |
| Name | nein | Standard: App-Name aus `GET /status` |
| API-Präfix | nein | Standard `_specbridge` |
| Token | nein | nur, wenn das Projekt `SPECBRIDGE_TOKEN` nutzt |
| Speichermodus | ja | „Direkt“ oder „Auftrag“ ([Änderungsaufträge](auftraege.md)); Standard: „Direkt“ für `localhost`, `127.0.0.1`, `*.test`, sonst „Auftrag“. „Direkt“ ist nicht wählbar, wenn das Package eine Arbeitskopie in `storage` meldet |
| Dashboard-Projekt | nein | Ziel für Änderungsaufträge, Auswahl aus der Projektliste des Dashboards |
| aktiv | ja | deaktivierte Projekte werden ignoriert, bleiben aber gespeichert |

Unterstützt werden ausdrücklich:

- `http://localhost:8000`, `http://127.0.0.1:8004`
- `http://projekt.test`
- `http://projekt.lan`, `https://projekt.lan` (eigenes Netz)
- beliebige weitere Hosts und Ports, http und https

Eine Origin darf nur einmal vorkommen.

## Projekt hinzufügen
<!-- spec-action: erweiterung.projekt.hinzufuegen -->

1. Origin eingeben (oder per Button die Origin des aktiven Tabs übernehmen, falls lesbar).
2. Die Erweiterung normalisiert die Origin (Kleinschreibung, Standard-Ports 80/443 entfallen).
3. Chrome fragt nach der Berechtigung, und zwar nur für `<schema>://<host>/*`. Das deckt alle Ports dieses Hosts ab.
4. Verbindungstest gegen `GET /status`. Ergebnis wird angezeigt:
   - erreichbar und aktiv: App-Name, API-Version, Spec-Verzeichnis,
   - 404: „SpecBridge ist in diesem Projekt nicht aktiv. `SPECBRIDGE_ENABLED=true` und `APP_ENV=local` prüfen.“,
   - nicht erreichbar: „Die App unter … ist nicht erreichbar. Läuft der Server?“,
   - 401: „Dieses Projekt verlangt einen Token.“
5. Das Projekt wird auch gespeichert, wenn der Test scheitert (Server läuft evtl. gerade nicht).

Wird die Berechtigung verweigert, wird das Projekt nicht gespeichert und ein Hinweis erklärt, warum sie nötig ist.

## Dashboard einrichten
<!-- spec-action: erweiterung.dashboard.einrichten -->

- Einmal für alle Projekte: Dashboard-Adresse (Standard `https://dashboard.lan`) und Dashboard-Token.
- Beim Speichern fragt Chrome nach der Berechtigung für den Dashboard-Host und testet die Verbindung (Projektliste abrufen).
- Meldungen: „Dashboard erreichbar, 42 Projekte“, „Token ungültig“, „Dashboard nicht erreichbar“.
- Der Token liegt nur lokal in der Erweiterung und erscheint nach dem Speichern nie wieder im Klartext.

## Projekt entfernen
<!-- spec-action: erweiterung.projekt.entfernen -->

- Entfernt das Projekt und gibt die Host-Berechtigung zurück, sofern kein anderes Projekt denselben Host nutzt.
- Gespeicherte Entwürfe des Projekts werden mit gelöscht (nach Rückfrage, wenn welche existieren).

## Berechtigungen

- Feste Rechte: Side-Panel, Speicher, Skript-Injektion.
- Host-Rechte nur optional und nur für eingetragene Hosts. Keine globalen Host-Rechte, kein Zugriff auf andere Seiten.
- Ohne Recht auf alle Tabs sieht die Erweiterung URLs nur von Tabs eingetragener Projekte.

## Akzeptanzkriterien

- Angenommen der Entwickler trägt `http://kunden.lan/kunden?x=1` ein, wenn er speichert, dann steht `http://kunden.lan` in der Liste, und Chrome fragt nur nach `http://kunden.lan/*`.
- Angenommen `http://localhost:8000` ist eingetragen, wenn ein Tab `http://localhost:8001` öffnet, dann gilt dieser Tab nicht als Projekt (eigene Origin).
- Angenommen zwei Projekte `http://localhost:8000` und `http://localhost:8004`, wenn eines entfernt wird, dann bleibt die Berechtigung für `localhost` erhalten.
- Angenommen der Server läuft nicht, wenn ein Projekt hinzugefügt wird, dann wird es gespeichert und der Hinweis „nicht erreichbar“ angezeigt.
- Angenommen ein Projekt `http://kunden.lan` wird neu angelegt, wenn der Entwickler es speichert, dann steht sein Speichermodus auf „Auftrag“; bei `http://localhost:8000` auf „Direkt“.
- Angenommen das Package von `kunden.lan` meldet eine Arbeitskopie in `storage`, wenn der Entwickler den Speichermodus ändern will, dann ist „Direkt“ nicht wählbar.
- Angenommen die Erweiterung ist frisch installiert, wenn man ihre Berechtigungen ansieht, dann hat sie keinen Zugriff auf beliebige Webseiten.
