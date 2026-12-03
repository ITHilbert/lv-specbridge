# Routenzuordnung

Das Package ermittelt zu einer Seiten-URL die Laravel-Route und die ihr zugeordnete Feature-Spec ([Spec-Format](../spec-format.md#spec-arten)). Die Zuordnung ist immer ausdrücklich angegeben und wird nicht aus Datei- oder URL-Namen erraten.

## Zuordnung per Route-Makro

```php
Route::get('/kunden', [CustomerController::class, 'index'])
    ->name('customers.index')
    ->spec('features/kunden/verwalten.md');

Route::get('/kunden/{customer}/bearbeiten', [CustomerController::class, 'edit'])
    ->name('customers.edit')
    ->spec('features/kunden/verwalten.md');
```

- Der Pfad ist relativ zu `.project/specs/`.
- Das Makro speichert den Pfad in den Metadaten der Route. Er wird weder zum Routenparameter noch zum Controller-Argument und übersteht `php artisan route:cache`.
  *Hintergrund:* Der Vorschlag `->defaults('spec', …)` scheidet aus. Defaults werden zu Routenparametern, landen in Controller-Argumenten namens `$spec` und kollidieren mit echten `{spec}`-Platzhaltern.
- Mehrere Routen dürfen auf dieselbe Spec zeigen. Das ist der Normalfall: Liste, Bearbeiten und Löschen gehören meist zu einem Feature.
- Zugeordnet werden Feature-Specs (`features/…`). Zeigt eine Zuordnung auf eine Global- oder Domain-Spec, funktioniert sie, aber `specbridge:check` warnt.
- Das Makro ist immer verfügbar, auch wenn SpecBridge nicht aktiv ist. Voraussetzung: Das Package ist als `require` installiert ([Installation](installation.md)).

## Zuordnung per Zuordnungsdatei

Für Routen, deren Definition man nicht ändern kann (Fremdpakete wie `ithilbert/customers`), und für Projekte, in denen das Package nur als `require-dev` installiert ist:

`.project/specs/routes.json`

```json
{
    "customer.index": "features/kunden/verwalten.md",
    "customer.edit": "features/kunden/verwalten.md"
}
```

- Schlüssel ist der Routenname, Wert der Spec-Pfad.
- Das Makro hat Vorrang vor der Datei.
- Das Package schreibt neue Einträge selbst, wenn eine Spec über die Erweiterung angelegt wird ([Spec anlegen](../erweiterung/spec-anlegen.md)). Bestehende Einträge überschreibt es dabei nie.
- Die Datei ist keine Spec und lässt sich nicht im Editor öffnen. Sie darf von Hand und von KI-Agenten bearbeitet werden.
- Unbenannte Routen lassen sich nur per Makro zuordnen.
- Arbeitet die Instanz mit [Arbeitskopie](spec-api.md#arbeitskopie), gilt die `routes.json` der Arbeitskopie. Eine dort neu angelegte Zuordnung wirkt also sofort auf der Instanz.

## Seite auflösen

Die Erweiterung schickt die URL des Tabs an das Package. Das Package:

1. sucht die passende Route über das Routen-Matching von Laravel (Pfad, Methode, Domain, Platzhalter-Bedingungen),
2. führt dabei **keine** Middleware, keinen Controller und kein Model-Binding aus, löst also keine Datenbankabfragen und keine Seiteneffekte aus,
3. liefert Routenname, URI, Methoden, Controller und die zugeordnete Spec samt Herkunft (Makro oder Datei) und ob die Datei existiert.

Ergebnisse:

| Fall | Antwort |
|---|---|
| Route mit gültiger Zuordnung | Spec-Pfad, `exists: true/false` |
| Route ohne Zuordnung | `no_mapping`, Routenname und Hinweis, wie man zuordnet |
| Zuordnung mit ungültigem Pfad (z. B. `../x.md`) | `invalid_mapping` mit Begründung |
| Keine Route passt | Fehler `route_not_found` |
| Fallback-Route (`Route::fallback`) | wie eine normale Route, gekennzeichnet als Fallback |

## Seitenliste

`php artisan specbridge:routes` listet alle Seiten-Routen (benannte GET-Routen mit HTML-Antwort, ohne API-, Asset- und Package-interne Routen) mit Name, URI, Controller, View soweit ermittelbar, und Zuordnung. `--missing` zeigt nur Seiten ohne Spec, `--json` liefert maschinenlesbar. Grundlage für die [Bestandsaufnahme](../bestandsaufnahme.md).

## Prüfbefehl

`php artisan specbridge:check` meldet

- Zuordnungen auf Dateien, die fehlen (Fehler),
- ungültige Spec-Pfade (Fehler),
- Einträge in `routes.json` für Routen, die es nicht gibt (Warnung),
- doppelte Aktions-IDs mit allen Fundstellen (Fehler),
- Routen-Tabellen in Specs, deren Angaben nicht mehr zur Route passen (Warnung),
- Specs außerhalb von `global/`, `domain/` und `features/`, z. B. Reste der alten Struktur wie `kunden/_modul.md` (Warnung),
- Zuordnungen auf Global- oder Domain-Specs statt auf eine Feature-Spec (Warnung),
- Links auf Specs, die es nicht gibt, mit Datei und Zeile (Warnung),
- mit `--ungeprueft`: Specs mit `<!-- spec-status: ungeprueft -->` (Hinweis).

Der Befehl endet bei Fehlern mit einem Exit-Code ungleich 0 und eignet sich damit für CI und Git-Hooks.

## Aktionen

### Seite auflösen
<!-- spec-action: package.resolve -->

Siehe Abschnitt „Seite auflösen“.

### Zuordnung prüfen
<!-- spec-action: package.check -->

Siehe Abschnitt „Prüfbefehl“.

## Akzeptanzkriterien

- Angenommen `customers.edit` hat `->spec('features/kunden/verwalten.md')`, wenn `/kunden/123/bearbeiten` und `/kunden/456/bearbeiten` aufgelöst werden, dann liefern beide `features/kunden/verwalten.md`.
- Angenommen eine Route hat den Platzhalter `{spec}` und zusätzlich `->spec('a.md')`, wenn die Seite aufgerufen wird, dann erhält der Controller den echten Wert aus der URL.
- Angenommen eine Route steht sowohl mit Makro als auch in `routes.json`, wenn sie aufgelöst wird, dann gilt das Makro.
- Angenommen eine Route hat keine Zuordnung, wenn sie aufgelöst wird, dann antwortet das Package mit `no_mapping` und nennt den Routennamen.
- Angenommen die Zuordnung lautet `../../.env`, wenn sie aufgelöst wird, dann antwortet das Package mit `invalid_mapping`, und es wird keine Datei gelesen.
- Angenommen die Routen sind mit `route:cache` gecacht, wenn eine Seite aufgelöst wird, dann funktioniert die Zuordnung per Makro unverändert.
- Angenommen ein Controller würde beim Aufruf einen Datensatz löschen, wenn seine URL aufgelöst wird, dann wird der Controller nicht ausgeführt.
- Angenommen eine Zuordnung zeigt auf eine fehlende Datei, wenn `specbridge:check` läuft, dann meldet der Befehl einen Fehler und endet mit Exit-Code 1.
