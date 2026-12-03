# Sicherheit

Die Erweiterung erhält Schreibzugriff auf Projektdateien. Deshalb gelten diese Regeln für das Package; die Erweiterung ergänzt sie ([Projekte](../erweiterung/projekte.md), [Side-Panel](../erweiterung/side-panel.md)).

## Aktivierung

- Die API ist nur aktiv, wenn **beides** zutrifft:
  1. `SPECBRIDGE_ENABLED=true` in der `.env`,
  2. `APP_ENV` steht in der Liste erlaubter Umgebungen (Standard: nur `local`).
- Ist sie nicht aktiv, registriert das Package keine API-Routen. Zusätzlich prüft eine Middleware bei jeder Anfrage erneut und antwortet mit 404. Das schützt auch dann, wenn ein alter Routen-Cache die Routen noch enthält.
- Erlaubte Umgebungen lassen sich über `SPECBRIDGE_ENVIRONMENTS` erweitern, z. B. für eine Instanz im Heimnetz. Das ist eine ausdrückliche Entscheidung je Instanz.
- Mit `SPECBRIDGE_WORKING_COPY=storage` schreibt die API nur in die Arbeitskopie in `storage`, nie in Dateien des Images. Selbst ein Zugriff ohne Token aus dem LAN erreicht damit weder das Repo noch den Code; ein Update setzt die Kopie zurück.
- Route-Makro und Blade-Direktive funktionieren immer; die Direktive gibt bei inaktiver SpecBridge nichts aus.

## Zugriffsschutz

Entscheidung: **kein Token als Standard.** Geschützt wird über

1. **Pflicht-Header `X-SpecBridge: 1`.** Eine fremde Webseite kann diesen Header nur nach einer CORS-Vorabanfrage senden. Die beantwortet SpecBridge nie, also scheitert der Zugriff.
2. **Origin-Prüfung.** Ist der `Origin`-Header gesetzt, muss er auf die erlaubten Origins passen (Standard: `chrome-extension://*`, auf eine Erweiterungs-ID einschränkbar). Sonst 403.
3. **Keine CORS-Freigaben.** Die Erweiterung braucht keine, weil ihre Host-Berechtigungen CORS umgehen.
4. **Eigener Request-Weg.** Die API läuft ohne die `web`-Gruppe: keine Session, keine Cookies, kein CSRF-Token, keine Login-Weiterleitungen. Antworten werden nie gecacht.
5. **Optionaler Token.** Ist `SPECBRIDGE_TOKEN` gesetzt, verlangt jede Anfrage `Authorization: Bearer <token>`. In der Erweiterung lässt er sich pro Projekt eintragen.

**Restrisiko ohne Token:** Ein Programm, das den Entwicklungsserver direkt erreicht (z. B. `curl` aus dem LAN bei `.lan`-Domains), kann Specs lesen und schreiben, aber nur innerhalb von `.project/specs`. Wer das ausschließen will, setzt einen Token.

## Pfadprüfung

Ein Spec-Pfad muss alle Regeln erfüllen:

- relativ, höchstens 255 Zeichen, gültiges UTF-8,
- kein `..`, kein `.`, keine leeren Segmente, kein führender `/`, kein Laufwerksbuchstabe, kein Backslash, kein Nullbyte,
- kein Segment beginnt mit `.` (keine versteckten Dateien wie `.env` oder `.git`),
- nur Buchstaben, Ziffern, Leerzeichen, `_`, `-`, `.` in Segmenten,
- Endung `.md` (konfigurierbar).

Zusätzlich löst das Package den Pfad mit `realpath()` auf, also inklusive symbolischer Links:

- Das Ziel muss im Spec-Verzeichnis liegen.
- Der aufgelöste Pfad muss selbst wieder alle Regeln erfüllen. Ein Symlink `env.md → .env` innerhalb des Verzeichnisses wird damit ebenfalls abgewiesen.
- Beim Anlegen gilt dasselbe für das Elternverzeichnis. Ein symbolisch verlinktes Unterverzeichnis, das nach außen zeigt, führt zu `invalid_path`.
- Symlinks, die innerhalb des Verzeichnisses auf eine zulässige Spec zeigen, bleiben erlaubt. Beim Speichern wird das Ziel geschrieben, der Link bleibt bestehen.

## Darstellung

- Kein JavaScript aus Markdown: Roh-HTML wird schon beim Rendern entfernt, die Erweiterung bereinigt das HTML zusätzlich über eine Allowlist, und die Erweiterungsseiten verbieten Inline-Skripte per Content-Security-Policy.

## Aktionen

### Zugriff abweisen
<!-- spec-action: package.guard -->

Siehe Abschnitt „Zugriffsschutz“.

## Akzeptanzkriterien

- Angenommen `APP_ENV=production` und `SPECBRIDGE_ENABLED=true`, wenn `/_specbridge/status` aufgerufen wird, dann antwortet die App mit 404.
- Angenommen `APP_ENV=local` ohne `SPECBRIDGE_ENABLED`, wenn `/_specbridge/status` aufgerufen wird, dann antwortet die App mit 404.
- Angenommen die API ist aktiv, wenn eine Anfrage ohne `X-SpecBridge`-Header kommt, dann antwortet die API mit 400 `missing_header`.
- Angenommen die API ist aktiv, wenn eine Anfrage mit `Origin: https://evil.example` kommt, dann antwortet die API mit 403 und liest keine Datei.
- Angenommen ein Token ist gesetzt, wenn eine Anfrage ohne oder mit falschem Token kommt, dann antwortet die API mit 401.
- Angenommen jemand fordert `../.env`, `/etc/passwd`, `a\b.md`, `.git/config.md` oder `x.php` an, wenn die API antwortet, dann lautet der Code `invalid_path`, und es wird keine Datei gelesen oder geschrieben.
- Angenommen `link.md` ist ein Symlink auf eine Datei außerhalb von `.project/specs`, wenn sie gelesen oder gespeichert werden soll, dann antwortet die API mit `invalid_path`.
- Angenommen die App hat `TrimStrings` aktiv, wenn eine Spec gespeichert wird, dann kommt der Inhalt trotzdem unverändert an.
