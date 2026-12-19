# Qndrs Traffic Display for Telraam - Projectstate

Laatste update: 2026-12-19

## Release 0.4.1 op 19 december 2026

- De goedgekeurde [broncommit `9b06e01`](https://github.com/Qndrs/telraam/commit/9b06e0193b64343b825bb2657b61f34b34a5b395) bevat de overstap naar Telraam API v2 en vijf kopieerbare shortcodevoorbeelden.
- WordPress.org SVN bevat [trunk in r3878827](https://plugins.trac.wordpress.org/changeset/3878827/) en [tag 0.4.1 in r3878830](https://plugins.trac.wordpress.org/changeset/3878830/). De tag is rechtstreeks uit die trunk-revisie gekopieerd. Er is geen tussentag voor 0.4.0.
- De geteste installatie-zip heeft SHA-256 `9bd50d604c108263a5392cb9bdd26c521a213c5610fda55d8a09d55791663c32`. Alle 22 bestanden uit de zip, Git, trunk en een verse export van de SVN-tag komen volgens SHA-256 overeen.
- De [pluginpagina](https://wordpress.org/plugins/qndrs-traffic-display-for-telraam/) en de WordPress.org-API tonen versie 0.4.1, de nieuwe changelog en compatibiliteit tot WordPress 7.2. De [publieke zip](https://downloads.wordpress.org/plugin/qndrs-traffic-display-for-telraam.0.4.1.zip) heeft SHA-256 `e7fdd0e69c625da78a28be04d5a43c84b595d19798477fdb5b77dc218f2378f5`. Na uitpakken zijn alle 22 paden en SHA-256-waarden gelijk aan de goedgekeurde versie.
- [GitHub Actions](https://github.com/Qndrs/telraam/actions/runs/50494610232) slaagde met PHP 8.3 en 8.4 en de MySQL-integratietest. Bij de releasecontrole slaagden alle 29 regressietests, de PHP-syntaxcontrole en de JavaScript-syntaxcontrole.
- Op WordPress 7.2 werkten alle vijf kopieerknoppen en de v2-verbinding. De rechtstreekse upgrade van 0.3.5 naar 0.4.1 behield alle vier testinstellingen. Plugin Check gaf geen fouten en zes bekende waarschuwingen voor drie databasebewerkingen in `Client.php`.
- Direct na publicatie stond GitHub `main` op [`e60542c`](https://github.com/Qndrs/telraam/commit/e60542c81131e44d70a2d778a0df6986fef0d71a). Die commit voegde alleen de releasecontrole toe aan `PROJECT_STATE.md`. De geannoteerde tag [`v0.4.1`](https://github.com/Qndrs/telraam/tree/v0.4.1) wijst naar `9b06e01`. [GitHub Actions op main](https://github.com/Qndrs/telraam/actions/runs/50498275812) is geslaagd.

### Voorbeelden en Nederlandse vertaling

- De instellingenpagina bevat vijf kopieerbare shortcodevoorbeelden. Het vaste ID komt uit het opgeslagen standaardsegment. De vier overige voorbeelden volgen latere wijzigingen van het standaardsegment.
- De voorbeelden staan buiten het formulier en vragen geen data op. Zonder klembordtoegang selecteert de knop de code voor handmatig kopiëren. Ook zonder JavaScript blijft de code leesbaar.
- De Nederlandse testvertaling staat in `translations/qndrs-traffic-display-for-telraam-nl_NL.po`. Alle 77 teksten uit het nieuwe sjabloon zijn vertaald. De bron is gebaseerd op het Nederlandse taalpakket van 0.3.5. Er zijn 17 nieuwe en 24 herziene vertalingen.
- De distributie bevat het POT-sjabloon. De Nederlandse PO en MO zijn afzonderlijk getest via Loco Translate en vallen buiten de plugin-zip. Op WordPress 7.1 en 7.2 werkten alle vijf voorbeelden met Nederlandse vertaling en gesimuleerde API-antwoorden.

### Nederlandse Stable-vertaling van 0.4.1

- Het [Nederlandse taalpakket](https://downloads.wordpress.org/translation/plugin/qndrs-traffic-display-for-telraam/0.4.1/nl_NL.zip) bevat voor alle 17 nieuwe teksten dezelfde vertalingen als [Stable](https://translate.wordpress.org/projects/wp-plugins/qndrs-traffic-display-for-telraam/stable/nl/default/). De redactie nam zeven voorstellen ongewijzigd over en paste er negen aan. Voor de [API-verbindingstest](https://translate.wordpress.org/projects/wp-plugins/qndrs-traffic-display-for-telraam/stable/33552873/nl/default/) bleef de eerder goedgekeurde vertaling met ‘rijen per uur’ staan. Het ingediende voorstel is afgewezen.
- De automatische controle voor 0.4.1 is gepauzeerd. Het taalpakket is gecontroleerd en de beoordeling van alle voorstellen is afgerond.

## Wijzigingen op main na 0.4.1

Deze wijzigingen zijn nog niet gepubliceerd op WordPress.org. Versie 0.4.1 en de bijbehorende tag blijven ongewijzigd.

- De Nederlandse PO bevat de negen aanpassingen van de vertaalredactie. Daarmee komen 16 van de 17 besproken vertalingen overeen met het officiële taalpakket.
- De Engelse melding van de API-verbindingstest en de vertalersopmerking verduidelijken dat `%d` het totale aantal uurmetingen in het rapport is. Elke rij vertegenwoordigt één uur. De telling zelf is ongewijzigd.
- Het POT-bestand en de Nederlandse PO gebruiken de nieuwe brontekst. De eigen vertaling blijft ‘De verbinding met de Telraam-API v2 werkt. Aantal ontvangen uurmetingen: %d.’
- Alle 29 regressietests en de syntaxcontrole van de 19 bijgehouden PHP-bestanden zijn geslaagd. De 77 vertaalsleutels en placeholders komen overeen. De melding is gecontroleerd met 0, 1 en 24 metingen.
- Controleer bij de volgende release de gewijzigde brontekst in Nederlandse Stable en dien de eigen vertaling zo nodig opnieuw in.

## Basisversie 0.4.0

De overstap naar de publieke Telraam API v2 is getest als 0.4.0 en opgenomen in 0.4.1.

- Het endpoint is `POST /v2/reports/traffic`. Het bestaande token, de instellingen, de shortcode en de maximale rapportduur van 90 dagen blijven gelijk. Telraam beëindigt v1 op 1 juni 2027.
- Per verzoek geldt een maximum van 14 dagen. Eén rapport gebruikt maximaal zeven aansluitende UTC-intervallen, exclusief eventuele herhalingen bij HTTP 429. Alleen een volledig gevalideerd rapport gaat naar de nieuwe cache. De oude transients verlopen vanzelf.
- De plugin koppelt de kolommen van `data.counts_legacy` en `data.uptime` aan `dates`. De tellingen per uur worden na optellen van beide richtingen afgerond. Nachtverkeer blijft apart. Twee ontbrekende richtingswaarden leveren een onbekende telling op.
- Lokaal geslaagd met PHP 8.4.27: 27 regressietests en syntaxcontrole van alle 18 PHP-bestanden. Op WordPress 7.1 en 7.2 met SQLite zijn de shortcode, cache, beheerweergave en rapporten tot 90 dagen gecontroleerd met het officiële segmentvoorbeeld en gesimuleerde HTTP-antwoorden. De upgrade van de distributie van 0.3.5 naar 0.4.0 op 7.2 behield de testinstellingen.
- Plugin Check 2.2.0 gaf op beide versies geen fouten en zes waarschuwingen. Deze betreffen drie bestaande directe databasebewerkingen voor de gelijktijdigheidscontrole in `Client.php`. Een gecachte waarde is hiervoor ongeschikt omdat het vastleggen van een verzoek in één databasebewerking moet gebeuren.
- De distributie bevat 20 bestanden. De readme van de publieke 0.3.5-zip vermeldt inmiddels WordPress 7.2, terwijl de Git-tag van 0.3.5 nog 7.1 vermeldt. De overige 19 bestanden komen overeen.

## Praktijktest van 0.4.0 op 19 december 2026

- De code van `9e52d72` is geïnstalleerd op de WordPress 7.2-testsite. De 20 bestanden in de installatie-zip zijn vergeleken met de Git-bestanden. [GitHub Actions](https://github.com/Qndrs/telraam/actions/runs/50492356270) slaagde met PHP 8.3 en 8.4 en met WordPress 6.5 en MySQL 8.0.
- De tokenstatus, het segment, de standaardperiode en de cacheduur bleven gelijk. De v2-verbindingstest gaf 23 uurregels. Alle vijf bestaande weergaven bleven werken. Van de 50 zichtbare, overeenkomstige UTC-uren in v1 en v2 waren alle vijf tellingen en de getoonde uptime gelijk.
- De live rapporten van 15, 60 en 90 dagen hadden respectievelijk 359, 1.437 en 2.157 unieke uren. Voor alle drie kwamen de vijf totalen overeen met de som van de weergegeven uurregels. Alle gedeelde uurregels van de kortere rapporten kwamen overeen met het rapport van 90 dagen.
- Er waren geen onderbrekingen op de zes overgangen tussen de zeven deelverzoeken van het langste rapport. Twee uren ontbraken binnen de reeks, op 24 oktober 2026 om 23.00 UTC en 25 oktober 2026 om 01.00 UTC. Deze ontbraken ook in het rapport van 60 dagen met andere grenzen. De oorzaak is niet vastgesteld. De plugin vult ontbrekende uren niet met nullen.
- Plugin Check op de testsite bevestigde de zes bovenstaande waarschuwingen en gaf geen fouten. De nieuwe beheerstrings van 0.4.0 zijn opgenomen in de Nederlandse testvertaling van 0.4.1.
- Versie 0.4.0 was een tussenversie voor de praktijktest.

## Verbeteringen uit de basiscommit na 0.3.5

- `Clear cache` en API-token wissen invalideren alle segment-/periodecombinaties via een cachegeneratie. Oude transients vervallen op hun bestaande TTL; een lopend API-request kan de nieuwe generatie niet opnieuw vullen met oude data.
- Een sitebrede databaselease voorkomt gelijktijdige live API-calls en bewaart na afloop 1,1 seconde cooldown. Een onderbroken proces blokkeert maximaal 60 seconden; koude-cachebezoekers krijgen bij concurrentie een tijdelijke melding. Andere sites/apps met hetzelfde token vallen buiten deze coördinatie.
- Gerichte regressietests zonder dependencies en een database-integratietest staan in `tests/`; uitvoering en grenzen staan in `TESTING.md`. CI-configuratie draait regressies op PHP 8.3/8.4 en databasecontroles op WordPress 6.5/MySQL 8.0.

## Repo

- Lokale repo: `D:\_qndrs\Telraam-plugin\telraam`
- Remote: `https://github.com/Qndrs/telraam.git`
- Releasebron voor `0.4.1` is `9b06e0193b64343b825bb2657b61f34b34a5b395` uit `feature/telraam-api-v2`. Git-tag [`v0.4.1`](https://github.com/Qndrs/telraam/tree/v0.4.1) wijst naar deze commit. De publicatiestatus staat in een afzonderlijke documentatiecommit op `main`.
- Op 19 december 2026 zijn de lokale mappen `includes/Api/smb/` en `includes/Api/streams/` verwijderd. De 31 bestanden kwamen exact overeen met bestanden uit Icewind SMB v3.3.1 en Streams v0.7.3. De plugin gebruikte deze bibliotheken niet. Na verwijdering bleven de vier door Git bijgehouden API-bestanden ongewijzigd en slaagden alle 29 regressietests.
- Tijdens de preflight voor `0.3.5` bleken oude PSR-log-testbestanden en Bootstrap-assets per ongeluk onder `.git/refs/Test` en `.git/objects/80` te staan. De vijf vervuilde bronpaden zijn zonder verwijdering verplaatst naar `D:\_qndrs\Telraam-plugin\git-recovery-quarantine-20260826`; daarna is `git fsck --full --no-reflogs` zonder fouten afgerond en werkt Git-refverwerking weer normaal.

## Projectadministratie

- Deze `PROJECT_STATE.md` blijft de lokale bron voor gedetailleerde status; de centrale projectindex bevat alleen de compacte status, focus en eerstvolgende stap.

## Plugin-identiteit

- Pluginnaam: `Qndrs Traffic Display for Telraam`
- Slug/mapnaam voor distributie: `qndrs-traffic-display-for-telraam`
- Hoofdbestand: `qndrs-traffic-display-for-telraam.php`
- Textdomain: `qndrs-traffic-display-for-telraam`
- Licentie: GPL-2.0-or-later
- Minimum PHP: 8.3
- Requires at least: WordPress 6.5
- Tested up to: WordPress 7.2

## MVP-functionaliteit

Aanwezig en getest:

- Admin settings page onder Settings.
- API-token opslaan zonder tokenwaarde opnieuw te tonen.
- API-tokenstatus zichtbaar.
- API-token wissen zonder dummywaarde.
- API-token wissen maakt alle rapportcaches ongeldig, ook voor afwijkende shortcode-segmenten.
- Standaard segment-ID, standaard periode en cacheduur instelbaar.
- API-verbinding testen vanuit admin.
- Telraam API-client via `wp_remote_post()`.
- Telraam API rate-limit bescherming: live calls worden binnen een PHP-request gespreid en tussen bezoekers gecoördineerd via een atomische databaselease met cooldown; HTTP 429 krijgt maximaal één retry.
- Transient caching per segment/periode.
- Shortcode `[qndrs_telraam_segment]`.
- Shortcode-attributen:
  - `id`
  - `days`
  - `view`
  - `rows`
  - `title`
- `title=""` verbergt de zichtbare plugin-heading, maar behoudt een screenreader-heading voor toegankelijke structuur.
- Summary-output met voetgangers, tweewielers, auto's, zwaar verkeer, nachtverkeer en uptime.
- Table-output met uurregels.
- Table-output wordt van recent naar oud gesorteerd, zodat de standaard `rows="24"` de meest recente regels toont.
- Telraam S2 nachtverkeer wordt als aparte categorie getoond en niet bij auto's of zwaar verkeer opgeteld.
- Frontend HTML gebruikt gelabelde secties, headings, `<time>`, tabelcaption en veilige escaping.
- Frontend CSS is gescoped onder `.qndrs-traffic-display-for-telraam` en container-responsief.
- Frontend shadow-variabele staat standaard op `none`; latere stijlkeuzes kunnen dezelfde variabele gebruiken voor presets zoals skeleton/light/night.
- Admin CSS is gescoped onder `.qndrs-telraam-admin`.
- Alle zichtbare strings zijn vertaalbaar gemaakt.
- Runtime-vertalingen lopen via WordPress.org language packs; `.po/.mo` bestanden worden niet meegeleverd.
- Voor lokale/testsite-NL is buiten de pluginpackage een language pack geplaatst:
  - `D:\_qndrs\Telraam-plugin\pub\languages\qndrs-traffic-display-for-telraam-nl_NL.po`
  - `D:\_qndrs\Telraam-plugin\pub\languages\qndrs-traffic-display-for-telraam-nl_NL.mo`
  - testsitepad: `wp-content/languages/plugins/qndrs-traffic-display-for-telraam-nl_NL.mo`
- De menselijk beoordeelde Stable Readme-importbron staat buiten de pluginpackage als `D:\_qndrs\Telraam-plugin\pub\languages\wp-plugins-qndrs-traffic-display-for-telraam-stable-readme-nl.po`.

## Geteste situaties

Bevestigd op testomgeving en externe installatie:

- Plugin activeren werkt.
- Plugin deactiveren en opnieuw activeren werkt.
- Token opslaan, wissen en opnieuw opslaan werkt.
- Foutmeldingen bij ontbrekend token werken op frontend en admin.
- Cache wissen werkt.
- Shortcode met standaardtitel werkt.
- Standaard zichtbare shortcode-heading is voor reviewveiligheid gewijzigd naar `Traffic data`.
- Shortcode met `title="..."` toont de aangepaste titel.
- Shortcode met `title=""` verbergt de zichtbare plugin-heading.
- Tabelsortering recent naar oud is gedeployed naar de testsite en via WP-CLI gecontroleerd.
- Frontend shadow-default `--qndrs-telraam-shadow: none` is gedeployed naar de testsite.
- ZIP-installatie van `0.3.2` werkte vóór de reviewfixes.
- Plugin Check was groen op de testsite.
- Plugin Check opnieuw gedraaid na publicatie-readme en versie-sync: groen.
- Plugin Check opnieuw gedraaid op de hernoemde plugin `qndrs-traffic-display-for-telraam`: groen.
- Handmatige NL language pack voor de nieuwe textdomain getest op de testsite: `Traffic totals` wordt `Verkeerstotalen`, `Traffic data` wordt `Verkeersdata`.
- PHP lint op gewijzigde pluginbestanden is groen.
- PHP lint op alle 15 tracked PHP-bestanden is voor versie `0.3.4` groen met PHP `8.4.22`.
- Alle External services-URL's zijn op 17 augustus 2026 met redirects gecontroleerd en geven HTTP `200`; de nieuwe datalicentie-overzichtspagina staat op het officiële Telraam-hoofddomein.
- De versie-`0.3.4`-ZIP is inhoudelijk gecontroleerd: 20 bestanden, slash-genormaliseerde paden, consistente versieheader/stable tag/POT-versie, geen oude gemelde URL en geen uitgesloten of ongetrackte bestanden.
- Versie `0.3.4` is op `https://qndrs.training/telraam/` geactiveerd en gecontroleerd met WordPress `7.0.4`, PHP `8.4.24` en `WP_DEBUG=true`; na verwijdering van de oude pluginmap is een volledige deactiveer-/activeercyclus opnieuw groen uitgevoerd, Plugin Check is groen, de shortcode is geregistreerd en de frontend geeft HTTP `200`.
- Op 26 augustus 2026 is bevestigd dat de plugin op `https://qndrs.training/telraam/` werkt met WordPress `7.1`. De eerste Plugin Check gaf uitsluitend `outdated_tested_upto_header`, omdat `Tested up to: 7.0` lager was dan de actuele WordPress-versie `7.1`. Na installatie van releasecandidate `0.3.5` met `Tested up to: 7.1` is Plugin Check opnieuw uitgevoerd en afgerond zonder fouten.
- De Qndrs-iconen van 128 en 256 pixels zijn als afzonderlijke WordPress.org-assetcommit gepubliceerd in SVN-revisie `3658826`; beide iconen worden via het WordPress.org-CDN met HTTP `200` geserveerd en zijn met SHA-256 gecontroleerd tegen de centrale bron.

Belangrijk diagnosepunt uit test:

- Verschillende statistieken tussen twee sites bleken veroorzaakt door verschillende segment-ID's (`9000010390` versus `9000010300`), niet door cache of API-afwijking.
- De eerste activatie van de hernoemde plugin gaf een fatale `Cannot redeclare function qndrs_telraam_inzicht_activate()`, omdat de oude testplugin `qndrs-telraam-inzicht` versie `0.3.2` nog actief was en dezelfde globale functies/classes laadde. De oude plugin is gedeactiveerd en daarna volledig verwijderd; versie `0.3.4` activeert vervolgens zonder fout.

## Distributie

- Lokale distributie-ZIP's staan buiten de repo in `D:\_qndrs\Telraam-plugin\pub`
- De gecorrigeerde review-ZIP staat voor upload zonder versienummer als `D:\_qndrs\Telraam-plugin\pub\qndrs-traffic-display-for-telraam.zip`; een identieke lokale reserve staat als `qndrs-traffic-display-for-telraam-0.3.4.zip` (SHA-256 `7a7f1051b62fa0339d04237f8f41a825595900c64097118807684d2e4527936d`).
- De lokale testkandidaat voor metadata-patchrelease `0.3.5` staat als `D:\_qndrs\Telraam-plugin\pub\qndrs-traffic-display-for-telraam-0.3.5-rc.zip` (20 bestanden, één correcte pluginroot, slash-genormaliseerde ZIP-paden, SHA-256 `951ad9afa196ac1027acf6c9d2475258ff3da2516d463e6ba490d6a07b67b5f4`). Deze kandidaat is op de WordPress 7.1-testsite door Plugin Check gecontroleerd zonder fouten en is daarna als versie `0.3.5` gepubliceerd.
- De oorspronkelijke WordPress.org-ZIP voor `0.3.5` uit augustus bevat exact dezelfde 20 bestanden als SVN-tag `0.3.5`, zonder uitgesloten projectdocs, gitdata of onbekende API-mappen en zonder hashverschillen per bestand. Publieke ZIP-SHA-256: `e2da975386d37651487d1e6f3e06d18b9a6f72e16becb03dce51b63938128111`.
- ZIP-mapstructuur: `qndrs-traffic-display-for-telraam/`
- ZIP bevat het hoofdpluginbestand.
- ZIP sluit projectdocumentatie en gitdata uit.
- De review-ZIP bevat 20 bestanden met rootmap `qndrs-traffic-display-for-telraam/`, hoofdpluginbestand en `readme.txt`, zonder `.po/.mo`, projectdocs/gitdata of de ongetrackte API-mappen; versieheader, stable tag en POT-versie zijn `0.3.4`.
- `Plugin URI` is bewust weggelaten; `Author URI` blijft `https://qndrs.nl`, zodat plugin- en author-URI niet gelijk zijn.
- `.gitignore` houdt lokale ZIP-bestanden en een eventuele `pub/` map buiten git.
- `.gitattributes` sluit `PROJECT_PLAN.md`, `PROJECT_STATE.md`, `.gitattributes` en lokale release-zips uit bij `git archive`.

De permalink op WordPress.org is `qndrs-traffic-display-for-telraam`.

## WordPress.org-publicatie

Gebruikte referenties:

- WordPress Plugin Readmes: https://developer.wordpress.org/plugins/wordpress-org/how-your-readme-txt-works/
- Detailed Plugin Guidelines: https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/
- Common Plugin Review Issues: https://developer.wordpress.org/plugins/wordpress-org/common-issues/
- Bestaande Qndrs-plugin als referentie: https://wordpress.org/plugins/qndrs-availability-heartbeat-monitor/

Relevante publicatiepunten:

- `readme.txt` moet de WordPress.org readme-structuur volgen.
- `Stable tag` moet overeenkomen met de pluginversie.
- De pluginversie in het hoofd-PHP-bestand bepaalt de downloadversie op WordPress.org.
- Externe services moeten duidelijk worden gedocumenteerd.
- De plugin moet uitleggen wanneer Telraam wordt aangeroepen, welke data wordt verstuurd en waar de voorwaarden/privacyinformatie staan.
- Geen API-tokens, persoonlijke testdata of deployment-toegang opnemen.
- Geen onnodige ontwikkelbestanden in de distributie-ZIP.
- WordPress.org SVN is releasekanaal; alleen releaseklare commits daarheen pushen.
- Runtime-vertalingen voor publicatie bij voorkeur via WordPress.org language packs laten lopen.

Publicatie-readiness:

- GPL-2.0-or-later staat consistent in header, readme en `LICENSE`.
- Plugin slug is onderscheidend met Qndrs-prefix.
- Plugin gebruikt WordPress HTTP API.
- Plugin gebruikt WordPress enqueue voor CSS.
- Plugin heeft directe bestandsaccess guards.
- Plugin gebruikt gescopete prefixes/classes.
- `readme.txt` bevat nu een expliciete `External services`-sectie voor Telraam.
- Telraam is als derde partij gedocumenteerd met service-, API-, terms-, privacy- en datalicentielinks.

### Eerdere releases en SVN-onderhoud

1. WordPress.org bevestigde dat de commitrechten aan de hoofdlettergevoelige gebruikersnaam `Qndrs` zijn gekoppeld; hiermee is de eerdere `Access denied`-blokkade opgelost.
2. De goedgekeurde versie `0.3.4` is in SVN `trunk` gepubliceerd onder revisie `3658249`.
3. Vanuit de schone checkout `D:\_qndrs\Telraam-plugin\wordpress-org-svn-clean` is `trunk` gekopieerd naar `tags/0.3.4`; de tag bevat exact 20 bestanden en is gepubliceerd onder revisie `3658268`.
4. De Qndrs-iconen zijn in SVN-revisie `3658826` gepubliceerd en via het CDN gecontroleerd.
5. Versie `0.3.5` kwam uit Git-commit `c5fc0d2` en tag `v0.3.5`. De oorspronkelijke SVN-revisies waren `3666106` voor trunk en `3666108` voor de tag. In revisie `3831115` is de compatibiliteit in beide readmes bijgewerkt naar WordPress 7.2.
6. Gebruik voor SVN-onderhoud de schone checkout. De oudere map `D:\_qndrs\Telraam-plugin\wordpress-org-svn` bevat lokale, ongeversioneerde CakePHP-bestanden onder `tags/0.3.4`.

Een introductiebericht voor de Telraam-community staat nog op de wensenlijst.

## Telraam-documentatie die relevant blijft

- Telraam: https://telraam.net/
- Telraam API documentatie: https://faq.telraam.net/en/api-v2
- Telraam API tokeninformatie: https://faq.telraam.net/article/397/api-token-information-update
- Telraam data licensing overview: https://telraam.net/en/network
- Telraam terms of use: https://telraam.net/en/terms-of-use
- Telraam privacy policy: https://telraam.net/en/privacy-policy

## Bewuste keuzes

- Geen Composer-dependency in de MVP.
- Geen PSR-7 dependency; WordPress HTTP API is voldoende.
- Geen `load_plugin_textdomain()` call; WordPress.org language packs krijgen voorrang.
- `.po/.mo` bestanden blijven buiten de WordPress.org review-ZIP; lokale taaltests gebruiken `wp-content/languages/plugins/`.
- Shortcode-first; Gutenberg block pas later.
- Uptime blijft een kleine datakwaliteitsindicator, niet een hoofdstatistiek.
- Nachtverkeer is aparte Telraam S2-categorie.
- "Laatste dag" betekent nu rolling 24 uur vanaf het API-requestmoment, niet kalenderdag.

## Backlog na MVP/publicatie

- Shortcode builder in admin.
- Publieke Telraam locatie-URL als input ondersteunen.
- Dagelijkse aggregates/snapshots opslaan voor trends en regressiegrafieken.
- Zonsopkomst, zonsondergang en seizoen koppelen aan dag-/nachtverkeer.
- Fun styling of style presets optioneel toevoegen.
- Grafieken/infographics.
- Meerdere segmenten en segmentlabels.
- Mogelijke Gutenberg block-variant.
