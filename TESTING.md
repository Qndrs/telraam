# Ontwikkeltests

Vereist: PHP 8.3 of hoger. Geen Composer, WordPress-installatie of Telraam-token nodig voor de regressietests:

```powershell
php tests/run.php
```

De suite stopt met exitcode 1 bij fouten en gebruikt expliciete assertions (onafhankelijk van `zend.assertions`). WordPress HTTP, options en transients worden vervangen door test doubles; er worden geen externe requests verstuurd. De klok is gesimuleerd zodat wachttijden deterministisch worden getest.

De tests controleren onder meer de veldnamen en richtingen in API v2, de koppeling met `dates`, ongeldige antwoorden, ontbrekende waarden, nulmetingen en zomertijd. Een test met 2.160 uur controleert of alle uren van een rapport van 90 dagen precies één keer meetellen. De overige tests controleren onder meer de cache, het blokkeren van gelijktijdige verzoeken, de eenmalige 429-herhaling, de beheeracties en de shortcodes.

Lint alle bijgehouden PHP-bestanden plus nieuwe testbestanden vóór een commit:

```powershell
$files = @((git ls-files '*.php') + (Get-ChildItem tests -Filter '*.php' | ForEach-Object { $_.FullName })) | Sort-Object -Unique
foreach ($file in $files) { php -l $file; if ($LASTEXITCODE -ne 0) { throw "PHP lint failed: $file" } }
```

## Database-integratie

Gebruik een tijdelijke WordPress-/MySQL-installatie met PHP `mysqli` en rechten om een testtabel aan te maken en te verwijderen:

```powershell
$env:WP_LOAD_PATH = 'D:/pad/naar/test-wordpress/wp-load.php'
php tests/integration.php
```

Deze test gebruikt twee echte databaseverbindingen en een unieke tijdelijke options-tabel. Hij controleert exclusieve verwerving, cooldown, verlopen locks en bescherming tegen een oude eigenaar. De tabel wordt in `finally` verwijderd. De test doet geen Telraam-aanroepen en raakt de gewone plugininstellingen en caches niet.

GitHub Actions draait lint en regressietests met PHP 8.3 en 8.4, plus de database-integratietest met WordPress 6.5 (de minimumversie) en MySQL 8.0. De workflow is pas geverifieerd zodra hij op GitHub daadwerkelijk heeft gedraaid.

Voor publicatie blijven Plugin Check en een handmatige smoke-test van instellingen en shortcode op een WordPress-testsite nodig. Test doubles vervangen deze controles niet. Tests en CI-configuratie worden via `.gitattributes` buiten `git archive` gehouden; neem ze ook niet mee bij handmatige releasepakketten.

## Praktijktest van 0.4.0

1. Noteer op de testsite voor de update de versie en het segment. Bewaar de zichtbare uurregels met de UTC-tijden uit de `datetime`-attributen. Noteer geen API-token.
2. Vervang de plugin op de testsite door het installatiepakket en controleer versie 0.4.0, activatie, tokenstatus, standaardsegment, periode en cacheduur.
3. Gebruik de ingebouwde verbindingstest. Controleer de melding en het aantal uren. Gebruik bij een geldige lege reeks een actief segment voor de inhoudelijke vergelijking.
4. Vergelijk bij een tabel de rijen met dezelfde UTC-tijd vóór en na de update. Controleer voetgangers, tweewielers, auto's, zwaar verkeer, nachtverkeer en uptime. Onderzoek verschillen per uur. Houd rekening met afronding, nieuwe metingen en gewijzigde weging door Telraam.
5. Bekijk een voorbeeld met `[qndrs_telraam_segment days="15" view="table" rows="all"]` zonder de testpagina te publiceren. Controleer de overgang tussen beide deelperioden, de nieuwste rij bovenaan en het gedrag bij een tweede weergave.
6. Controleer ook een overzicht van 90 dagen. De eerste weergave vraagt zeven deelperioden op. Controleer na afloop dat de bestaande pagina's en de instellingen intact zijn.

Bij problemen kan de vorige distributie van WordPress.org worden teruggezet. De optie voor het ingestelde token en de shortcode blijven gelijk. Gebruik deze terugval alleen zolang de v1-API beschikbaar is.

## Shortcodevoorbeelden en Nederlandse vertaling

De regressietests controleren de vijf letterlijke shortcodes, de knoptypen, het vaste segment-ID en het uitblijven van API-aanvragen bij het tonen van de voorbeelden. Controleer bij wijzigingen ook het script en de vertaling met Node.js en GNU gettext.

```sh
node --check assets/js/admin-examples.js
msgcmp translations/qndrs-traffic-display-for-telraam-nl_NL.po languages/qndrs-traffic-display-for-telraam.pot
msgfmt --check --statistics -o /dev/null translations/qndrs-traffic-display-for-telraam-nl_NL.po
```

Gebruik op de testsite de aangepaste locatie van Loco Translate voor het Nederlandse PO-bestand. Laat de systeemvertaling staan. Het pluginpakket bevat alleen het POT-sjabloon.

1. Open de instellingen in het Nederlands. Controleer de opgeslagen waarden en de melding na de API-test.
2. Kopieer elk voorbeeld. Controleer of aanhalingstekens behouden blijven en of er geen instellingen worden opgeslagen. Bij geweigerde klembordtoegang moet de code geselecteerd zijn en een kopieerinstructie verschijnen.
3. Plak de voorbeelden als losse shortcodeblokken in een lokale testpagina. Controleer de standaardwaarden, de eigen titel, de twee tabellen en de verborgen titel. De rijlimiet heeft geen invloed op de totalen.
4. Controleer op een lokale installatie dat na een wijziging van het standaardsegment alleen het geplakte voorbeeld met een expliciet ID hetzelfde segment blijft gebruiken.
