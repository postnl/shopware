# 5.0.3
- Een probleem met de berekening van verzendkosten is verholpen dat van invloed was op Shopware 6.7.11 en hoger.

# 5.0.2
- Probleem met de logger opgelost dat van invloed was op Shopware 6.7.12 en hoger.

# 5.0.1
- API-client bijgewerkt naar 2.0.14
- Probleem in de admin opgelost waardoor de kolommen in het besteloverzicht niet correct werden weergegeven
- Lost een conflict op tussen normale zendingen en pickup points. De zending wordt niet meer vertraagd als er eerst een uitgestelde zending was geselecteerd.

# 5.0.0
#### Shopware compatibiliteit update
- Deze versie is compatibel met Shopware 6.7.0 en hoger.

# 4.2.0
- [Toegankelijkheid] Adresvermelding toegevoegd bij gebruik van een schermlezer.
- Weergave van leveringsdatum in het beheer bijgewerkt.
- Track & trace-url in e-mails bijgewerkt.
- Optie toegevoegd om maximaal 20 afhaalpunten weer te geven.
- Retourneringsoptie ‘Heen- en teruglabel’ verwijderd.
- Weergave van afhaalpunten in de winkel verbeterd.
- Diverse kleine verbeteringen.

# 4.1.0
#### Nieuwe functies
- Nieuwe retouropties toegevoegd:
  - Een verzendlabel kan ook meteen als retourlabel gebruikt worden.
  - Handmatig genereren van retourlabels toegevoegd.
  - Nederlandse retouradressen kunnen nu een gewoon adres zijn in plaats van een antwoordnummer.

#### Bugfixes
- Ontbrekende winkelwagengegevens 
- Verbeterde compatibiliteit met Shopware Commercial plugin

# 4.0.1
- Probleem opgelost bij het opnieuw installeren van de plugin na een update naar 4.x

# 4.0.0
#### Shopware compatibiliteit update
- Deze versie is compatibel met Shopware 6.6.0 en hoger.

#### Nieuwe functies
- Extra headers toegevoegd aan de API-aanroepen. Hierdoor kunnen we betere ondersteuning bieden door de gebruikte Shopware en plugin versies te monitoren.

# 3.1.2
- Er is een incompatibiliteit ontdekt met het retourmanagementgedeelte van de Shopware Commercial plugin, waardoor het PostNL besteloverzicht niet meer werkt. Er is een workaround geïmplementeerd
- (Minor) Ontbrekende afbeeldingen in de plugin configuratie opgelost

# 3.1.1
- Problemen met het bewerken van bestellingen in de administratie opgelost

# 3.1.0
- Nieuwe België naar Nederland-producten toegevoegd voor verzend- en afhaalpunten
- Een ID/leeftijdscontroleoptie toegevoegd voor verzend- en afhaalpunten in Nederland
- Probleem verholpen waarbij de locatiecode van het afhaalpunt niet werd opgeslagen in de bestelling. Dit betrof alle 3.0 versies.
- Verhelpt een probleem waarbij bij het wijzigen van de verzendmethode in de administratie altijd NL werd geselecteerd als het land van de afzender
- Ondersteuning toegevoegd voor MariaDB-versies ouder dan 10.5.2
  - Als je al geprobeerd hebt de plugin te installeren op een oudere MariaDB versie, neem dan deze stappen om de plugin gegevens te verwijderen voordat je probeert de nieuwe versie te installeren:
    - Verwijder elke database tabel die begint met `postnl_` uit de database
    - Verwijder alle items uit de `migratie` database tabel waar het `klasse` veld begint met `PostNL\Shopware6`.
    - Optioneel: Verwijder eerst de oude plugin bestanden en ververs de plugin lijst in de admin

# 3.0.2
- Probleem verholpen waarbij geselecteerde afleverdata of afhaalpunten niet werden opgeslagen.
- Afleverdatum en verzenddatum weer toegevoegd aan de admin order detailpagina.

# 3.0.1
- Meerdere kleine bugfixes

# 3.0.0
#### Shopware compatibiliteit update
- Deze versie is compatibel met Shopware 6.5.2 en hoger.

#### Oplossingen
- Probleem verholpen waarbij geen standaardproduct werd geselecteerd tijdens het afrekenen.
- Probleem verholpen waarbij de verzenddatum en de gekozen leverdatum niet werden weergegeven in de administratie.

#### Bekende problemen
- In Shopware versies lager dan 6.5.5.0 zijn de PostNL iconen niet beschikbaar in de administratie. Dit is alleen een cosmetisch probleem en heeft geen invloed op de functionaliteit.

# 2.0.0
#### Nieuwe functies
- Bezorgdatumselectie toegevoegd in de checkout, inclusief avondlevering.
  - Configureer deze in de instellingen van de plugin.
- Nieuwe Europese en internationale verzendopties toegevoegd.
  - GlobalPack is vervangen.

# 1.2.3
- Lost een probleem op waarbij niet-verplichte velden verplicht worden bij het selecteren van een ander land dan Nederland tijdens de registratie.
- Een bug waarbij bepaalde kaarten niet worden getoond op de order detail pagina in de administratie bij het openen van een niet-PostNL order is verholpen.

# 1.2.2
- Lost een probleem op met adressen wanneer het verzendadres verschilt van het factuuradres.
- Lost een probleem op waarbij e-mails niet konden worden verzonden als er geen bestelgegevens waren (bijv. wachtwoordherstel)

# 1.2.1
- Lost een probleem op met custom fields op het geselecteerde verzendadres (Met dank aan Mitchel van Vliet en Robbert de Smit @ DutchDrops)

# 1.2.0
- Adressen van afhaalpunten worden nu opgeslagen als verzendadres bij het selecteren van een afhaalpunt
  - Het oorspronkelijk geselecteerde afleveradres is nog steeds beschikbaar op de bestelling
# 1.1.0
#### Belgische release
- Productcodes voor het verzenden vanuit België zijn toegevoegd.

#### Bugfixes
- Lost een probleem op waarbij, na het invoeren van een ongeldig Nederlands adres en vervolgens overschakelen naar een ander land, de klantenregistratie niet kon worden voltooid.

# 1.0.0
#### Eerste release
- Gemakkelijk zendingen aanmelden bij PostNL.
- Eenvoudig de verzendlabels afdrukken.
- Gebruik één van de vele verzendmethodes van PostNL (o.a. brievenbuspakje, verzekerd verzenden).
- Verstuur je pakketten gemakkelijk naar België, Europa en de rest van de wereld.
- Adresvalidatie voor Nederlandse adressen.
- Laat jouw klanten kiezen of zij het pakket thuis willen ontvangen of ophalen bij een PostNL-punt in de buurt.
- Deel eenvoudig het retourlabel met jouw klanten.
- Kies in welk formaat verzendlabel geprint worden (A4 of A6).
- Activeer alternatieve verzendmethode boven een bepaald orderbedrag.
