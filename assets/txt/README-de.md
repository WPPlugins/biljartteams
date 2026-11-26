# Biljartteams

- Contributors:      F.W. Dillema (info@biljartteller.nl)
- License:           GPLv3 or later
- License URI:       https://www.gnu.org/licenses/old-licenses/gpl-3.0.html

## Was Dieses Plugin Macht

Das „Biljartteams“-Plugin zeigt Biljartteams-Tabellen auf WordPress-Seiten an. Biljartteams ist ein Verwaltungssystem zur Organisation von Billard-Ligen und -Turnieren und unterstützt sowohl Einzel- als auch Mannschaftswettbewerbe. Weitere Informationen finden Sie unter: https://app.biljartmanager.nl und https://biljartteams.nl.

„Biljartteams“ ist ein Produkt von „Biljartteller“ (https://www.biljartteller.nl).

Es kann Folgendes anzeigen:

- Wettbewerbsinformationen
- Tabellenstände
- Spielerranglisten
- Ergebnisse
- Spielpläne
- Tischpläne für Turniere
- Teams und Spieler
- Spielorte
- Periodenstände
- Änderungen
- Detailseiten für Teams, Spieler und Spiele

## Voraussetzungen

Ihr WordPress-Server benötigt:

- WordPress 6.0 oder neuer
- PHP 8.1 oder neuer
- Internetzugriff vom Server auf:

```text
https://leagues.biljartmanager.nl/
```

Das Plugin benötigt keine API-Zugangsdaten.

## Externe Dienste

Das Plugin ruft veröffentlichte Liga- und Turnierdaten über die öffentliche BiljartManager-API von Biljartteller ab. Der WordPress-Server nutzt standardmäßig https://leagues.biljartmanager.nl/ oder die von der Administration konfigurierte API-Adresse.

Wenn ein Shortcode Daten oder Einstellungen benötigt und keine Antwort im Cache verfügbar ist, ruft der Server den entsprechenden API-Endpunkt mit der Aktivitäts-ID auf. Je nach Tabelle und Filtern übermittelt er auch eine Team-ID oder einen Teamnamen, eine BiljartManager-Spieler-ID, eine Spiel-ID, eine Runde oder ein Segment. Diese Angaben wählen vorhandene Datensätze aus. Das Plugin übermittelt weder Namen, E-Mail-Adresse, WordPress-Kontodaten noch die IP-Adresse des Besuchers. Die API sieht die IP-Adresse des WordPress-Servers.

Beim Öffnen eines optionalen Spielerlisten-Links, auch über einen QR-Code, wird die Aktivitäts-ID an denselben Dienst gesendet. Für die Biljartteller-Spielerliste wird auch der Name der Aktivität übermittelt. Die Anzeige des Links oder QR-Codes allein löst keinen Download aus.

Biljartteller veröffentlicht seine [allgemeinen Geschäftsbedingungen](https://www.biljartteller.nl/algemene-voorwaarden/) und seine [Datenschutzerklärung](https://www.biljartteller.nl/privacy/).

## In WordPress Installieren

1. Melden Sie sich als Administrator in WordPress an.
2. Gehen Sie zu **Plugins > Neues Plugin hinzufügen**.
3. Klicken Sie auf **Plugin hochladen**.
4. Wählen Sie `biljartteams.zip`.
5. Klicken Sie auf **Jetzt installieren**.
6. Klicken Sie auf **Plugin aktivieren**.

Nach der Aktivierung ist eine Einstellungsseite verfügbar unter:

```text
Einstellungen > Biljartteams
```

`Cache TTL` bestimmt, wie lange WordPress API-Antworten zwischenspeichert. `600` bedeutet 10 Minuten.

## Aktivitäten Konfigurieren

1. Gehen Sie zu **Einstellungen > Biljartteams**.
2. Klicken Sie auf **Aktivität hinzufügen**.
3. Geben Sie einen gut erkennbaren **Namen** ein. Diesen Namen verwenden Sie in WordPress-Shortcodes.
4. Geben Sie unter **BT-Code** die BiljartManager-ID des Wettbewerbs oder Turniers ein.
5. Lassen Sie **Teamname (optional)** leer, außer wenn die Seite nur ein Team anzeigen soll.
6. Klicken Sie auf **Änderungen speichern**.

Verwenden Sie **Aktivität hinzufügen** erneut, um einen weiteren Wettbewerb oder ein weiteres Turnier einzurichten. Bestehende Aktivitäten können direkt bearbeitet werden. Klicken Sie zum Entfernen in der entsprechenden Zeile auf **Löschen** und danach auf **Änderungen speichern**.

Klicken Sie neben einer aktuellen Aktivität auf **Archivieren**, um ihren BT-Code nach **Archivierte Aktivitäten** zu kopieren. Die aktuelle Aktivität wird dadurch weder geändert noch entfernt; aktualisieren Sie diese beim Beginn einer neuen Saison selbst. Für archivierte Aktivitäten wird kein Name eingegeben. Das Plugin lädt die Aktivitätskonfiguration und verwendet deren Werte `league` und `season` als Archivnamen.

## Debug-Einstellung

Lassen Sie **Debug** für normale Besucher ausgeschaltet.

Schalten Sie **Debug** nur während des Testens ein, wenn eine Seite nichts anzeigt. Technische API-Fehler können dann auf der öffentlichen Website sichtbar werden.

Schalten Sie **Debug** nach der Fehlersuche wieder aus.

## Eine Wettbewerbsseite Hinzufügen

Erstellen oder bearbeiten Sie eine WordPress-Seite.

Fügen Sie diesen Shortcode ein:

```text
[biljartteams name="Main Competition"]
```

Dies zeigt die Ergebnistabelle an.

Um Navigationslinks über der Tabelle hinzuzufügen, verwenden Sie:

```text
[biljartteams_nav]

[biljartteams name="Main Competition"]
```

Besucher können dann zwischen den verfügbaren Tabellen wechseln.

## Eine Archivseite Hinzufügen

Erstellen Sie eine WordPress-Seite für das Archiv und fügen Sie Folgendes ein:

```text
[biljartteams_archive]
```

Die Seite listet alle konfigurierten archivierten Aktivitäten auf. Ein Klick öffnet die Ergebnisse und die Tabellennavigation der Aktivität auf derselben Seite. BT-Codes können Sie unter **Einstellungen > Biljartteams > Archivierte Aktivitäten** hinzufügen oder entfernen.

## Eine Bestimmte Tabelle Anzeigen

Sie können eine bestimmte Tabelle anzeigen, indem Sie die Option `tabelle` hinzufügen:

```text
[biljartteams name="Main Competition" tabelle="teamranking"]
```

Unterstützte Tabellenwerte sind:

```text
stats
results
schedule
teamranking
playerranking
periods
teams
locations
changes
team
player
result
```

Normalerweise sollten Sie nur diese Werte direkt auf Seiten platzieren:

```text
stats
results
schedule
teamranking
playerranking
periods
teams
locations
changes
```

Die Ansichten `team`, `player` und `result` werden normalerweise durch Links in anderen Tabellen geöffnet.

## Direkt Einen BT-Code Verwenden

Wenn Sie nicht zuerst einen Wettbewerb konfigurieren möchten, können Sie direkt einen BT-Code verwenden:

```text
[biljartteams bt-code="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx"]
```

Für normale Redakteure sind konfigurierte Wettbewerbsnamen einfacher zu verwalten.

## Empfohlener Seitenaufbau

Für eine normale Wettbewerbsseite:

```text
[biljartteams_nav]

[biljartteams name="Main Competition"]
```

Für eine nach Verein gefilterte Seite:

```text
[biljartteams_nav]

[biljartteams name="BC Delft"]
```

Für zwei Wettbewerbe auf einer Seite verwenden Sie bei `fuer` und `name` denselben Wettbewerbsnamen:

```text
[biljartteams_nav fuer="Main Competition"]

[biljartteams name="Main Competition"]

[biljartteams_nav fuer="BC Delft"]

[biljartteams name="BC Delft"]
```

## Diagramme

Das Plugin zeigt Diagramme für Team-, Spieler- und Spielergebnisansichten an.

Biljartteams lädt Chart.js automatisch auf Seiten, auf denen der `[biljartteams]` Tabellen-Shortcode verwendet wird. Sie müssen kein zusätzliches Plugin installieren und keine Script-Tags in WordPress einfügen.

Tabellen werden weiterhin normal angezeigt, wenn Chart.js nicht geladen werden kann. In diesem Fall fehlen nur die Diagramme.

## Das Plugin Aktualisieren

Um eine neuere Version zu installieren:

1. Erstellen Sie eine Sicherung der WordPress-Website.
2. Notieren Sie die Aktivitäten, die derzeit unter **Einstellungen > Biljartteams** aufgeführt sind.
3. Gehen Sie zu **Plugins**.
4. Deaktivieren Sie das alte Biljartteams-Plugin.
5. Löschen Sie das alte Biljartteams-Plugin.
6. Laden Sie das neue `biljartteams.zip` hoch.
7. Aktivieren Sie das Plugin.
8. Prüfen Sie **Einstellungen > Biljartteams** und bestätigen Sie, dass die Einstellungen noch vorhanden sind.

WordPress behält Plugin-Optionen nach dem Löschen eines Plugins normalerweise bei, aber eine vorherige Sicherung ist sicherer.

## Fehlerbehebung

Wenn auf der Seite nichts angezeigt wird:

1. Prüfen Sie, ob der Shortcode genau den konfigurierten Wettbewerbsnamen verwendet.
2. Prüfen Sie, ob der BT-Code korrekt ist.
3. Gehen Sie zu **Einstellungen > Biljartteams**.
4. Schalten Sie **Debug** ein.
5. Laden Sie die Seite neu.
6. Kopieren Sie sichtbare Fehlermeldungen für den Entwickler.
7. Schalten Sie **Debug** wieder aus.

Wenn Tabellen erscheinen, aber keine Diagramme:

- Prüfen Sie, ob die Website externe JavaScript- oder CDN-Dateien blockiert.
- Leeren Sie ein eventuell vorhandenes Cache-Plugin und laden Sie die Seite neu.
- Die Tabellen funktionieren weiterhin, auch wenn Diagramme nicht geladen werden können.

Wenn Beschriftungen so aussehen:

```text
[missing: key]
```

Dann fehlt in der API-Antwort ein Übersetzungsschlüssel. Das ist beabsichtigt und hilft, unvollständige API-Daten zu erkennen.

## Segmente (Erweitert)

Aktivitäten mit Gruppen, Vorrunden oder Play-offs können mehrere Spielsegmente veröffentlichen. Die Tabellen `results`, `schedule` und `teamranking` zeigen standardmäßig alle Segmente in der richtigen Reihenfolge an und fügen Links zur Auswahl eines einzelnen Segments hinzu. Bei bestehenden Aktivitäten ohne Segmente bleibt die bisherige Darstellung unverändert.

Unterstützte Segmentschlüssel sind `main`, `poule_1` bis `poule_8`, `preround_1` bis `preround_8` und `playoffs`. Mit `all` werden alle Segmente angezeigt.

Ein Shortcode kann anfangs auf ein Segment beschränkt werden:

```text
[biljartteams name="Main Competition" tabelle="results" segment="poule_1"]
```

Besucher können dieselbe Auswahl über die URL treffen, zum Beispiel `?segment=playoffs`. Wenn eine Seite mehrere Biljartteams-Shortcodes enthält, verwendet das Plugin automatisch den jeweiligen Wettbewerbsnamen, um die Blöcke getrennt zu halten. Für `name="Main Competition"` lautet der entsprechende URL-Parameter beispielsweise `bt_maincompetition_segment=poule_2`; dadurch beeinflusst die Segmentauswahl keine anderen Blöcke.

## Eigene Schlüssel (Erweitert)

Normalerweise benötigen Sie keinen `schluessel`. Ein eigener Schlüssel ist nützlich, wenn derselbe Wettbewerb mehrmals auf einer Seite steht, wenn zwei Wettbewerbsnamen vereinfacht denselben Wert ergeben oder wenn bestehende Seiten bereits Schlüssel verwenden.

Verbinden Sie in diesem Fall `fuer` mit demselben Wert wie `schluessel`:

```text
[biljartteams_nav fuer="haupt"]

[biljartteams name="Main Competition" schluessel="haupt"]

[biljartteams_nav fuer="club"]

[biljartteams name="BC Delft" schluessel="club"]
```

Für `schluessel="haupt"` verwendet das Plugin URL-Parameter wie `haupt_tabelle` und `bt_haupt_segment`.

## Das Plugin In Diesem Repository Prüfen

Vom Stammverzeichnis des Repositorys aus kann ein Entwickler ausführen:

```sh
php tests/smoke-render.php
```

Dies prüft, ob alle fixture-basierten Renderer eine Ausgabe erzeugen.
