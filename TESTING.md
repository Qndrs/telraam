# Ontwikkeltests

Vereist: PHP 8.3 of hoger. Geen Composer, WordPress-installatie of Telraam-token nodig voor de regressietests:

```powershell
php tests/run.php
```

De suite stopt met exitcode 1 bij fouten en gebruikt expliciete assertions (onafhankelijk van `zend.assertions`). WordPress HTTP, options en transients worden vervangen door test doubles; er worden geen externe requests verstuurd. De klok is gesimuleerd zodat wachttijden deterministisch worden getest.

Dekking: normalisatie van responsevormen, aliasvelden, totalen, nachtverkeer en uptime; API-invoergrenzen en foutafhandeling; maximaal één 429-retry; cachehits, verval, TTL-grenzen, gerichte en globale invalidatie; invalidatie tijdens een lopend request; gelijktijdige clients, cooldown en herstel van verlopen locks; instellingen, shortcodegrenzen, escaping en beveiliging van beheeracties.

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
