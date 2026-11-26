# Biljartteams

- Contributors:      F.W. Dillema (info@biljartteller.nl)
- License:           GPLv3 or later
- License URI:       https://www.gnu.org/licenses/old-licenses/gpl-3.0.html

## Wat Deze Plugin Doet

De Biljartteams-plugin toont Biljartteams tabellen op WordPress-pagina's. Biljartteams is een managementsysteem voor het organiseren van biljartcompetities en toernooien en ondersteund zowel persoonlijke als teams competities. Meer informatie vind u op: https://app.biljartmanager.nl en https://biljartteams.nl. 

Biljartteams is een product van Biljartteller (https://www.biljartteller.nl). 

De plugin kan het volgende tonen:

- competitie-informatie
- standen
- spelersranglijsten
- uitslagen
- programma's
- tafelindelingen voor toernooien
- teams en spelers
- speellocaties
- periodestanden
- wijzigingen
- detailpagina's voor teams, spelers en wedstrijden

Alle competitieteksten en labels komen uit de BiljartManager API.


## Vereisten

Uw WordPress-server heeft het volgende nodig:

- WordPress 6.0 of nieuwer
- PHP 8.1 of nieuwer
- internettoegang vanaf de server naar:

```text
https://leagues.biljartmanager.nl/
```

De plugin heeft geen API-inloggegevens nodig.

## Externe diensten

De plugin haalt gepubliceerde competitie- en toernooigegevens op via de openbare BiljartManager-API van Biljartteller. De WordPress-server gebruikt standaard https://leagues.biljartmanager.nl/ of het API-adres dat de beheerder heeft ingesteld.

Als een shortcode gegevens of instellingen nodig heeft en er geen bruikbaar antwoord in de cache staat, vraagt de server het juiste API-eindpunt op met het activiteit-ID. Afhankelijk van de tabel en filters stuurt de server ook een team-ID of teamnaam, BiljartManager-speler-ID, wedstrijd-ID, ronde of segment mee. Deze parameters verwijzen naar bestaande gegevens. De plugin stuurt geen naam, e-mailadres, WordPress-accountgegevens of IP-adres van de bezoeker mee. De API ziet het IP-adres van de WordPress-server.

Wie een optionele spelerslijstlink opent, eventueel via de QR-code, stuurt het activiteit-ID naar dezelfde dienst. Voor de Biljartteller-lijst wordt ook de naam van de activiteit meegestuurd. Alleen het tonen van de link of QR-code start geen download.

Biljartteller publiceert zijn [algemene voorwaarden](https://www.biljartteller.nl/algemene-voorwaarden/) en [privacyverklaring](https://www.biljartteller.nl/privacy/).

## Installeren In WordPress

1. Log in op WordPress als beheerder.
2. Ga naar **Plugins > Nieuwe plugin toevoegen**.
3. Klik op **Plugin uploaden**.
4. Kies `biljartteams.zip`.
5. Klik op **Nu installeren**.
6. Klik op **Plugin activeren**.

Na activering is er een instellingenpagina beschikbaar via:

```text
Instellingen > Biljartteams
```

## Activiteiten Configureren

1. Ga naar **Instellingen > Biljartteams**.
2. Klik op **Activiteit toevoegen**.
3. Vul een herkenbare **Naam** in. Deze naam gebruikt u in WordPress-shortcodes.
4. Vul bij **BT-code** de BiljartManager-ID van de competitie of het toernooi in.
5. Laat **Teamnaam (optioneel)** leeg, behalve wanneer de pagina alleen één team moet tonen.
6. Klik op **Wijzigingen opslaan**.

Gebruik **Activiteit toevoegen** opnieuw om nog een competitie of toernooi toe te voegen. Bestaande activiteiten kunt u direct bewerken. Klik bij een activiteit op **Verwijderen** en daarna op **Wijzigingen opslaan** om deze te verwijderen.

Klik bij een huidige activiteit op **Archiveer** om de BT-code naar **Gearchiveerde activiteiten** te kopiëren. De huidige activiteit wordt hierdoor niet aangepast of verwijderd; werk die zelf bij met de nieuwe BiljartManager-ID wanneer een nieuw seizoen begint. Voor een gearchiveerde activiteit voert u geen naam in. De plugin haalt de activiteitconfiguratie op en gebruikt de waarden `league` en `season` als archiefnaam.

## Debug-instelling

Laat **Debug** uitgeschakeld voor normale bezoekers.

Schakel **Debug** alleen in tijdens het testen als een pagina niets toont. Er kunnen technische API-fouten op de voorkant van de website worden getoond.

Schakel **Debug** na het oplossen van problemen weer uit.

## Een Competitiepagina Toevoegen

Maak of bewerk een WordPress-pagina.

Voeg deze shortcode toe:

```text
[biljartteams naam="Main Competition"]
```

Dit toont de uitslagentabel.

Gebruik dit om navigatielinks boven de tabel toe te voegen:

```text
[biljartteams_nav]

[biljartteams naam="Main Competition"]
```

Bezoekers kunnen dan tussen de beschikbare tabellen klikken.

## Een Archiefpagina Toevoegen

Maak een WordPress-pagina voor het archief en voeg toe:

```text
[biljartteams_archive]
```

De pagina toont alle geconfigureerde gearchiveerde activiteiten. Na een klik worden de uitslagen en tabelnavigatie van die activiteit op dezelfde pagina geopend. U kunt BT-codes toevoegen en verwijderen via **Instellingen > Biljartteams > Gearchiveerde activiteiten**.

## Een Specifieke Tabel Tonen

U kunt een specifieke tabel tonen door de optie `tabel` toe te voegen:

```text
[biljartteams naam="Main Competition" tabel="teamranking"]
```

Ondersteunde tabelwaarden zijn:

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

Meestal plaatst u alleen deze waarden direct op pagina's:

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

De weergaven `team`, `player` en `result` worden normaal geopend door op links in andere tabellen te klikken.

## Rechtstreeks Een BT-Code Gebruiken

Als u niet eerst een competitie wilt configureren, kunt u rechtstreeks een BT-code gebruiken:

```text
[biljartteams bt-code="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx"]
```

Voor gewone redacteuren zijn geconfigureerde competitienamen gemakkelijker te beheren.

## Aanbevolen Paginaopzet

Voor een normale competitiepagina:

```text
[biljartteams_nav]

[biljartteams naam="Main Competition"]
```

Voor een club-gefilterde pagina:

```text
[biljartteams_nav]

[biljartteams naam="BC Delft"]
```

Voor twee competities op één pagina gebruikt u bij `voor` gewoon dezelfde competitienaam als bij `naam`:

```text
[biljartteams_nav voor="Main Competition"]

[biljartteams naam="Main Competition"]

[biljartteams_nav voor="BC Delft"]

[biljartteams naam="BC Delft"]
```

## Grafieken

De plugin toont grafieken voor team-, speler- en wedstrijduitslagweergaven.

Biljartteams laadt Chart.js automatisch op pagina's waar de `[biljartteams]` tabel-shortcode wordt gebruikt. U hoeft geen extra plugin te installeren en geen script-tags in WordPress te plakken.

Tabellen worden nog steeds normaal getoond als Chart.js niet kan worden geladen. In dat geval ontbreken alleen de grafieken.

## De Plugin Bijwerken

Om een nieuwere versie te installeren:

1. Maak een back-up van de WordPress-site.
2. Noteer de activiteiten die momenteel onder **Instellingen > Biljartteams** staan.
3. Ga naar **Plugins**.
4. Deactiveer de oude Biljartteams-plugin.
5. Verwijder de oude Biljartteams-plugin.
6. Upload de nieuwe `biljartteams.zip`.
7. Activeer de plugin.
8. Controleer **Instellingen > Biljartteams** en bevestig dat de instellingen nog aanwezig zijn.

WordPress bewaart pluginopties normaal gesproken na het verwijderen van een plugin, maar eerst een back-up maken is veiliger.

## Problemen Oplossen

Als er niets op de pagina verschijnt:

1. Controleer of de shortcode exact de geconfigureerde competitienaam gebruikt.
2. Controleer of de BT-code correct is.
3. Ga naar **Instellingen > Biljartteams**.
4. Schakel **Debug** in.
5. Laad de pagina opnieuw.
6. Kopieer eventuele zichtbare foutmeldingen voor de ontwikkelaar.
7. Schakel **Debug** weer uit.

Als tabellen verschijnen maar grafieken niet:

- Controleer of de site externe JavaScript- of CDN-bestanden blokkeert.
- Wis eventuele cache-plugin en laad de pagina opnieuw.
- De tabellen blijven werken, ook als grafieken niet kunnen worden geladen.

Als labels er zo uitzien:

```text
[missing: key]
```

Dan ontbreekt er een vertaalsleutel in het API-antwoord. Dit is bewust zo en helpt om onvolledige API-gegevens op te sporen.

## Segmenten (Geavanceerd)

Activiteiten met poules, voorrondes of play-offs kunnen meerdere wedstrijdsegmenten publiceren. De tabellen `results`, `schedule` en `teamranking` tonen standaard alle segmenten in de juiste volgorde en voegen links toe waarmee de bezoeker één segment kan kiezen. Voor activiteiten zonder segmenten verandert de bestaande weergave niet.

De mogelijke segmentcodes zijn `main`, `poule_1` tot en met `poule_8`, `preround_1` tot en met `preround_8` en `playoffs`. Met `all` worden alle segmenten getoond.

U kunt een shortcode vooraf op één segment instellen:

```text
[biljartteams naam="Hoofdcompetitie" tabel="results" segment="poule_1"]
```

Een bezoeker kan hetzelfde via de URL kiezen, bijvoorbeeld `?segment=playoffs`. Bij meerdere Biljartteams-shortcodes op één pagina gebruikt de plugin automatisch de competitienaam om de blokken gescheiden te houden. Voor `naam="Main Competition"` is de URL-parameter bijvoorbeeld `bt_maincompetition_segment=poule_2`; zo beïnvloedt een segmentkeuze de andere blokken niet.

## Eigen Sleutels (Geavanceerd)

Normaal hoeft u geen `sleutel` te gebruiken. Een eigen sleutel is nuttig als dezelfde competitie meerdere keren op één pagina staat, als twee competitienamen na vereenvoudiging hetzelfde worden, of voor bestaande pagina's die al sleutels gebruiken.

Koppel de waarde van `voor` dan aan dezelfde waarde in `sleutel`:

```text
[biljartteams_nav voor="hoofd"]

[biljartteams naam="Main Competition" sleutel="hoofd"]

[biljartteams_nav voor="club"]

[biljartteams naam="BC Delft" sleutel="club"]
```

Voor `sleutel="hoofd"` gebruikt de plugin URL-parameters zoals `hoofd_tabel` en `bt_hoofd_segment`.

## De Plugin In Deze Repository Controleren

Vanaf de root van de repository kan een ontwikkelaar uitvoeren:

```sh
php tests/smoke-render.php
```

Dit controleert of alle renderers met fixtures uitvoer produceren.
