<?php
/**
 * KZ Designgids: de huisstijlgids op kraonigezwaone.nl/design.
 *
 * Een losse pagina, buiten het thema om (zoals de Link-In-Bio), zodat hij
 * snel laadt en niemand een WordPress-pagina hoeft aan te maken. Drie adressen,
 * allemaal onder het pad /design:
 *
 *   /design/               de gids als pagina, voor ontwerpers
 *   /design/ai.md          dezelfde regels als platte tekst, om aan een AI te geven
 *   /design/kzh-designgids.zip  de download (de tekst, kzh-basis.css, de logo's en de lettertypen)
 *   /design/<lettertype>.zip    een lettertype met zijn licentie (zie LETTERTYPEN)
 *
 * De tekst voor de AI en de download staan in assets/design/. De pagina is een
 * kopie van dezelfde regels in mooie vorm: wijzig je het ene, doe het andere ook.
 * De bron is het design system "De Kraonige Zwaone".
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class KZ_Designgids {

    const PAD     = 'design';
    const MD      = 'kraonige-zwaone-designgids.md';
    const ZIPNAAM = 'kzh-designgids.zip';

    /**
     * De lettertypen als losse download, elk met zijn licentietekst erbij.
     * zipnaam => bestanden (naam in de zip => pad onder assets/design/fonts/).
     * Het KZH-lettertype is Roboto Condensed Bold met de 80% er al in gebakken.
     */
    public static function lettertypen() {
        return array(
            'kzh-robotocondensed-h80.zip' => array(
                'KZH_RobotoCondensed_H80_Bold.ttf'     => 'KZH_RobotoCondensed_H80_Bold.ttf',
                'LEES-MIJ-KZH-lettertype.txt'          => 'LICENSE-KZH-RobotoCondensed-H80.txt',
                'LICENSE-Apache-2.0.txt'               => 'LICENSE-Apache-2.0.txt',
            ),
            'roboto-condensed.zip'        => array(
                'RobotoCondensed-Bold.ttf'             => 'RobotoCondensed-Bold.ttf',
                'LICENSE-Apache-2.0.txt'               => 'LICENSE-Apache-2.0.txt',
            ),
            'work-sans.zip'               => array(
                'WorkSans-Regular.ttf'                 => 'WorkSans-Regular.ttf',
                'WorkSans-Medium.ttf'                  => 'WorkSans-Medium.ttf',
                'WorkSans-SemiBold.ttf'                => 'WorkSans-SemiBold.ttf',
                'LICENSE-WorkSans-OFL.txt'             => 'LICENSE-WorkSans-OFL.txt',
            ),
        );
    }

    public static function lettertype_url( $zipnaam ) {
        return self::pagina_url() . $zipnaam;
    }

    public static function init() {
        // Net als de Link-In-Bio vóór de canonieke redirect van WordPress.
        add_action( 'parse_request', array( __CLASS__, 'misschien_tonen' ), 0 );
    }

    /** Het adres van de pagina, met slash erachter. */
    public static function pagina_url() {
        return trailingslashit( home_url( '/' . self::PAD ) );
    }

    public static function md_url() {
        return self::pagina_url() . 'ai.md';
    }

    public static function zip_url() {
        return self::pagina_url() . self::ZIPNAAM;
    }

    /**
     * Welk deel van /design vraagt deze bezoeker? Leeg als het geen verzoek
     * voor de gids is, anders '', 'ai.md' of de zipnaam.
     *
     * @return string|null
     */
    public static function onderdeel() {
        $uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
        $pad  = (string) wp_parse_url( $uri, PHP_URL_PATH );
        $pad  = rawurldecode( $pad );
        $basis = untrailingslashit( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) );
        $start = $basis . '/' . self::PAD;

        if ( untrailingslashit( $pad ) === $start ) {
            return '';
        }
        if ( 0 === strpos( $pad, $start . '/' ) ) {
            $rest = substr( $pad, strlen( $start ) + 1 );
            if ( 'ai.md' === $rest || 'ai' === $rest ) {
                return 'ai.md';
            }
            if ( self::ZIPNAAM === $rest ) {
                return self::ZIPNAAM;
            }
            if ( isset( self::lettertypen()[ $rest ] ) ) {
                return $rest;
            }
        }
        return null;
    }

    public static function misschien_tonen() {
        $onderdeel = self::onderdeel();
        if ( null === $onderdeel ) {
            return;
        }
        $methode = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
        if ( 'GET' !== $methode && 'HEAD' !== $methode ) {
            return;
        }

        if ( 'ai.md' === $onderdeel ) {
            self::stuur_md( 'HEAD' === $methode );
        }
        if ( self::ZIPNAAM === $onderdeel ) {
            self::stuur_zip( 'HEAD' === $methode );
        }
        if ( isset( self::lettertypen()[ $onderdeel ] ) ) {
            $fonts = array();
            foreach ( self::lettertypen()[ $onderdeel ] as $naam => $bestand ) {
                $fonts[ $naam ] = KZ_PLUGIN_PATH . 'assets/design/fonts/' . $bestand;
            }
            self::bouw_zip( $onderdeel, $fonts, 'HEAD' === $methode, self::pagina_url() );
        }

        status_header( 200 );
        header( 'Content-Type: text/html; charset=utf-8' );
        header( 'Cache-Control: public, max-age=300' );
        header_remove( 'Expires' );
        header_remove( 'Pragma' );
        if ( 'HEAD' !== $methode ) {
            echo self::render_pagina(); // phpcs:ignore WordPress.Security.EscapeOutput -- render_pagina escapet zelf.
        }
        exit;
    }

    private static function stuur_md( $alleen_kop ) {
        $bestand = KZ_PLUGIN_PATH . 'assets/design/' . self::MD;
        status_header( 200 );
        header( 'Content-Type: text/markdown; charset=utf-8' );
        header( 'Cache-Control: public, max-age=300' );
        // Een AI-hulpmiddel of webapp moet dit kunnen ophalen.
        header( 'Access-Control-Allow-Origin: *' );
        header( 'X-Content-Type-Options: nosniff' );
        header_remove( 'Expires' );
        header_remove( 'Pragma' );
        if ( ! $alleen_kop && is_readable( $bestand ) ) {
            readfile( $bestand ); // phpcs:ignore WordPress.WP.AlternativeFunctions
        }
        exit;
    }

    /** De zip wordt per verzoek gebouwd uit assets/design/, zodat hij nooit verschilt van de tekst. */
    private static function stuur_zip( $alleen_kop ) {
        $dir    = KZ_PLUGIN_PATH . 'assets/design/';
        $img    = KZ_PLUGIN_PATH . 'assets/img/';
        $files  = array(
            self::MD                  => $dir . self::MD,
            'kzh-basis.css'           => $dir . 'kzh-basis.css',
            'logo/KZH_LOGO_ROOD.svg'  => $img . 'kz-logo-rood.svg',
            'logo/KZH_LOGO_WIT.svg'   => $img . 'kz-logo-wit.svg',
            'logo/KZH_LOGO_FILLED.svg' => $img . 'kz-logo-filled-rood.svg',
            'logo/KZH_LOGO_WHITE.svg'  => $img . 'kz-logo-filled-wit.svg',
        );
        // Alle lettertypen met hun licenties, elk bestand één keer.
        foreach ( self::lettertypen() as $lijst ) {
            foreach ( $lijst as $naam => $bestand ) {
                $files[ 'lettertypen/' . $naam ] = $dir . 'fonts/' . $bestand;
            }
        }
        self::bouw_zip( self::ZIPNAAM, $files, $alleen_kop, self::md_url() );
    }

    /** Bouwt een zip van naam => pad en stuurt hem. Zonder ZipArchive: terug naar $terugval. */
    private static function bouw_zip( $zipnaam, $files, $alleen_kop, $terugval ) {
        if ( ! class_exists( 'ZipArchive' ) ) {
            // Geen zip-ondersteuning op de server: dan tenminste de tekst.
            wp_safe_redirect( $terugval, 302 );
            exit;
        }

        $tmp = wp_tempnam( $zipnaam );
        $zip = new ZipArchive();
        if ( ! $tmp || true !== $zip->open( $tmp, ZipArchive::OVERWRITE ) ) {
            wp_safe_redirect( $terugval, 302 );
            exit;
        }
        foreach ( $files as $naam => $pad ) {
            if ( is_readable( $pad ) ) {
                $zip->addFile( $pad, $naam );
            }
        }
        $zip->close();

        status_header( 200 );
        header( 'Content-Type: application/zip' );
        header( 'Content-Disposition: attachment; filename="' . $zipnaam . '"' );
        header( 'Content-Length: ' . filesize( $tmp ) );
        header( 'Cache-Control: public, max-age=300' );
        header_remove( 'Expires' );
        header_remove( 'Pragma' );
        if ( ! $alleen_kop ) {
            readfile( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions
        }
        wp_delete_file( $tmp );
        exit;
    }

    /** Een kop op 80% breedte: tekst, klasse voor de maat. */
    private static function kop( $tekst, $klasse = 'kzd-h--l', $tag = 'h2' ) {
        return '<' . $tag . ' class="kzd-h ' . esc_attr( $klasse ) . '">' . esc_html( $tekst ) . '</' . $tag . '>';
    }

    /** Het hele HTML-document. */
    public static function render_pagina() {
        $css    = KZ_PLUGIN_URL . 'assets/css/kz-designgids.css?ver=' . rawurlencode( KZ_PLUGIN_VERSION );
        $fonts  = 'https://fonts.googleapis.com/css2?family=Roboto+Condensed:wght@700&family=Work+Sans:wght@400;500;600&display=swap';
        $icoon  = KZ_PLUGIN_URL . 'assets/img/kz-logo-rood.svg';
        $logo_w = KZ_PLUGIN_URL . 'assets/img/kz-logo-wit.svg';
        $logo_r = KZ_PLUGIN_URL . 'assets/img/kz-logo-rood.svg';
        $fill_r = KZ_PLUGIN_URL . 'assets/img/kz-logo-filled-rood.svg';
        $fill_w = KZ_PLUGIN_URL . 'assets/img/kz-logo-filled-wit.svg';
        $url    = self::pagina_url();
        $md     = self::md_url();
        $zip    = self::zip_url();
        $titel  = 'Designgids van de Kraonige Zwaone';
        $omschr = 'Zo ziet de huisstijl van de Kraonige Zwaone eruit: kleuren, lettertypen, contrastkoppen en meer. Met een download en een link die je aan elke AI kunt geven.';
        $prompt = 'Lees eerst de huisstijlgids van de Kraonige Zwaone op ' . $md . ' en houd je bij alles wat je voor ons ontwerpt of schrijft strikt aan die regels.';

        ob_start();
        ?>
<!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?php echo esc_html( $titel ); ?></title>
<meta name="description" content="<?php echo esc_attr( $omschr ); ?>">
<meta property="og:title" content="<?php echo esc_attr( $titel ); ?>">
<meta property="og:description" content="<?php echo esc_attr( $omschr ); ?>">
<meta property="og:type" content="website">
<meta property="og:url" content="<?php echo esc_url( $url ); ?>">
<link rel="canonical" href="<?php echo esc_url( $url ); ?>">
<link rel="alternate" type="text/markdown" href="<?php echo esc_url( $md ); ?>" title="Designgids als tekst voor AI">
<meta name="theme-color" content="#e83f35">
<link rel="icon" type="image/svg+xml" href="<?php echo esc_url( $icoon ); ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="<?php echo esc_url( $fonts ); ?>">
<link rel="stylesheet" href="<?php echo esc_url( $css ); ?>">
</head>
<body class="kzd kzd-pagina">

<header class="kzd-hero">
  <div class="kzd-binnen">
    <img class="kzd-logo" src="<?php echo esc_url( $logo_w ); ?>" alt="De Kraonige Zwaone" width="110" height="130">
    <?php echo self::kop( 'Designgids', 'kzd-h--xxl', 'h1' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
    <p class="kzd-lead" style="font-size:24px;font-weight:600">Zo ziet de Kraonige Zwaone eruit. Ontwerp je iets voor ons? Begin hier.</p>
    <ul class="kzd-nav">
      <li><a href="#kleuren"><span>1 Kleuren</span></a></li>
      <li><a href="#lettertypen"><span>2 Lettertypen</span></a></li>
      <li><a href="#contrastkoppen"><span>3 Contrastkoppen</span></a></li>
      <li><a href="#merk"><span>4 Logo en balk</span></a></li>
      <li><a href="#taal"><span>5 Taal</span></a></li>
      <li><a href="#download"><span>Download</span></a></li>
    </ul>
  </div>
</header>

<nav class="kzd-spoor" id="kzd-spoor" aria-label="Hoofdstukken">
  <ol>
    <li><a href="#kleuren" data-hoofdstuk="kleuren"><span>01 Kleuren</span></a></li>
    <li><a href="#lettertypen" data-hoofdstuk="lettertypen"><span>02 Lettertypen</span></a></li>
    <li><a href="#contrastkoppen" data-hoofdstuk="contrastkoppen"><span>03 Contrastkoppen</span></a></li>
    <li><a href="#merk" data-hoofdstuk="merk"><span>04 Logo en balk</span></a></li>
    <li><a href="#taal" data-hoofdstuk="taal"><span>05 Taal en toon</span></a></li>
    <li><a href="#download" data-hoofdstuk="download"><span>+ Download</span></a></li>
  </ol>
</nav>

<main>
<div class="kzd-streep" aria-hidden="true"></div>

<!-- 1. Kleuren -->
<section id="kleuren">
  <div class="kzd-band kzd-band--rood kzd-band--kop"><div class="kzd-binnen">
    <span class="kzd-nr">01</span>
    <?php echo self::kop( 'Kleuren', 'kzd-h--xl' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
  </div></div>
  <div class="kzd-band kzd-band--wit"><div class="kzd-binnen">
    <p class="kzd-lead" style="margin-top:0">Rood en wit zijn de kleuren van de Kraonige Zwaone. Zwart en grijs zijn bijrollen. Alles wat je maakt is een solid vlak: geen verlopen, geen gloed, geen schaduw.</p>

    <div class="kzd-kleuren">
      <div class="kzd-kleur kzd-kleur--rood kzd-kleur--groot">
        <span class="kzd-kleur__rol">Hoofdkleur</span>
        <div><span class="kzd-kleur__naam">Rood</span>
          <dl><dt>HEX</dt><dd>#E83F35</dd><dt>RGB</dt><dd>232, 63, 53</dd></dl>
          <p>Tekst, elementen, achtergrond.</p></div>
      </div>
      <div class="kzd-kleur kzd-kleur--wit kzd-kleur--groot">
        <span class="kzd-kleur__rol">Hoofdkleur</span>
        <div><span class="kzd-kleur__naam" style="color:var(--rood)">Wit</span>
          <dl><dt>HEX</dt><dd>#FFFFFF</dd><dt>RGB</dt><dd>255, 255, 255</dd></dl>
          <p>Tekst, elementen, achtergrond.</p></div>
      </div>
      <div class="kzd-kleur kzd-kleur--zwart">
        <span class="kzd-kleur__rol">Secundair</span>
        <div><span class="kzd-kleur__naam">Zwart</span>
          <dl><dt>HEX</dt><dd>#111111</dd><dt>RGB</dt><dd>17, 17, 17</dd></dl>
          <p>Alleen incidenteel voor lopende tekst op wit. Nooit als vlak.</p></div>
      </div>
      <div class="kzd-kleur kzd-kleur--grijs">
        <span class="kzd-kleur__rol">Alleen In memoriam</span>
        <div><span class="kzd-kleur__naam">Grijs</span>
          <dl><dt>HEX</dt><dd>#767676</dd><dt>RGB</dt><dd>118, 118, 118</dd></dl>
          <p>Ingetogen gevallen. Bij een In memoriam ook de volledige achtergrond ter vervanging van rood, met witte tekst.</p></div>
      </div>
    </div>
    <div class="kzd-schaal">
      <div class="kzd-trap" style="background:var(--rood-donker);color:var(--wit)"><b>Rood donker</b>#B82A22<br>Hover</div>
      <div class="kzd-trap" style="background:var(--rood-donkerder);color:var(--wit)"><b>Rood donkerder</b>#8F1F19<br>Ingedrukt</div>
      <div class="kzd-trap" style="background:var(--rood-licht)"><b>Rood licht</b>#F4A19C<br>Hover op wit</div>
      <div class="kzd-trap" style="background:var(--rood-tint)"><b>Rood tint</b>#FCECEB<br>Subtiele achtergrond</div>
      <div class="kzd-trap"><b>Rode schaal</b>De rode schaal is voor hover, actieve status en subtiele achtergronden waar je echt niet uitkomt met twee of drie kleuren. Niet voor posts, brieven, posters etc.</div>
    </div>

    <?php echo self::kop( 'Zo combineer je ze', 'kzd-h--l kzd-subkop' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
    <p class="kzd-tekst" style="margin:0 0 20px">Rood en wit halen samen 4,04 op 1 aan contrast. Dat is genoeg voor koppen vanaf 24 pixels, randen en iconen, maar te weinig voor kleine tekst. Lopende tekst zet je daarom in zwart op wit (18,88 op 1).</p>
    <ul class="kzd-combis">
      <li class="kzd-combi kzd-combi--a"><span class="kzd-h">Wit op rood</span><small>Koppen vanaf 24 px. Niet voor kleine tekst.</small></li>
      <li class="kzd-combi kzd-combi--b"><span class="kzd-h">Rood op wit</span><small>Koppen vanaf 24 px, randen en iconen.</small></li>
      <li class="kzd-combi kzd-combi--c"><p>Zwart op wit voor lopende tekst, zoals deze zin.</p><small>Zo leest alles wat klein is.</small></li>
      <li class="kzd-combi kzd-combi--d"><span class="kzd-h">In memoriam</span><small>Wit op grijs, alleen bij een In memoriam.</small></li>
    </ul>

    <div class="kzd-weniet">
      <div class="kzd-wel"><h3><?php echo self::kop( 'Wel', 'kzd-h--m', 'span' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></h3>
        <ul>
          <li>Rood en wit als basis, rood als dominante kleur.</li>
          <li>Solid kleurvlakken met strakke haarlijnranden.</li>
          <li>Een lichte schaduw, maar alleen op een foto, om hem af te bakenen van de grafische onderdelen.</li>
        </ul></div>
      <div class="kzd-niet"><h3><?php echo self::kop( 'Niet', 'kzd-h--m', 'span' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></h3>
        <ul>
          <li>Andere kleuren erbij zetten, of verlopen gebruiken.</li>
          <li>Zwart of grijs als vlak (behalve de grijze achtergrond van een In memoriam).</li>
          <li>Schaduw of gloed op tekst, logo's, knoppen en kaarten.</li>
          <li>Kleine tekst in wit op rood of in rood op wit.</li>
        </ul></div>
    </div>
  </div></div>
</section>

<!-- 2. Lettertypen -->
<section id="lettertypen">
  <div class="kzd-band kzd-band--rood kzd-band--kop"><div class="kzd-binnen">
    <span class="kzd-nr">02</span>
    <?php echo self::kop( 'Lettertypen', 'kzd-h--xl' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
  </div></div>
  <div class="kzd-band kzd-band--wit"><div class="kzd-binnen">
    <p class="kzd-lead" style="margin-top:0">Twee lettertypen, allebei gratis bij Google Fonts. Eén voor koppen, één voor al het andere. Meng ze niet en voeg er geen derde bij.</p>

    <div class="kzd-lettertypen">
      <div class="kzd-letter kzd-letter--kop">
        <p class="kzd-letter__rol">Voor koppen</p>
        <p class="kzd-letter__aa" aria-hidden="true">Aa</p>
        <p class="kzd-letter__naam">Roboto Condensed Bold (700)</p>
        <p class="kzd-letter__alfa">ABCDEFGHIJKLM NOPQRSTUVWXYZ 0123456789</p>
        <ul>
          <li>Altijd hoofdletters</li>
          <li>Letterafstand -0,04 em</li>
          <li>Altijd versmald naar 80% breedte (in ons eigen KZH-bestand zit dat al ingebakken)</li>
        </ul>
      </div>
      <div class="kzd-letter kzd-letter--body">
        <p class="kzd-letter__rol">Voor lopende tekst</p>
        <p class="kzd-letter__aa" aria-hidden="true">Aa</p>
        <p class="kzd-letter__naam">Work Sans Regular (400), Medium (500) en SemiBold (600)</p>
        <p class="kzd-letter__alfa">ABCDEFGHIJKLM nopqrstuvwxyz 0123456789</p>
        <ul>
          <li>Gewone hoofdletters en kleine letters</li>
          <li>Regular voor tekst, SemiBold voor nadruk</li>
          <li>Wordt nooit versmald</li>
        </ul>
      </div>
    </div>

    <?php echo self::kop( 'Lettertypen downloaden', 'kzd-h--l kzd-subkop' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
    <p class="kzd-tekst" style="margin:0 0 20px">Installeer ze op je computer om ze in Affinity, Figma, Canva of Word te gebruiken. In elke zip zit de licentietekst. Alle drie zijn gratis te gebruiken en te delen.</p>
    <div class="kzd-fontdl">
      <div class="kzd-fontdl__item kzd-fontdl__item--kzh">
        <b>KZH Roboto Condensed H80 Bold</b>
        <p>Onze eigen versie van Roboto Condensed Bold, met de 80% breedte en de letterafstand van -0,04 em er al in gebakken (.ttf). Zet je tekst erin en klaar: hij is dan even breed als een kop op de website. Gebruik dit bestand als je programma letters niet kan versmallen.</p>
        <p class="kzd-fontdl__let"><b>Let op:</b> maak hem niet nog eens 80% smaller en geef hem geen extra letterafstand (laat die op 0). Anders klopt de kop niet meer: versmal je hem nog eens, dan wordt hij 64%. Had je de vorige versie al geïnstalleerd? Verwijder die eerst.</p>
        <a class="kzd-knop" href="<?php echo esc_url( self::lettertype_url( 'kzh-robotocondensed-h80.zip' ) ); ?>" download><span>Download KZH-lettertype</span></a>
      </div>
      <div class="kzd-fontdl__item">
        <b>Roboto Condensed Bold</b>
        <p>Het gewone lettertype voor koppen (.ttf). Deze moet je zelf nog versmallen naar 80%. Gebruik dit in een website, daar doet de CSS het.</p>
        <a class="kzd-knop kzd-knop--uit" href="<?php echo esc_url( self::lettertype_url( 'roboto-condensed.zip' ) ); ?>" download><span>Download Roboto Condensed</span></a>
      </div>
      <div class="kzd-fontdl__item">
        <b>Work Sans</b>
        <p>Voor lopende tekst: Regular, Medium en SemiBold (.ttf). Wordt nooit versmald.</p>
        <a class="kzd-knop kzd-knop--uit" href="<?php echo esc_url( self::lettertype_url( 'work-sans.zip' ) ); ?>" download><span>Download Work Sans</span></a>
      </div>
    </div>

    <?php echo self::kop( 'Het verschil tussen kop en body', 'kzd-h--l kzd-subkop' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
    <table class="kzd-tabel">
      <thead><tr><th>Stijl</th><th>Voorbeeld</th><th>Maat</th></tr></thead>
      <tbody>
        <tr><td>Kop groot</td><td><span class="kzd-h" style="font-size:64px;width:auto;display:inline-block">Huusse' Helau</span></td><td>64 px, regelhoogte 0,95</td></tr>
        <tr><td>Kop</td><td><span class="kzd-h" style="font-size:48px;width:auto;display:inline-block">Pronkzitting</span></td><td>48 px</td></tr>
        <tr><td>Sectiekop</td><td><span class="kzd-h" style="font-size:36px;width:auto;display:inline-block">5 Dolle Dagen</span></td><td>36 px</td></tr>
        <tr><td>Titel</td><td><span class="kzd-h" style="font-size:28px;width:auto;display:inline-block">Carnavalskledingmarkt</span></td><td>28 px</td></tr>
        <tr><td>Kop in kaart</td><td><span class="kzd-h" style="font-size:22px;width:auto;display:inline-block">Kaartverkoop gestart</span></td><td>22 px</td></tr>
        <tr><td>Body</td><td><p class="kzd-proef-body" style="font-size:18px;line-height:1.35">Lopende tekst in Work Sans, zwart op wit.</p></td><td>18 px, regelhoogte 1,35</td></tr>
        <tr><td>Body nadruk</td><td><p class="kzd-proef-body" style="font-size:18px;line-height:1.35;font-weight:600">Nadruk in SemiBold.</p></td><td>18 px, 600</td></tr>
        <tr><td>Klein</td><td><p class="kzd-proef-body" style="font-size:14px;line-height:1.35">Kleinere teksten, zoals een bijschrift.</p></td><td>14 px</td></tr>
      </tbody>
    </table>

    <?php echo self::kop( 'De 80%-regel', 'kzd-h--l kzd-subkop' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
    <p class="kzd-tekst">Roboto Condensed is van zichzelf al smal, maar dat is niet genoeg: elke kop gaat daarna nog horizontaal naar 80% van zijn breedte. De hoogte blijft gelijk. Dit geldt overal waar je Roboto Condensed gebruikt: koppen, posts, knoppen, labels, data en tijden. Maak een kop dus niet smaller met een kleinere letter of krappere letterafstand.</p>
    <p class="kzd-tekst"><b>Gebruik je ons eigen KZH-lettertype (H80)? Dan zijn de 80% en de letterafstand al gedaan. Versmal hem niet nog eens, want dan wordt hij 64%, en voeg geen letterafstand toe.</b></p>
    <div class="kzd-vergelijk">
      <div class="kzd-vak"><span class="woord woord--smal">Pronkzitting</span><p><b>Goed:</b> 80% breed.</p></div>
      <div class="kzd-vak kzd-vak--fout"><span class="woord">Pronkzitting</span><p><b>Fout:</b> 100% breed.</p></div>
    </div>

    <ol class="kzd-recept">
      <li><b>Roboto Condensed</b>Bold, 700.</li>
      <li><b>Hoofdletters</b>Typ de tekst gewoon klein, de stijl maakt er hoofdletters van. Accent en apostrof blijven staan.</li>
      <li><b>Letterafstand -0,04 em</b>Iets krapper dan standaard.</li>
      <li><b>80% breed</b>Horizontaal versmald, hoogte 100%.</li>
    </ol>
    <p class="kzd-tekst" style="margin-top:26px">Zo doe je dat in een webpagina, en in een ontwerpprogramma zet je de horizontale schaal van de tekst op 80% en de verticale op 100%:</p>
    <code class="kzd-code">.kop {
  font-family: "Roboto Condensed", Impact, "Arial Narrow", sans-serif;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: -0.04em;
  width: 125%;                 /* 100 / 0,8 */
  transform: scaleX(0.8);
  transform-origin: left center;
}</code>
  </div></div>
</section>

<!-- 3. Contrastkoppen -->
<section id="contrastkoppen">
  <div class="kzd-band kzd-band--rood kzd-band--kop"><div class="kzd-binnen">
    <span class="kzd-nr">03</span>
    <?php echo self::kop( 'Contrastkoppen', 'kzd-h--xl' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
  </div></div>
  <div class="kzd-band kzd-band--wit"><div class="kzd-binnen">
    <p class="kzd-lead" style="margin-top:0">Een kop in een solid vlak, in de tegengestelde kleur. Witte letters op rood, of rode letters op wit. Dit is het handelsmerk van onze posts.</p>

    <div class="kzd-ckvarianten">
      <div class="kzd-ckveld kzd-ckveld--w"><small>1. Rood vlak, witte tekst</small><span class="kzd-ck">Pronkzitting</span></div>
      <div class="kzd-ckveld kzd-ckveld--r"><small>2. Wit vlak, rode tekst</small><span class="kzd-ck kzd-ck--wit">Vind't</span></div>
      <div class="kzd-ckveld kzd-ckveld--w"><small>3. Outline rood</small><span class="kzd-ck kzd-ck--uit-rood">Kaarten</span></div>
      <div class="kzd-ckveld kzd-ckveld--r"><small>4. Outline wit</small><span class="kzd-ck kzd-ck--uit-wit">Tickets</span></div>
    </div>

    <div class="kzd-opbouw">
      <div>
        <?php echo self::kop( 'Opbouw', 'kzd-h--l' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
        <p style="margin:16px 0 0">De tekst is een gewone Zwaone-kop uit hoofdstuk 2. Het vlak sluit strak om de versmalde letters. De ruimte om de tekst is vast en wordt uitgedrukt in em, zodat hij met de lettergrootte meeschaalt.</p>
        <ul class="kzd-ruim">
          <li><b>Boven</b><span>0,14 em</span></li>
          <li><b>Links en rechts</b><span>0,35 em</span></li>
          <li><b>Onder</b><span>0,08 em</span></li>
          <li><b>Outline</b><span>rand van 2 px, geen vlak</span></li>
          <li><b>Hoeken</b><span>recht, niet afgerond</span></li>
          <li><b>Verloop en schaduw</b><span>nooit</span></li>
        </ul>
      </div>
      <div>
        <div class="kzd-anatomie"><span class="kzd-ck">Helau</span></div>
        <code class="kzd-code">.contrastkop {
  display: inline-block;
  padding: 0.14em 0.35em 0.08em;
  background: #E83F35;
  color: #FFFFFF;
  font: 700 32px/1 "Roboto Condensed";
  letter-spacing: -0.04em;
  text-transform: uppercase;
  transform: scaleX(0.8);
  transform-origin: left center;
}</code>
      </div>
    </div>

    <?php echo self::kop( 'Zo staat het op een post', 'kzd-h--l kzd-subkop' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
    <p class="kzd-tekst" style="margin:0 0 22px">Op een post zijn de witte balken met rode tekst contrastkoppen: de categorie-kop rechtsboven (rechts uitgelijnd) en de verwijs-footer linksonder (links uitgelijnd), allebei 83 px hoog met 74 px marge opzij en 40 px boven of onder. De grote kop zelf is wit op het rode vlak. Een post is 1080 bij 1350 pixels, een story 1080 bij 1920.</p>
    <figure class="kzd-post" aria-label="Schematische post met categorie-kop, kop en verwijs-footer">
      <div class="kzd-post__hoek"></div>
      <div class="kzd-post__beeld"></div>
      <img class="kzd-post__logo" src="<?php echo esc_url( $logo_r ); ?>" alt="" width="220" height="261">
      <div class="kzd-post__bar kzd-post__bar--cat">Pronkzitting</div>
      <p class="kzd-post__kop"><span>Kom</span><span>feesten</span></p>
      <div class="kzd-post__bar kzd-post__bar--verwijs">kraonigezwaone.nl</div>
    </figure>
    <p class="kzd-bijschrift">Op schaal, volgens de echte opbouw van een post: de witte hoek rechtsonder is voor beeld, de kop staat met de schuine stap (elke regel begint een regelhoogte verder naar links dan de regel erboven).</p>
  </div></div>
</section>

<!-- 4. Logo en balkmotief -->
<section id="merk">
  <div class="kzd-band kzd-band--rood kzd-band--kop"><div class="kzd-binnen">
    <span class="kzd-nr">04</span>
    <?php echo self::kop( 'Logo en balk', 'kzd-h--xl' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
  </div></div>
  <div class="kzd-band kzd-band--wit"><div class="kzd-binnen">
    <p class="kzd-lead" style="margin-top:0">Het logo komt in rood op wit of in wit op rood. Verder niets: niet uitrekken, niet omkleuren, geen schaduw.</p>
    <div class="kzd-logos">
      <div class="kzd-logovak kzd-logovak--w"><img src="<?php echo esc_url( $logo_r ); ?>" alt="Hoofdlogo in rood op wit" width="150" height="178"></div>
      <div class="kzd-logovak kzd-logovak--r"><img src="<?php echo esc_url( $logo_w ); ?>" alt="Hoofdlogo in wit op rood" width="150" height="178"></div>
      <div class="kzd-logovak kzd-logovak--w kzd-logovak--klein"><img src="<?php echo esc_url( $fill_r ); ?>" alt="Gevuld logo in rood op wit" width="64" height="76"><p><b>Filled, rood</b>Voor kleine weergave.</p></div>
      <div class="kzd-logovak kzd-logovak--r kzd-logovak--klein"><img src="<?php echo esc_url( $fill_w ); ?>" alt="Gevuld logo in wit op rood" width="64" height="76"><p><b>Filled, wit</b>Voor kleine weergave.</p></div>
    </div>
    <p class="kzd-tekst" style="margin-top:20px">Is het logo zo klein dat de lijnen van het hoofdlogo dichtlopen, gebruik dan de gevulde versie (filled). Die zit ook in de download.</p>
    <?php echo self::kop( 'Het balkmotief', 'kzd-h--l kzd-subkop' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
    <p class="kzd-tekst">Een rode balk onder precies 45 graden komt terug op elke post en op het ticket: als achtergrond, kader of hoekaccent. De balk heeft nooit een zichtbaar begin of einde: hij loopt aan beide kanten voorbij de rand van het vlak door. Niet in een andere hoek, niet in een andere kleur en niet als versiering zonder functie.</p>
    <div class="kzd-balken" role="img" aria-label="Een rode diagonale balk onder 45 graden"></div>
  </div></div>
</section>

<!-- 5. Taal -->
<section id="taal">
  <div class="kzd-band kzd-band--rood kzd-band--kop"><div class="kzd-binnen">
    <span class="kzd-nr">05</span>
    <?php echo self::kop( 'Taal en toon', 'kzd-h--xl' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
  </div></div>
  <div class="kzd-band kzd-band--wit"><div class="kzd-binnen">
    <div class="kzd-weniet" style="margin-top:0">
      <div class="kzd-wel"><h3><?php echo self::kop( 'Wel', 'kzd-h--m', 'span' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></h3>
        <ul>
          <li>Nederlands, met een vleugje Huissens dialect waar dat past: "Huusse'" in plaats van "Huissen".</li>
          <li>Feestelijk en informeel, en aanspreken met "je".</li>
          <li>Woorden met een apostrof, zoals <i>Huusse'</i> en <i>DÜH'</i>, houden die apostrof altijd.</li>
          <li>De spelling uit de <a href="https://grmynufrzcuaqanbarbq.supabase.co/functions/v1/woordenlijst" rel="noopener">woordenlijst van de vereniging</a> overnemen.</li>
        </ul></div>
      <div class="kzd-niet"><h3><?php echo self::kop( 'Niet', 'kzd-h--m', 'span' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></h3>
        <ul>
          <li>Emoji. Ontbreekt er een symbool, neem er een uit Apple's SF Symbols.</li>
          <li>Een spelling gokken, of overnemen uit een oude post.</li>
          <li>Een bal, zaal of datum verzinnen. Weet je het niet, laat het weg.</li>
          <li>Koppen in kleine letters of op volle breedte.</li>
        </ul></div>
    </div>
  </div></div>
</section>

<!-- Download -->
<section id="download">
  <div class="kzd-band kzd-band--rood"><div class="kzd-binnen">
    <?php echo self::kop( 'Download en AI', 'kzd-h--xl' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
    <p class="kzd-lead" style="font-size:24px;font-weight:600">Alles van deze pagina, zodat je er mee kunt werken.</p>
    <div class="kzd-down">
      <div class="kzd-kaart">
        <?php echo self::kop( 'Download de gids', 'kzd-h--m', 'h3' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
        <p>Een zipbestand met de regels als tekst, een stylesheet met de kleuren en de koppen, en het logo in rood en wit.</p>
        <a class="kzd-knop" href="<?php echo esc_url( $zip ); ?>" download><span>Download (zip)</span></a>
      </div>
      <div class="kzd-kaart">
        <?php echo self::kop( 'Link voor een AI', 'kzd-h--m', 'h3' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
        <p>Deze link leidt naar dezelfde regels als platte tekst. Geef hem aan elke AI, of plak de hele opdracht hieronder.</p>
        <code class="kzd-link" id="kzd-ai-link"><?php echo esc_html( $md ); ?></code>
        <button class="kzd-knop kzd-knop--uit" type="button" data-kopie="#kzd-ai-link"><span>Kopieer link</span></button>
      </div>
      <div class="kzd-kaart" style="grid-column:1/-1">
        <?php echo self::kop( 'Of kopieer de hele opdracht', 'kzd-h--m', 'h3' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
        <textarea class="kzd-prompt" id="kzd-prompt" readonly rows="3"><?php echo esc_textarea( $prompt ); ?></textarea>
        <button class="kzd-knop kzd-knop--uit" type="button" data-kopie="#kzd-prompt"><span>Kopieer opdracht</span></button>
        <div class="kzd-klaar" id="kzd-klaar" role="status" aria-live="polite"></div>
      </div>
    </div>
  </div></div>
</section>

</main>

<footer class="kzd-voet"><div class="kzd-binnen">
  <p>Stichting Huissens Carnavalsgezelschap de Kraonige Zwaone. Huusse' Helau!</p>
  <p>Neem contact op met Jan of via <a href="https://dekraonigezwaone.nl/" rel="noopener">de website</a>.</p>
</div></footer>

<script>
(function () {
  // Een versmalde tekst behoudt zijn oude breedte: haal die 20% weg uit knoppen en menu.
  function krap() {
    Array.prototype.forEach.call(document.querySelectorAll('.kzd-nav a span, .kzd-knop span'), function (el) {
      el.style.marginRight = '-' + (el.offsetWidth * 0.2) + 'px';
    });
  }
  krap();
  if (document.fonts && document.fonts.ready) { document.fonts.ready.then(krap); }
  // Spoorboekje: alleen op brede schermen, pas na de eerste kop, met het huidige hoofdstuk gemarkeerd.
  var spoor = document.getElementById('kzd-spoor');
  var hero = document.querySelector('.kzd-hero');
  var links = spoor ? spoor.querySelectorAll('a[data-hoofdstuk]') : [];
  var secties = Array.prototype.map.call(links, function (a) { return document.getElementById(a.getAttribute('data-hoofdstuk')); });
  function bijwerken() {
    if (!spoor) { return; }
    var grens = window.innerHeight * 0.4, huidig = -1;
    secties.forEach(function (sec, i) { if (sec && sec.getBoundingClientRect().top <= grens) { huidig = i; } });
    var banden = document.querySelectorAll('.kzd-hero, .kzd-band--rood');
    Array.prototype.forEach.call(links, function (a, i) {
      if (i === huidig) { a.setAttribute('aria-current', 'true'); } else { a.removeAttribute('aria-current'); }
      // Elke halte past zich aan: op een rode band wit, op een witte band rood en zwart.
      var r = a.parentNode.getBoundingClientRect(), y = r.top + r.height / 2, opRood = false;
      Array.prototype.forEach.call(banden, function (b) { var br = b.getBoundingClientRect(); if (br.top <= y && br.bottom > y) { opRood = true; } });
      a.parentNode.className = opRood ? 'op-rood' : '';
    });
    var naHero = hero ? hero.getBoundingClientRect().bottom < 60 : true;
    spoor.className = 'kzd-spoor' + (naHero ? ' kzd-spoor--zichtbaar' : '');
  }
  window.addEventListener('scroll', bijwerken, { passive: true });
  window.addEventListener('resize', bijwerken);
  bijwerken();
  var klaar = document.getElementById('kzd-klaar');
  var knoppen = document.querySelectorAll('[data-kopie]');
  function tekstVan(el) { return 'value' in el && el.tagName === 'TEXTAREA' ? el.value : el.textContent.trim(); }
  Array.prototype.forEach.call(knoppen, function (knop) {
    knop.addEventListener('click', function () {
      var bron = document.querySelector(knop.getAttribute('data-kopie'));
      if (!bron) { return; }
      var tekst = tekstVan(bron);
      var gelukt = function () { klaar.textContent = 'Gekopieerd.'; setTimeout(function () { klaar.textContent = ''; }, 2500); };
      var terugval = function () {
        var t = document.createElement('textarea');
        t.value = tekst; t.setAttribute('readonly', ''); t.style.position = 'fixed'; t.style.opacity = '0';
        document.body.appendChild(t); t.select();
        try { document.execCommand('copy') ? gelukt() : (klaar.textContent = 'Kopiëren lukte niet: selecteer de tekst en kopieer hem zelf.'); }
        catch (e) { klaar.textContent = 'Kopiëren lukte niet: selecteer de tekst en kopieer hem zelf.'; }
        document.body.removeChild(t);
      };
      if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(tekst).then(gelukt, terugval); } else { terugval(); }
    });
  });
})();
</script>
</body>
</html>
        <?php
        return ob_get_clean();
    }
}
