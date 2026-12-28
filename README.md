# KZ-Plugin

WordPress-plugins voor [kraonigezwaone.nl](https://kraonigezwaone.nl/) (WordPress 7.1, Pressville-thema, WPBakery Page Builder).

Deze repo bevat één plugin:

| Map | Plugin | Doel |
|---|---|---|
| `kz-plugin/` | **KZ Plugin** | WPBakery-elementen: post carrousel, knop, event blok, eventblok lijst, header link, hover afbeelding, tab widget, KZ Vindt grid, ticket, recente galerijen, recente albums, winkel producten, evenement info, evenementen overzicht, motto, groeperingen, nieuws (+ post type `kz_evenement` voor KZ-Studio), en de Link-In-Bio-pagina op link.kraonigezwaone.nl |

KZ Plugin is de samenvoeging/opvolger van eerder losse plugins (KZ-Kraonige Zwaone Plugin 7.1, KZ Vindt, KZH Ticket Element). Alle shortcode-namen en parameters zijn ongewijzigd overgenomen zodat bestaande content op de site blijft werken. Bij activatie deactiveert hij automatisch de oude losse plugins (met een melding in het dashboard) om dubbele shortcode-registratie te voorkomen.

## Installatie

1. Download de gewenste zip (zie "Releases bouwen" hieronder, of gebruik een kant-en-klare release van GitHub).
2. Upload via **Plugins → Nieuwe plugin toevoegen → Plugin uploaden** in WordPress.
3. Activeer de plugin. Oude, overlappende plugins worden automatisch gedeactiveerd.

## Instellingenpagina's

- **KZ Plugin**: menu "KZ Plugin" — overzicht van alle elementen met shortcode en parameters, per element aan/uit-schakelaar (uitschakelen zet de render leeg maar houdt de shortcode geregistreerd, zodat content nooit een kale shortcode-tekst toont), updatestatus + "Nu controleren op updates", en de Supabase-koppeling voor de Link-In-Bio.
De optie `kz_github_token` geeft toegang tot een private GitHub-repo (zie hieronder).

De vroegere **KZ Contentmanager Plugin** (`kz-contentmanager-plugin/`, Google Docs via de shortcode `[kz-content]`) is uitgefaseerd en uit deze repo gehaald; hij staat gedeactiveerd in WordPress en kan daar verwijderd worden. De oude releases met tag `kz-contentmanager-v…` blijven op GitHub staan.

## Link-In-Bio (link.kraonigezwaone.nl)

Sinds 8.8.0 tekent KZ Plugin een eigen "linktree": logo, kop, omschrijving, socials-iconen en grote knoppen (met of zonder icoon), in het rode of witte thema van het stijlboek. Sinds 8.9.0 kunnen knoppen in groepjes onder een tussenkop staan en een foto over de volle breedte krijgen (KZ-Studio-migratie `0041_link_in_bio_groepen_fotos.sql`; foto's alleen via `https://`). De inhoud beheer je in **KZ-Studio → Website → Link-In-Bio**; die staat in Supabase en de plugin haalt hem op via de openbare functie `link_in_bio_ophalen()` (KZ-Studio-migratie `0040_link_in_bio.sql`). Ophalen gebeurt hooguit eens per minuut; lukt het niet, dan blijft de laatste goede versie staan.

De pagina staat:

- op **https://link.kraonigezwaone.nl** — elk pad op dat subdomein behalve `/wp-…` toont de pagina;
- als reserve op **/link-in-bio/** van de gewone site.

De pagina is losse HTML (`includes/class-kz-link-in-bio.php` + `assets/css/kz-link-in-bio.css`), buiten het thema om, zodat hij snel laadt in de browser van Instagram en TikTok.

### Eenmalig instellen

1. **KZ-Studio**: migratie `0040_link_in_bio.sql` draaien (zie `supabase/README.md`, hoofdstuk 19, in die repo).
2. **WordPress → KZ Plugin → Link-In-Bio**: het Supabase-adres (staat al ingevuld) en de **anon**-key van KZ-Studio invullen (Supabase → Project Settings → API). Nooit de service-role key. Opslaan, en met "Link-In-Bio nu opnieuw ophalen" controleren dat "Laatst opgehaald" op *gelukt* staat.
3. **Hosting/DNS**: het subdomein `link.kraonigezwaone.nl` moet naar **dezelfde WordPress-installatie** wijzen als de site. Bij de meeste hosts heet dat een *alias*, *domeinalias* of *extra domein* met dezelfde map (document root) als de site; plus een SSL-certificaat voor het subdomein (bijv. Let's Encrypt). Een *redirect* is niet genoeg — dan komt de bezoeker op de hoofdsite uit.
   - Kan dat bij de host niet, stel het subdomein dan in als **doorverwijzing naar `https://www.kraonigezwaone.nl/link-in-bio/`**. Dat werkt meteen, alleen staat dan dat adres in de adresbalk.
4. Een pagina-cacheplugin moet het subdomein als eigen host behandelen (de meeste doen dat vanzelf). De pagina stuurt zelf `Cache-Control: max-age=60`.

Iconen, de URL-regel (`https://`, `http://`, `mailto:`, `tel:` — nooit `javascript:`) en de CSS staan ook in KZ-Studio, voor het voorbeeld in het beheerscherm (`src/lib/linkInBio.ts`, `src/pages/website/linkInBio.css`). Houd die gelijk.

## Woordenlijst (kraonigezwaone.nl/woordenlijst)

Sinds 8.42.0 tekent KZ Plugin de woordenlijst van KZ-Studio als woordenboek (`includes/class-kz-woordenlijst.php` + `assets/css/kz-woordenlijst.css`, bouwt op de CSS van de designgids). Net als `/design` en de Link-In-Bio is het losse HTML buiten het thema om; er hoeft geen WordPress-pagina voor te bestaan (een bestaande pagina `/woordenlijst` wordt overschaduwd). De inhoud komt uit KZ-Studio: de plugin roept met de anon-key van de Link-In-Bio-koppeling (KZ Plugin -> Link-In-Bio) `woordenlijst_ophalen()` aan (KZ-Studio migratie 0067), bewaart het antwoord 20 seconden en toont bij een storing de laatst bekende lijst. De pagina zelf wordt nooit gecachet. Er staat alleen woord, betekenis, toelichting en categorie op; wat in KZ-Studio in de toelichting staat, is dus openbaar. Sorteren gaat zonder accenten en leestekens ('t Blek onder B, cijfers onder #).

Sinds 8.43.0 heeft de pagina een knop "Wijziging voorstellen" (algemeen en per woord) en toont ze lidwoord, woordsoort en meervoud. Het formulier post JSON naar de Edge Function `woordvoorstel` van KZ-Studio (adres: dezelfde Supabase-URL als Link-In-Bio plus `/functions/v1/woordvoorstel`); die zet het voorstel als bericht van de website in de teamchat en doet zelf niets aan de woordenlijst. De functie accepteert alleen verzoeken van kraonigezwaone.nl en www.kraonigezwaone.nl. Het verborgen veld `website` is een valstrik voor bots en het veld `t` is het moment waarop het venster openging (invullen binnen 3 seconden telt niet). Lidwoord, woordsoort en meervoud komen uit `woordenlijst_ophalen()` (KZ-Studio 0080); een lidwoord aan het begin van het trefwoord (De Krössel, 't Blèk) telt niet mee bij het sorteren. De lijst woordsoorten (`KZ_Woordenlijst::woordsoorten()`) moet gelijk blijven met `src/lib/woordsoorten.ts` in KZ-Studio en de check in 0080.

## Designgids (kraonigezwaone.nl/design)

Sinds 8.38.0 tekent KZ Plugin een openbare huisstijlgids voor ontwerpers buiten het team, ingedeeld als een klassiek huisstijlboekje: Kleuren, Lettertypen (kop tegenover body, de 80%-regel), Contrastkoppen, Logo en balkmotief, Taal en toon, en onderaan een download en een link voor een AI. Net als de Link-In-Bio is het losse HTML buiten het thema om (`includes/class-kz-designgids.php` + `assets/css/kz-designgids.css`); er hoeft geen WordPress-pagina voor te bestaan. Drie adressen: `/design/` (de pagina), `/design/ai.md` (dezelfde regels als platte tekst, met CORS open, om aan een AI te geven) en `/design/kzh-designgids.zip` (per verzoek gebouwd uit `assets/design/` plus de logo's, dus nooit verouderd).

Sinds 8.40.0 staan er in hoofdstuk Lettertypen downloadknoppen voor drie lettertypen, elk als zip met licentie (`assets/design/fonts/`, adressen `/design/kzh-robotocondensed-h80.zip`, `/design/roboto-condensed.zip`, `/design/work-sans.zip`; ook in de grote zip onder `lettertypen/`). `KZH_RobotoCondensed_H80_Bold.ttf` (versie 2, sinds 8.41.0 opnieuw opgebouwd met fontTools gemaakt uit de statische Roboto Condensed Bold van Google: alle punten x 0,8, advance = 0,8 x advance - 0,032 em, kerning x 0,8, zonder hinting) is Roboto Condensed Bold (Google, Apache 2.0) met de 80% breedte én de letterafstand -0,04 em ingebakken: nooit nog eens versmallen (dan 64%) en geen extra letterafstand. Versie 1 (.otf, door Jan zelf gemaakt) had dikkere stokken en te ruime letters en is vervangen. Work Sans is SIL OFL 1.1; geen van beide declareert een Reserved Font Name.

De zips (`kzh-designgids.zip` en de drie lettertypen) zijn kant-en-klaar in `kz-plugin/assets/design/zips/` en worden alleen doorgegeven, nooit op de server gebouwd (in 8.41.0 gaf dat een kritieke fout, omdat `wp_tempnam()` buiten het beheer niet bestaat). Maak ze opnieuw met `./bouw-designzips.sh` zodra je iets in `assets/design/`, de logo's of de lettertypen wijzigt, en commit ze mee; `build.sh` doet dat ook.

De tekst en de pagina zijn een openbare selectie uit het design system "De Kraonige Zwaone" (zonder interne zaken). Verandert daar een regel, pas dan ook `assets/design/kraonige-zwaone-designgids.md`, `assets/design/kzh-basis.css` en de pagina aan.

## KZ-Recente Albums

Sinds 8.32.0 is er naast **KZ-Recente Galerijen** (`[kz_recente_galerijen]`) het element **KZ-Recente Albums** (`[kz_recente_albums aantal="5" columns="5"]`): de meest recente NextGEN Gallery-albums, in precies hetzelfde ontwerp (zelfde CSS, `assets/css/kz-recente-galerijen.css`).

- `ngg_album` heeft geen datum. Met `sortering="galerij"` (standaard) komt het album met de nieuwste galerij bovenaan (`date_created` van `ngg_gallery`, ook via sub-albums); lege albums vallen dan weg. Met `sortering="aangemaakt"` telt het laatst aangemaakte album (hoogste id).
- Sinds 8.33.0 ook op naam: `sortering="naam_af"` (Z-A, dus 2026-2027 bovenaan) of `naam_op` (A-Z). Natuurlijke sortering, dus getallen in de juiste volgorde.
- `uitsluiten`: komma-gescheiden slugs of id's van albums die nooit getoond worden, bijvoorbeeld een hoofdalbum waar alle jaren in zitten.
- Voorbeeldafbeelding: de ingestelde voorbeeldfoto van het album, anders die van de nieuwste galerij erin.
- Link: `/fotos/{albumnaam}/`, bijv. `/fotos/2023-2024/` (de naam via `sanitize_title()`). In 8.32.0 ging hij eerst via de gekoppelde pagina (`pageid`) en de slug, maar die klopten niet altijd.
- Verder `show_title` en `text_color` (wit of rood), net als bij de galerijen, en `titel_grootte` (px, standaard 32; schaalt op smal terug tot 16px). Code: `includes/elements/class-kz-recent-albums.php`.

## KZ-Motto

Sinds 8.10.0 is er het element **KZ-Motto** (`[kz_motto variant="keuze" breedte="1000"]`), ter vervanging van het losse HTML-blok met `KZH_MOTTO.svg`. `variant` is `seizoen` (Seizoensmotto), `kraonig` (Kraonige Motto), `elfelf` (11e van de 11e-Motto) of `keuze` (standaard). Met `marge_boven` en `marge_onder` (in px, sinds 8.10.2) stel je de ruimte boven en onder in; standaard 40, `0` = geen marge. Welke .svg bij welk motto hoort en welke er bij Keuze getoond wordt, beheer je in **KZ-Studio → Website → Overig → Motto** (KZ-Studio-migratie `0042_website_motto.sql`). De plugin haalt dat op via de openbare functie `motto_ophalen()`, met hetzelfde Supabase-adres en dezelfde anon-key als de Link-In-Bio, hooguit eens per minuut; lukt het niet, dan blijft de laatste goede versie staan. Is er bij een motto nog niets gekoppeld, dan toont het element niets (redacteuren zien in de bron een HTML-commentaar met de reden). Onder **KZ Plugin → Motto** staat de status en een knop om meteen opnieuw op te halen.

## KZ-Eventblok Lijst

`[kz_eventblok]` (sinds 8.36.0) toont de evenementen die in **KZ-Studio → Website → EventBlok** zijn aangevinkt, op datum, als dezelfde blokken als KZ-Event Blok. Ze komen uit de evenementenkalender van KZ-Studio (Toolbox → Evenementen) via de openbare functie `eventblok_ophalen()` (KZ-Studio-migratie `0068_evenementenkalender.sql`), met het Supabase-adres en de anon-key van de Link-In-Bio; hooguit eens per minuut opgehaald, bij een storing de laatste goede versie. Vanaf de dag na de einddatum krijgt een blok de lichte variant (`is_verleden()`, gelijk aan `isVerleden()` in KZ-Studio `src/lib/kalender.ts`). Parameters: `margin_bottom` (ruimte tussen de blokken, standaard 10), `leeg_tekst`, `el_class`.

## KZ-Pagina

Sinds 8.12.0 is er het element **KZ-Pagina** (`[kz_pagina pagina="5dd"]`), dat een hele pagina tekent uit vaste secties: Kop, Intro, Dag (onderdelen met tijd en knop, plus een fotokolom), Tekst (blokken met tussenkop; foto's mogen; sinds 8.18.0), Tekst + foto, Route (tijdlijn met de kaart ernaast; sinds 8.18.0), Tickets (sjabloon `evenementen`: een kop en 1, 2 of 3 blokken via het element KZ-Evenement Info, elk handmatig of automatisch het eerstvolgende evenement, eventueel uit één categorie; sinds 8.16.0), Uitslagen (per jaar en categorie, zoals het KZ-Tab Widget maar op de server getekend, met `assets/js/kz-pagina.js` om door te klikken; sinds 8.18.0), Video (een YouTube-video via youtube-nocookie.com; sinds 8.19.0), Vakken (tekst naast een grid via het element KZ-Vindt Grid zelf, omgekeerd op rood; sinds 8.20.0), Kaart (Google Maps bij een adres, met een balk met het adres en een knop Route plannen; sinds 8.21.0, daarvoor een veld van Vakken), Datum + Sync (sjabloon `datum_sync`: een datum boven de Intro van een andere pagina, altijd gelijk aan wat daar gepubliceerd staat, met een knop naar die pagina en het beeld om en om links en rechts; sinds 8.22.0, KZ-Studio-migratie 0051 vult de Intro in bij het ophalen), Vragen (uitklappers in groepjes) en Motto (via KZ-Motto). Het oude sjabloon `tickets` is in 8.16.0 vervallen; zo'n sectie wordt overgeslagen. De inhoud — alleen tekst, knoppen en foto's — beheer je in **KZ-Studio → Website → Pagina's** (KZ-Studio-migratie `0044_website_paginas.sql`). De opmaak staat vast in `assets/css/kz-pagina.css`, dus er verspringt niets zoals bij losse WPBakery-blokken. Rode en witte banden wisselen vanzelf om en om (alle secties behalve de Kop; Tickets en Vragen sinds 8.17.0, met omgekeerde ticketblokken op rood), net als de kant waar de foto's staan.

Sinds 8.31.0 kunnen Intro en Route een **tweede afbeelding** hebben (`afbeeldingWit`, `kaartWit`): de eerste komt op een rode band, de tweede op een witte, ook als de kleur op "auto" om en om wisselt. Is er maar één gevuld, dan komt die op elke kleur. Datum + Sync volgt de Intro waar hij uit komt. Zie `beeld_voor_kleur()`, gelijk aan `beeldVoorKleur()` in KZ-Studio.

Sinds 8.27.0 zijn er twee sjablonen bij. **Foto's** (`fotos`): 1 tot 12 foto's in een band, 1 tot 4 per rij (`kzp__galerij--1` t/m `--4`; op smal hooguit 2), via dezelfde `foto()` als elders. Sinds 8.27.1 met een verhouding: eigen (standaard, niets bijgesneden), liggend 3:2, staand 2:3 of vierkant 1:1, met focuspunt. Sinds 8.28.0 kan de fotokolom van Dag, Tekst en Uitslagen dat ook (standaard daar liggend, zoals eerst altijd), met één set klassen voor alles: `kzp--verhouding-eigen|liggend|staand|vierkant` (`VERHOUDINGEN`). **HTML** (`html`): eigen HTML uit KZ-Studio, die bij het tekenen door `wp_kses_post()` gaat — alleen wat WordPress in een bericht toestaat, geen script, iframe, style-blok of onclick, en shortcodes worden niet uitgevoerd. Haal die `wp_kses_post()` nooit weg: iedereen met een KZ-Studio-account kan zo'n blok vullen.

Sinds 8.24.0 is er de **Geleding-kop** (sjabloon `geleding`): bovenaan elke pagina van een geleding, partner of commissie, zoals de oude pagina's van Het Hof en de Raad van Elf. Op wit de knop *Geledingen, partners & commissies* (naar `/groeperingen/`, via KZ-Knop) en de titel als grote kop, daaronder een rode band met de afbeelding van de geleding in een witte cirkel van 200px. Zonder afbeelding in KZ-Studio neemt hij sinds 8.26.0 de uitgelichte afbeelding van het WordPress-bericht waar `[kz_pagina]` op staat (`uitgelichte_afbeelding()`, alleen https), en anders het logo. De band telt mee in het om en om en is altijd rood, dus de sectie erna is bij *auto* wit. KZ-Studio zet zo'n kop vanzelf bovenaan elke pagina in de categorie *Geledingen* (migratie 0054); de plugin tekent hem gewoon als sectie. Houd `GELEDING_KNOP` gelijk met KZ-Studio.

Sinds 8.23.0 heeft de jeugdafdeling HJC De Krössels een eigen kleurenschema: een pagina met de naam `hjc` of een naam die met `hjc-` begint (`[kz_pagina pagina="hjc-feestavond"]`) krijgt de klasse `kzp--hjc`. Alles wat normaal rood is (banden, tijden, knoppen, ticketblokken, het Vakken-grid, uitslagen, de kaart) wordt dan om en om geel (`#ffdd18`) en groen (`#0ea14b`), geteld over de rode banden; een witte band neemt het accent van de eerstvolgende rode. Alle tekst is zwart, net als het standaardlogo en het motto. De kleuren staan als `--kzp-geel` en `--kzp-groen` in `assets/css/kz-pagina.css`. Houd `is_hjc()` en het accent in `kleuren()` gelijk met `isHjc()` en `kleurenVan()` in KZ-Studio.

- Knoppen zijn het element KZ-Knop zelf (`KZ_Element_Button::render()`, sinds 8.13.0): `KZ-KNOP-WIT` op een rode band, `KZ-KNOP-ROOD` op wit.
- `pagina` is de naam van de pagina in KZ-Studio; `breedte` is `vol` (standaard: de banden lopen door tot de rand van het venster) of `kolom`.
- De plugin haalt de nieuwste **gepubliceerde** versie op via de openbare functie `website_pagina_ophalen()`, met hetzelfde Supabase-adres en dezelfde anon-key als de Link-In-Bio, hooguit eens per minuut per pagina. Lukt het niet, dan blijft de laatste goede versie staan. Wijzigingen in KZ-Studio komen pas op de site na **Publiceren** daar.
- `class-kz-pagina.php` laat alleen bekende velden door, kort ze in tot hun maximale lengte, zet tekst zelf om naar HTML (`tekst_html()`: eerst alles escapen, dan `**vet**`, `*cursief*`, `- opsomming`, `### tussenkop`, `[tekst](https://…)` en sinds 8.25.0 tabellen: regels die met `|` beginnen (Markdown, met een streepjesregel `| --- |` eronder wordt de eerste regel een vette kop) of een tab tussen de cellen hebben; opeenvolgende tabelregels worden één `<div class="kzp__tabel"><table>` zonder zichtbare lijnen, ook als het thema tabellen randen geeft — `tabel_cellen()` gelijk houden met `tabelCellen()` in KZ-Studio) en accepteert alleen https-foto's en https-, mailto- en tel-links.
- Houd gelijk met KZ-Studio (`src/lib/paginaSjablonen.ts`): de sjablonen en hun velden, `LIMIET`, `kleuren()` en `tekst_html()`. `kz-pagina.css` staat daar als kopie in `src/pages/website/pagina.css`, voor het voorbeeld.
- Een pagina met KZ-Pagina vraagt LiteSpeed Cache om hem hooguit 2 minuten te bewaren (sinds 8.13.1), zodat bezoekers een publicatie uit KZ-Studio binnen een paar minuten zien. Ingelogd zie je hem meteen; LiteSpeed slaat ingelogde bezoekers over.
- Staat er niets? Ingelogde redacteuren zien op de pagina zelf een geel blokje met de reden en de laatste ophaalstatus (sinds 8.12.1; daarvoor alleen een HTML-commentaar, en dat haalt LiteSpeed Cache weg). Bezoekers zien niets. Onder **KZ Plugin → Pagina's** staat per pagina wanneer hij voor het laatst is opgehaald, met een knop om de cache te legen.

## Foto's uit KZ-Studio (kopie op de site)

Sinds 8.29.0 bewaart de plugin een kopie van de foto's die KZ-Studio in Supabase Storage zet, in `wp-content/uploads/kz-studio/` (`includes/class-kz-spiegel.php`). Zonder kopie haalt de browser van de bezoeker elke foto zelf bij Supabase op, en bij een storing daar blijven de vlakken leeg — terwijl de tekst dankzij de "laatste goede versie" gewoon blijft staan.

- Het geldt voor alles wat via `KZ_Link_In_Bio::veilige_foto()` getekend wordt (alle foto's van KZ-Pagina en de Link-In-Bio) en voor de .svg van KZ-Motto. Alleen adressen onder `<Supabase-adres>/storage/v1/object/public/` (of `/render/image/public/`) van het project dat onder Link-In-Bio is ingesteld; de fotobibliotheek op R2 en de rest blijven zoals ze zijn.
- Bij het tekenen wordt nooit gedownload. Een foto zonder kopie komt in de wachtrij (optie `kz_spiegel`) en wordt voorlopig nog van Supabase getoond; WP-Cron (`kz_spiegel_kopieren`) kopieert de wachtrij op de achtergrond, 10 per ronde. Zo'n pagina vraagt LiteSpeed Cache om hem hooguit 5 minuten te bewaren, zodat de kopie er snel in komt. Mislukt een download, dan volgt een nieuwe poging na 10 minuten, 20, 40 … tot hooguit een dag.
- Alleen echte afbeeldingen (jpg, png, gif, webp, avif — gecontroleerd op de inhoud, niet op de naam) en .svg's zonder script, event-handlers of `foreignObject`. Een .svg die daar niet doorheen komt, blijft van Supabase komen. De map krijgt een `.htaccess` die niets laat uitvoeren en een strenge Content-Security-Policy meestuurt.
- Een adres in Supabase Storage verandert nooit van inhoud (KZ-Studio uploadt altijd onder een nieuwe naam), dus een kopie wordt nooit ververst. Kopieën die 90 dagen op geen enkele pagina meer getekend zijn, ruimt `kz_spiegel_opruimen` dagelijks op.
- Onder **KZ Plugin → Foto's uit KZ-Studio** staat hoeveel er gekopieerd is, wat er nog wacht en wat er misging, met een knop om meteen een ronde te kopiëren (handig als WP-Cron op de host niet loopt).
- Niet gekopieerd: foto's in de vrije HTML van het sjabloon HTML. Nieuwsberichten hoeven niet: de Edge Function `publiceren` van KZ-Studio zet hun slides al in de mediabibliotheek van WordPress (`/wp/v2/media`) en het bericht verwijst alleen naar die media-id's, dus daar staat geen adres van Supabase in.

## KZ-Groeperingen en KZ-Nieuws (grids zonder AJAX)

Sinds 8.30.0 zijn er twee elementen die de WPBakery Post Grids (`vc_basic_grid`) vervangen: **KZ-Groeperingen** (`[kz_groeperingen]`, ronde foto's, post type `groeperingen`) en **KZ-Nieuws** (`[kz_nieuws]`, met paginering).

Waarom: een WPBakery Post Grid tekent een lege container en haalt de items pas in de browser op via `admin-ajax.php` (actie `vc_get_vc_grid_data`), met de nonce uit `data-vc-public-nonce`. LiteSpeed Cache bewaart pagina's tot 7 dagen, een nonce voor gasten is hooguit 24 uur geldig. Daarna geeft admin-ajax `0` en blijft de grid leeg; ingelogd zie je het niet, want dan is er geen cache. Deze twee elementen tekenen alles op de server, dus zonder AJAX, JavaScript of nonce.

- Paginering van KZ-Nieuws gaat via de server: `/nieuws/?pagina=2` (ook `/nieuws/page/2/` wordt gelezen). Pagina 1 is de kale permalink.
- Kolommen per scherm: `kolommen` (computer), `kolommen_tablet` (tot 1024px), `kolommen_mobiel` (tot 767px). Groeperingen standaard 6/4/3, nieuws 3/2/1. Daarmee is de Custom CSS (4 en 3 per rij) die in WPBakery op de oude grids stond overbodig.
- Omdat de items nu in de gecachete HTML staan, krijgt elke pagina met zo'n grid een LiteSpeed-cachetag (`KZ_GRID_post`, `KZ_GRID_groeperingen`). Opslaan, publiceren of verwijderen van een bericht van dat type leegt die tag (`litespeed_purge`), dus een nieuw bericht staat meteen op /nieuws/. Zonder LiteSpeed doet dat niets.
- KZ-Groeperingen (sinds 8.30.1): de afbeelding vult een cirkel (`cirkel`: rood, wit of geen, alleen te zien bij een doorzichtige afbeelding), met optioneel een dunne rand (`rand`: wit voor een rode achtergrond, of rood), de naam eronder in Work Sans (`toon_titel`) en `rij_ruimte` tussen de rijen. Sinds 8.30.2 heet de klasse per item `kz-groepering`, niet `kz-groep`: aan die laatste hangt op de site nog Custom CSS van de oude grid. Sinds 8.30.3 staat een niet volle onderste rij in het midden (flex in plaats van grid) en wordt de cirkel bij hover groter en gedraaid.
- KZ-Nieuws: `paginering_kleur` rood (witte achtergrond) of wit (rode achtergrond).
- Code: `includes/class-kz-berichten-grid.php` (gedeeld), `includes/elements/class-kz-groeperingen.php`, `includes/elements/class-kz-nieuws.php`, `assets/css/kz-berichten-grid.css`.

## Automatische updates

KZ Plugin bevat een lichte, eigen updater (`includes/class-kz-updater.php`) die gebruikmaakt van WordPress' `Update URI`-mechanisme (sinds WP 5.8). Zolang de plugin-header `Update URI: https://github.com/JanGiesen/KZ-Plugin` bevat, checkt WordPress via de hook `update_plugins_github.com` periodiek of er een nieuwe release is — en toont/voert die update net als bij een plugin uit de WordPress-directory, inclusief **automatische updates**.

De updater:

- Haalt `https://api.github.com/repos/JanGiesen/KZ-Plugin/releases` op (gecached, 6 uur).
- Filtert op tags die beginnen met `kz-plugin-v` (bijv. `kz-plugin-v8.0.1`), asset `kz-plugin.zip`.
- Vergelijkt de versie uit de tag met de huidige plugin-versie; is er een nieuwere, dan levert het die aan WordPress.

### Repository publiek of privé?

- **Publiek** (aanbevolen, simpelst): geen extra configuratie nodig, updates werken direct.
- **Privé**: vul op de KZ Plugin-instellingenpagina een GitHub **fine-grained personal access token** in met alleen leestoegang tot deze repo (`Contents: Read-only`). De updater gebruikt dit token zowel om releases op te vragen als om de release-zip te downloaden.

## Releases maken

Elke release is een GitHub Release met een tag in het juiste formaat en de juiste zip als asset.

### Automatisch via GitHub Actions

**Belangrijk:** maak een nieuwe release altijd via de GitHub-website, niet via `git tag` + `git push` vanuit een Claude Code-sessie — die sessies mogen (bewust, vanuit het toegangsbeleid van de omgeving) geen git-tags naar deze repo pushen; dat commando faalt met een HTTP 403. Vanaf je eigen machine kan `git push origin <tag>` overigens wel gewoon.

1. Versie ophogen in de plugin-header (`Version:` in `kz-plugin.php`) én in de `define()`-constante bovenin dat bestand. Commit en push die wijziging (gewoon via een PR, dat werkt wel).
2. Ga naar **Releases → "Draft a new release"** op GitHub: https://github.com/JanGiesen/KZ-Plugin/releases/new
3. Bij **"Choose a tag"**: typ de nieuwe tag en kies **"Create new tag: ... on publish"**, bijv. `kz-plugin-v8.1.0` (formaat: `kz-plugin-v` + versienummer).
4. Zorg dat **target** op `main` staat.
5. Klik **"Publish release"**. Dit maakt en pusht de tag; het aanmaken van een release-zip-asset kun je aan de zip zelf overlaten (zie hierna) — een titel/omschrijving invullen is niet nodig, want de workflow overschrijft/vult de zip-asset toch aan.
6. De workflow `.github/workflows/release.yml` start automatisch op de tag-push, bouwt de juiste zip en **uploadt die als asset aan de zojuist gepubliceerde release** (de workflow herkent dat de release al bestaat en maakt 'm niet nogmaals aan — dat zou falen).
7. Binnen 6 uur (of direct via "Nu controleren op updates" in het dashboard) ziet de site de nieuwe versie.

Alternatief, als je liever vanaf je eigen machine werkt: `git tag <tag>` + `git push origin <tag>` daar werkt gewoon en triggert dezelfde workflow (die maakt dan zelf de release aan, inclusief zip-asset).

### Lokaal (zonder GitHub Actions)

```bash
./build.sh
```

Bouwt `dist/kz-plugin.zip`, klaar om handmatig te uploaden of als release-asset toe te voegen.

## Ontwikkelen

- De plugin is class-based, met per WPBakery-element een eigen bestand onder `kz-plugin/includes/elements/`.
- Nieuwe elementen: maak een class met `register_shortcode()`, `register_vc_map()` en `render($atts)`, registreer die in `$element_classes` in `kz-plugin.php`, en voeg 'm toe aan de `$elements`-array in `includes/class-kz-admin.php` voor het instellingenoverzicht.
- Swiper (voor de post carrousel) wordt lokaal meegeleverd in `kz-plugin/assets/vendor/swiper/` — geen CDN-afhankelijkheid.
- `php -l` alle gewijzigde bestanden vóór het maken van een release.

## Belangrijk: KZ-Studio / REST API

KZ Plugin registreert twee WPBakery post-meta-velden (`_wpb_vc_js_status`, `_wpb_shortcodes_custom_css`) voor de REST API, zodat berichten die via KZ-Studio worden geplaatst de juiste WPBakery-opmaak/CSS meekrijgen. Zie de commentaar bij `register_wpbakery_meta()` in `kz-plugin.php` voor de achtergrond — dit is bewust overgenomen uit versie 7.1 en mag niet verwijderd worden.
