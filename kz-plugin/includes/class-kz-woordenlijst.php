<?php
/**
 * KZ Woordenlijst: de woordenlijst van KZ-Studio als woordenboek op
 * kraonigezwaone.nl/woordenlijst.
 *
 * Een losse pagina, buiten het thema om (zoals de Designgids en de
 * Link-In-Bio), dus zonder WordPress-pagina. De inhoud komt rechtstreeks uit
 * KZ-Studio (Toolbox -> Woordenlijst): de plugin roept met de anon-key de
 * functie woordenlijst_ophalen() aan (KZ-Studio migratie 0067), dezelfde
 * koppeling als de Link-In-Bio. Een wijziging in KZ-Studio staat er dus na
 * hooguit CACHE_SECONDEN op, zonder release of publiceerknop. Antwoordt
 * Supabase niet, dan toont de pagina de laatst bekende lijst.
 *
 * Alleen woord, betekenis, toelichting en categorie gaan de pagina in. De
 * functielijst ("Wie vervult welke functie") staat niet in deze lijst.
 *
 * De pagina is bewust een server-gerenderde pagina met een beetje JavaScript
 * erbovenop (zoeken en filteren): zonder JavaScript is hij gewoon te lezen.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class KZ_Woordenlijst {

    const PAD = 'woordenlijst';

    /** De laatste goede lijst, voor als Supabase even niet antwoordt. */
    const OPTIE_LAATST = 'kz_woordenlijst_laatst';
    const CACHE        = 'kz_woordenlijst';
    /** Kort, zodat een wijziging in KZ-Studio er bijna direct staat. */
    const CACHE_SECONDEN = 20;

    public static function init() {
        // Net als bij de Designgids: vóór de canonieke redirect van WordPress.
        add_action( 'parse_request', array( __CLASS__, 'misschien_tonen' ), 0 );
    }

    public static function pagina_url() {
        return trailingslashit( home_url( '/' . self::PAD ) );
    }

    /**
     * Het adres van de Edge Function woordvoorstel (KZ-Studio, 0079) voor het
     * formulier. Leeg als de Supabase-koppeling niet is ingesteld: dan zijn de
     * knoppen er niet.
     */
    public static function voorstel_url() {
        $url = untrailingslashit( (string) get_option( KZ_Link_In_Bio::OPTIE_URL, KZ_Link_In_Bio::STANDAARD_URL ) );
        return '' === $url ? '' : $url . '/functions/v1/woordvoorstel';
    }

    /** Is dit een verzoek voor /woordenlijst (met of zonder slash)? */
    public static function is_verzoek() {
        $uri   = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
        $pad   = rawurldecode( (string) wp_parse_url( $uri, PHP_URL_PATH ) );
        $basis = untrailingslashit( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) );
        return untrailingslashit( $pad ) === $basis . '/' . self::PAD;
    }

    public static function misschien_tonen() {
        if ( ! self::is_verzoek() ) {
            return;
        }
        $methode = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
        if ( 'GET' !== $methode && 'HEAD' !== $methode ) {
            return;
        }

        $woorden = self::woorden();

        if ( ! defined( 'DONOTCACHEPAGE' ) ) {
            define( 'DONOTCACHEPAGE', true );
        }
        status_header( 200 );
        header( 'Content-Type: text/html; charset=utf-8' );
        // Niet door de host of een cacheplugin laten bewaren: dan was "direct" niet waar.
        header( 'Cache-Control: no-cache, must-revalidate, max-age=0' );
        header( 'X-LiteSpeed-Cache-Control: no-cache' );
        if ( 'HEAD' !== $methode ) {
            echo self::render_pagina( $woorden ); // phpcs:ignore WordPress.Security.EscapeOutput -- render_pagina escapet zelf.
        }
        exit;
    }

    // ------------------------------------------------------------------
    // Ophalen
    // ------------------------------------------------------------------

    /**
     * De woorden: uit de cache, anders vers uit Supabase, en als dat mislukt
     * de laatste goede lijst. Een lege lijst als er nog nooit iets is
     * opgehaald.
     *
     * @return array[]
     */
    public static function woorden() {
        $cache = get_transient( self::CACHE );
        if ( is_array( $cache ) ) {
            return $cache;
        }
        if ( get_transient( self::CACHE . '_fout' ) ) {
            $laatst = get_option( self::OPTIE_LAATST );
            return is_array( $laatst ) ? $laatst : array();
        }

        $vers = self::ophalen();
        if ( is_array( $vers ) ) {
            set_transient( self::CACHE, $vers, self::CACHE_SECONDEN );
            update_option( self::OPTIE_LAATST, $vers, false );
            return $vers;
        }

        // Mislukt: niet bij elk bezoek opnieuw seconden op Supabase wachten.
        set_transient( self::CACHE . '_fout', 1, 15 );
        $laatst = get_option( self::OPTIE_LAATST );
        return is_array( $laatst ) ? $laatst : array();
    }

    /** Leegt de cache, zodat het volgende bezoek vers ophaalt. */
    public static function vergeet_cache() {
        delete_transient( self::CACHE );
        delete_transient( self::CACHE . '_fout' );
    }

    /** Roept woordenlijst_ophalen() aan met de anon-key van de Link-In-Bio-koppeling. */
    public static function ophalen() {
        $url     = untrailingslashit( (string) get_option( KZ_Link_In_Bio::OPTIE_URL, KZ_Link_In_Bio::STANDAARD_URL ) );
        $sleutel = trim( (string) get_option( KZ_Link_In_Bio::OPTIE_SLEUTEL, '' ) );
        if ( '' === $url || '' === $sleutel ) {
            return null;
        }

        $antwoord = wp_remote_post(
            $url . '/rest/v1/rpc/woordenlijst_ophalen',
            array(
                'timeout' => 3,
                'headers' => array(
                    'apikey'        => $sleutel,
                    'Authorization' => 'Bearer ' . $sleutel,
                    'Content-Type'  => 'application/json',
                    'Accept'        => 'application/json',
                ),
                'body'    => '{}',
            )
        );
        if ( is_wp_error( $antwoord ) || 200 !== wp_remote_retrieve_response_code( $antwoord ) ) {
            return null;
        }
        $json = json_decode( wp_remote_retrieve_body( $antwoord ), true );
        if ( ! is_array( $json ) ) {
            return null;
        }
        return self::schoon( $json );
    }

    /** Alleen de velden die we kennen, in de vorm die we verwachten, gesorteerd als in een woordenboek. */
    public static function schoon( array $json ) {
        $lijst = array();
        foreach ( $json as $w ) {
            if ( ! is_array( $w ) ) {
                continue;
            }
            $woord = isset( $w['woord'] ) && is_scalar( $w['woord'] ) ? trim( (string) $w['woord'] ) : '';
            if ( '' === $woord ) {
                continue;
            }
            $lijst[] = array(
                'woord'       => $woord,
                'betekenis'   => isset( $w['betekenis'] ) && is_scalar( $w['betekenis'] ) ? trim( (string) $w['betekenis'] ) : '',
                'toelichting' => isset( $w['toelichting'] ) && is_scalar( $w['toelichting'] ) ? trim( (string) $w['toelichting'] ) : '',
                'lidwoord'    => isset( $w['lidwoord'] ) && is_scalar( $w['lidwoord'] ) ? trim( (string) $w['lidwoord'] ) : '',
                'woordsoort'  => self::woordsoort_schoon( isset( $w['woordsoort'] ) && is_scalar( $w['woordsoort'] ) ? (string) $w['woordsoort'] : '' ),
                'meervoud'    => isset( $w['meervoud'] ) && is_scalar( $w['meervoud'] ) ? trim( (string) $w['meervoud'] ) : '',
                'varianten'   => self::varianten_schoon( isset( $w['varianten'] ) ? $w['varianten'] : array() ),
                'categorie'   => isset( $w['categorie'] ) && is_scalar( $w['categorie'] ) ? trim( (string) $w['categorie'] ) : '',
                'gewijzigd'   => isset( $w['gewijzigd'] ) && is_scalar( $w['gewijzigd'] ) ? (string) $w['gewijzigd'] : '',
            );
        }
        usort(
            $lijst,
            function ( $a, $b ) {
                $c = strcmp( self::sorteersleutel( $a['woord'] ), self::sorteersleutel( $b['woord'] ) );
                return 0 !== $c ? $c : strcmp( $a['woord'], $b['woord'] );
            }
        );
        return $lijst;
    }

    // ------------------------------------------------------------------
    // Woordenboekregels
    // ------------------------------------------------------------------

    /**
     * De woordsoorten met hun afkorting. Dezelfde lijst staat in KZ-Studio
     * (src/lib/woordsoorten.ts) en in de check van de database (0080): houd ze gelijk.
     */
    public static function woordsoorten() {
        return array(
            'zelfstandig naamwoord' => 'znw.',
            'werkwoord'             => 'ww.',
            'bijvoeglijk naamwoord' => 'bnw.',
            'bijwoord'              => 'bijw.',
            'voorzetsel'            => 'vz.',
            'tussenwerpsel'         => 'tw.',
            'uitdrukking'           => 'uitdr.',
            'eigennaam'             => 'eigenn.',
            'afkorting'             => 'afk.',
        );
    }

    /** De andere schrijfwijzes: alleen niet-lege tekst, hooguit 10. */
    private static function varianten_schoon( $lijst ) {
        $uit = array();
        if ( ! is_array( $lijst ) ) {
            return $uit;
        }
        foreach ( $lijst as $v ) {
            if ( is_scalar( $v ) && '' !== trim( (string) $v ) ) {
                $uit[] = trim( (string) $v );
            }
        }
        return array_slice( array_values( array_unique( $uit ) ), 0, 10 );
    }

    /** Alleen een bekende woordsoort komt door; anders leeg. */
    private static function woordsoort_schoon( $soort ) {
        $soort = trim( $soort );
        return isset( self::woordsoorten()[ $soort ] ) ? $soort : '';
    }

    /**
     * "'t Blèk" sorteert onder B en "De Krössel" onder K: een lidwoord vooraan,
     * accenten en leestekens tellen niet mee.
     */
    public static function sorteersleutel( $woord ) {
        $s = strtolower( remove_accents( $woord ) );
        $s = preg_replace( "/^(?:de|het|een|'t|\x{2019}t|d'n|d\x{2019}n|'n|\x{2019}n)\s+/u", '', $s );
        $s = preg_replace( '/[^a-z0-9 ]+/', '', $s );
        return trim( (string) $s );
    }

    /** De letter waaronder het woord staat: A-Z, of # voor een cijfer. */
    public static function letter( $woord ) {
        $s = self::sorteersleutel( $woord );
        $s = ltrim( $s );
        if ( '' === $s ) {
            return '#';
        }
        $eerste = strtoupper( $s[0] );
        return ( $eerste >= 'A' && $eerste <= 'Z' ) ? $eerste : '#';
    }

    /** Zoektekst: kleine letters en zonder accenten, zodat "krossel" ook "Krössel" vindt. */
    private static function zoektekst( $w ) {
        return strtolower( remove_accents( $w['woord'] . ' ' . $w['betekenis'] . ' ' . $w['toelichting'] . ' ' . $w['categorie'] . ' ' . $w['meervoud'] . ' ' . $w['woordsoort'] . ' ' . implode( ' ', $w['varianten'] ) ) );
    }

    /** Vaste woord van de dag: elke dag een ander woord met een betekenis. */
    private static function woord_van_de_dag( array $woorden ) {
        $kandidaten = array();
        foreach ( $woorden as $w ) {
            if ( '' !== $w['betekenis'] ) {
                $kandidaten[] = $w;
            }
        }
        if ( ! $kandidaten ) {
            return null;
        }
        $dag = wp_date( 'Y-m-d' );
        return $kandidaten[ abs( crc32( $dag ) ) % count( $kandidaten ) ];
    }

    // ------------------------------------------------------------------
    // Pagina
    // ------------------------------------------------------------------

    private static function kop( $tekst, $klasse = 'kzd-h--l', $tag = 'h2' ) {
        return '<' . $tag . ' class="kzd-h ' . esc_attr( $klasse ) . '">' . esc_html( $tekst ) . '</' . $tag . '>';
    }

    public static function render_pagina( array $woorden ) {
        $css1   = KZ_PLUGIN_URL . 'assets/css/kz-designgids.css?ver=' . rawurlencode( KZ_PLUGIN_VERSION );
        $css2   = KZ_PLUGIN_URL . 'assets/css/kz-woordenlijst.css?ver=' . rawurlencode( KZ_PLUGIN_VERSION );
        $fonts  = 'https://fonts.googleapis.com/css2?family=Roboto+Condensed:wght@700&family=Work+Sans:ital,wght@0,400;0,500;0,600;1,400&display=swap';
        $icoon  = KZ_PLUGIN_URL . 'assets/img/kz-logo-rood.svg';
        $logo_w = KZ_PLUGIN_URL . 'assets/img/kz-logo-wit.svg';
        $url    = self::pagina_url();
        $titel  = 'Woordenlijst van de Kraonige Zwaone';
        $omschr = 'Hoe schrijf je het ook alweer? Alle kraonige termen en Huissense woorden en een boel dialect';
        $voorstel_url = self::voorstel_url();

        // Groeperen per letter, en de categorieën bijhouden.
        $perletter  = array();
        $categorien = array();
        foreach ( $woorden as $w ) {
            $perletter[ self::letter( $w['woord'] ) ][] = $w;
            if ( '' !== $w['categorie'] ) {
                $categorien[ $w['categorie'] ] = true;
            }
        }
        $categorien = array_keys( $categorien );
        natcasesort( $categorien );

        $alle_letters = range( 'A', 'Z' );
        if ( isset( $perletter['#'] ) ) {
            array_unshift( $alle_letters, '#' );
        }
        // Eerst A-Z, het cijfer-hoofdstuk staat vooraan in een woordenboek.
        $volgorde = array_values( array_filter( $alle_letters, function ( $l ) use ( $perletter ) {
            return isset( $perletter[ $l ] );
        } ) );

        $aantal = count( $woorden );
        $vandaag = self::woord_van_de_dag( $woorden );
        $laatste = '';
        foreach ( $woorden as $w ) {
            if ( $w['gewijzigd'] > $laatste ) {
                $laatste = $w['gewijzigd'];
            }
        }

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
<meta name="theme-color" content="#e83f35">
<link rel="icon" type="image/svg+xml" href="<?php echo esc_url( $icoon ); ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="<?php echo esc_url( $fonts ); ?>">
<link rel="stylesheet" href="<?php echo esc_url( $css1 ); ?>">
<link rel="stylesheet" href="<?php echo esc_url( $css2 ); ?>">
</head>
<body class="kzd kzd-pagina kzw">

<header class="kzd-hero">
  <div class="kzd-binnen">
    <img class="kzd-logo" src="<?php echo esc_url( $logo_w ); ?>" alt="De Kraonige Zwaone" width="110" height="130">
    <?php echo self::kop( 'Woordenlijst', 'kzd-h--xxl', 'h1' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
    <p class="kzd-lead" style="font-size:24px;font-weight:600">Hoe schrijf je het ook alweer? Alle kraonige termen en Huissense woorden en een boel dialect</p>
    <?php if ( '' !== $voorstel_url && $aantal > 0 ) : ?>
    <p class="kzw-heroknop"><button type="button" class="kzd-knop kzd-knop--uit kzw-open" data-voorstel=""><span>Stel een wijziging of nieuw woord voor</span></button></p>
    <?php endif; ?>
  </div>
</header>

<?php if ( $aantal > 0 ) : ?>
<div class="kzw-balk" id="kzw-balk">
  <div class="kzd-binnen">
    <form class="kzw-zoek" role="search" onsubmit="return false">
      <label for="kzw-zoek" class="kzw-zoek__label">Zoek een woord</label>
      <input id="kzw-zoek" type="search" placeholder="Zoek een woord of betekenis" autocomplete="off" spellcheck="false">
    </form>
    <nav class="kzw-letters" aria-label="Letters">
      <?php foreach ( $alle_letters as $l ) : ?>
        <?php if ( isset( $perletter[ $l ] ) ) : ?>
          <a href="#letter-<?php echo esc_attr( '#' === $l ? 'cijfer' : strtolower( $l ) ); ?>" data-letter="<?php echo esc_attr( $l ); ?>"><?php echo esc_html( $l ); ?></a>
        <?php else : ?>
          <span aria-hidden="true"><?php echo esc_html( $l ); ?></span>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>
    <?php if ( $categorien ) : ?>
    <div class="kzw-chips" role="group" aria-label="Soort woord">
      <button type="button" class="kzw-chip" data-cat="" aria-pressed="true">Alles</button>
      <?php foreach ( $categorien as $c ) : ?>
        <button type="button" class="kzw-chip" data-cat="<?php echo esc_attr( $c ); ?>" aria-pressed="false"><?php echo esc_html( $c ); ?></button>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <p class="kzw-teller" id="kzw-teller" role="status" aria-live="polite" data-totaal="<?php echo esc_attr( (string) $aantal ); ?>"><?php echo esc_html( $aantal . ( 1 === $aantal ? ' woord' : ' woorden' ) ); ?></p>
  </div>
</div>

<main>
<?php if ( $vandaag ) : ?>
<section class="kzd-band kzd-band--rood kzw-dag" id="woord-van-de-dag" aria-label="Woord van de dag">
  <div class="kzd-binnen">
    <span class="kzw-dag__label">Woord van de dag</span>
    <p class="kzw-dag__woord"><?php echo self::kop( $vandaag['woord'], 'kzd-h--xl', 'span' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
    <p class="kzw-dag__betekenis"><?php echo esc_html( $vandaag['betekenis'] ); ?></p>
    <?php if ( '' !== $vandaag['toelichting'] ) : ?>
      <p class="kzw-dag__toelichting"><?php echo esc_html( $vandaag['toelichting'] ); ?></p>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<div class="kzd-band kzd-band--wit kzw-boek"><div class="kzd-binnen">
<?php foreach ( $volgorde as $l ) : ?>
  <section class="kzw-letter" id="letter-<?php echo esc_attr( '#' === $l ? 'cijfer' : strtolower( $l ) ); ?>" data-letter="<?php echo esc_attr( $l ); ?>">
    <h2 class="kzw-letter__kop"><span class="kzd-h kzd-h--xl"><?php echo esc_html( $l ); ?></span></h2>
    <dl class="kzw-lijst">
    <?php foreach ( $perletter[ $l ] as $w ) : ?>
      <div class="kzw-woord" id="<?php echo esc_attr( 'w-' . sanitize_title( $w['woord'] ) ); ?>" data-cat="<?php echo esc_attr( $w['categorie'] ); ?>" data-zoek="<?php echo esc_attr( self::zoektekst( $w ) ); ?>">
        <?php
        $gram = array();
        if ( '' !== $w['lidwoord'] ) {
            $gram[] = $w['lidwoord'];
        }
        if ( '' !== $w['woordsoort'] ) {
            $gram[] = self::woordsoorten()[ $w['woordsoort'] ];
        }
        ?>
        <dt><a href="#<?php echo esc_attr( 'w-' . sanitize_title( $w['woord'] ) ); ?>"><?php echo esc_html( $w['woord'] ); ?></a><?php if ( $gram ) : ?> <span class="kzw-gram"<?php echo '' !== $w['woordsoort'] ? ' title="' . esc_attr( $w['woordsoort'] ) . '"' : ''; ?>><?php echo esc_html( implode( ' · ', $gram ) ); ?></span><?php endif; ?><?php if ( '' !== $w['categorie'] ) : ?> <span class="kzw-cat"><?php echo esc_html( $w['categorie'] ); ?></span><?php endif; ?></dt>
        <?php if ( $w['varianten'] ) : ?><dd class="kzw-meervoud">ook geschreven als: <?php echo esc_html( implode( ' · ', $w['varianten'] ) ); ?></dd><?php endif; ?>
        <?php if ( '' !== $w['meervoud'] ) : ?><dd class="kzw-meervoud">meervoud: <?php echo esc_html( $w['meervoud'] ); ?></dd><?php endif; ?>
        <?php if ( '' !== $w['betekenis'] ) : ?><dd class="kzw-betekenis"><?php echo esc_html( $w['betekenis'] ); ?></dd><?php endif; ?>
        <?php if ( '' !== $w['toelichting'] ) : ?><dd class="kzw-toelichting"><?php echo esc_html( $w['toelichting'] ); ?></dd><?php endif; ?>
        <?php if ( '' !== $voorstel_url ) : ?><dd class="kzw-voorstel"><button type="button" class="kzw-link kzw-open" data-voorstel="<?php echo esc_attr( $w['woord'] ); ?>">Wijziging voorstellen</button></dd><?php endif; ?>
      </div>
    <?php endforeach; ?>
    </dl>
  </section>
<?php endforeach; ?>
  <p class="kzw-leeg" id="kzw-leeg" hidden>Dit woord staat er (nog) niet in. Zoek je iets anders, of bekijk alle woorden.<?php if ( '' !== $voorstel_url ) : ?> <button type="button" class="kzw-link kzw-open" id="kzw-leeg-knop" data-voorstel="">Stel het voor</button><?php endif; ?></p>
  <?php if ( '' !== $voorstel_url ) : ?>
  <div class="kzw-mis">
    <?php echo self::kop( 'Mis je een woord?', 'kzd-h--l', 'h2' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
    <p>Staat er iets niet in, of klopt iets niet? Laat het ons weten. Het team kijkt ernaar en past de woordenlijst aan.</p>
    <button type="button" class="kzd-knop kzw-open" data-voorstel=""><span>Stel een wijziging of nieuw woord voor</span></button>
  </div>
  <?php endif; ?>
</div></div>
</main>

<?php if ( '' !== $voorstel_url ) : ?>
<dialog class="kzw-dialoog" id="kzw-dialoog" aria-labelledby="kzw-dialoog-titel" data-url="<?php echo esc_url( $voorstel_url ); ?>">
  <form method="dialog" class="kzw-form" id="kzw-form" novalidate>
    <h2 class="kzw-dialoog__titel" id="kzw-dialoog-titel">Stel een wijziging of nieuw woord voor</h2>
    <div class="kzw-gedaan" id="kzw-gedaan" hidden>
      <p><strong>Dank je wel!</strong> Je voorstel is binnen. Het team kijkt ernaar. Er verandert niets vanzelf in de woordenlijst.</p>
      <p><button type="button" class="kzd-knop" id="kzw-sluit-klaar"><span>Sluiten</span></button></p>
    </div>
    <div id="kzw-velden">
      <label for="kzw-woord">Over welk woord gaat het? <small>(leeg laten bij een nieuw woord kan ook)</small></label>
      <input id="kzw-woord" name="woord" type="text" maxlength="120" autocomplete="off">
      <label for="kzw-voorstel">Wat stel je voor? <small>(verplicht)</small></label>
      <textarea id="kzw-voorstel" name="voorstel" rows="5" maxlength="1000" required></textarea>
      <label for="kzw-naam">Je naam <small>(mag leeg)</small></label>
      <input id="kzw-naam" name="naam" type="text" maxlength="80" autocomplete="name">
      <label for="kzw-contact">Hoe kunnen we je bereiken? <small>(mag leeg, alleen als je een reactie wilt)</small></label>
      <input id="kzw-contact" name="contact" type="text" maxlength="120" autocomplete="email">
      <div class="kzw-val" aria-hidden="true"><label for="kzw-website">Laat dit veld leeg</label><input id="kzw-website" name="website" type="text" tabindex="-1" autocomplete="off"></div>
      <p class="kzw-uitleg">Je voorstel komt in de chat van het team van de Kraonige Zwaone. We bewaren niets anders van je dan wat je hier invult.</p>
      <p class="kzw-fout" id="kzw-fout" role="alert" hidden></p>
      <div class="kzw-knoppen">
        <button type="submit" class="kzd-knop" id="kzw-verstuur"><span>Versturen</span></button>
        <button type="button" class="kzd-knop kzd-knop--uit" id="kzw-annuleer"><span>Annuleren</span></button>
      </div>
    </div>
  </form>
</dialog>
<?php endif; ?>

<?php else : ?>
<main>
<div class="kzd-band kzd-band--wit"><div class="kzd-binnen">
  <p class="kzd-lead" style="margin-top:0">De woordenlijst is op dit moment niet te laden. Probeer het over een paar minuten nog eens.</p>
</div></div>
</main>
<?php endif; ?>

<footer class="kzd-voet"><div class="kzd-binnen">
  <?php if ( '' !== $laatste && false !== strtotime( $laatste ) ) : ?>
  <p>Laatst bijgewerkt op <?php echo esc_html( wp_date( 'j F Y', strtotime( $laatste ) ) ); ?>.</p>
  <?php endif; ?>
  <p>Stichting Huissens Carnavalsgezelschap de Kraonige Zwaone. Huusse' Helau!</p>
  <p><a href="https://dekraonigezwaone.nl/" rel="noopener">Naar de website</a></p>
</div></footer>

<script>
(function () {
  // Een versmalde knoptekst behoudt zijn oude breedte: haal die 20% weg (zoals op /design).
  function krap() {
    Array.prototype.forEach.call(document.querySelectorAll('.kzd-knop span'), function (el) {
      el.style.marginRight = '-' + (el.offsetWidth * 0.2) + 'px';
    });
  }
  krap();
  if (document.fonts && document.fonts.ready) { document.fonts.ready.then(krap); }
  var zoek = document.getElementById('kzw-zoek');
  if (!zoek) { return; }
  var balk = document.getElementById('kzw-balk');
  var woorden = Array.prototype.slice.call(document.querySelectorAll('.kzw-woord'));
  var letters = Array.prototype.slice.call(document.querySelectorAll('.kzw-letter'));
  var letterlinks = Array.prototype.slice.call(document.querySelectorAll('.kzw-letters a'));
  var chips = Array.prototype.slice.call(document.querySelectorAll('.kzw-chip'));
  var leeg = document.getElementById('kzw-leeg');
  var teller = document.getElementById('kzw-teller');
  var dag = document.getElementById('woord-van-de-dag');
  var totaal = parseInt(teller.getAttribute('data-totaal'), 10) || woorden.length;
  var cat = '';

  function schoon(t) {
    t = (t || '').toLowerCase();
    return t.normalize ? t.normalize('NFD').replace(/[\u0300-\u036f]/g, '') : t;
  }

  function filter() {
    var q = schoon(zoek.value.trim());
    var zichtbaar = 0;
    woorden.forEach(function (w) {
      var ok = (!cat || w.getAttribute('data-cat') === cat) && (!q || w.getAttribute('data-zoek').indexOf(q) !== -1);
      w.hidden = !ok;
      if (ok) { zichtbaar++; }
    });
    letters.forEach(function (sec) {
      var heeft = sec.querySelector('.kzw-woord:not([hidden])');
      sec.hidden = !heeft;
    });
    letterlinks.forEach(function (a) {
      var sec = document.querySelector(a.getAttribute('href'));
      var uit = sec && sec.hidden;
      a.classList.toggle('kzw-uit', !!uit);
    });
    if (dag) { dag.hidden = !!(q || cat); }
    leeg.hidden = zichtbaar !== 0;
    var gefilterd = q || cat;
    teller.textContent = gefilterd
      ? zichtbaar + (zichtbaar === 1 ? ' woord gevonden' : ' woorden gevonden')
      : totaal + (totaal === 1 ? ' woord' : ' woorden');
  }

  zoek.addEventListener('input', filter);
  chips.forEach(function (chip) {
    chip.addEventListener('click', function () {
      cat = chip.getAttribute('data-cat');
      chips.forEach(function (c) { c.setAttribute('aria-pressed', c === chip ? 'true' : 'false'); });
      filter();
    });
  });

  // Naar een letter springen: net onder de plakkende balk stoppen.
  letterlinks.forEach(function (a) {
    a.addEventListener('click', function (e) {
      var sec = document.querySelector(a.getAttribute('href'));
      if (!sec || sec.hidden) { return; }
      e.preventDefault();
      var y = sec.getBoundingClientRect().top + window.pageYOffset - (balk ? balk.offsetHeight : 0) + 1;
      window.scrollTo(0, y);
      if (history.replaceState) { history.replaceState(null, '', a.getAttribute('href')); }
    });
  });

  // Een link naar één woord (#w-boes) laat dat woord even oplichten.
  function markeer() {
    var id = location.hash.slice(1);
    woorden.forEach(function (w) { w.classList.remove('kzw-actief'); });
    if (!id || id.indexOf('w-') !== 0) { return; }
    var w = document.getElementById(id);
    if (w) {
      w.classList.add('kzw-actief');
      var y = w.getBoundingClientRect().top + window.pageYOffset - (balk ? balk.offsetHeight : 0) - 16;
      window.scrollTo(0, y);
    }
  }
  window.addEventListener('hashchange', markeer);
  markeer();

  // Voorstellen: een formulier in een venster, rechtstreeks naar KZ-Studio.
  var dialoog = document.getElementById('kzw-dialoog');
  if (dialoog && typeof dialoog.showModal === 'function') {
    var form = document.getElementById('kzw-form');
    var velden = document.getElementById('kzw-velden');
    var gedaan = document.getElementById('kzw-gedaan');
    var fout = document.getElementById('kzw-fout');
    var verstuur = document.getElementById('kzw-verstuur');
    var geopend = 0;
    var herstel = null;

    function open(woord) {
      form.reset();
      document.getElementById('kzw-woord').value = woord || '';
      velden.hidden = false; gedaan.hidden = true; fout.hidden = true; fout.textContent = '';
      verstuur.disabled = false;
      geopend = Date.now();
      herstel = document.activeElement;
      dialoog.showModal();
      document.getElementById(woord ? 'kzw-voorstel' : 'kzw-woord').focus();
    }
    function sluit() { dialoog.close(); if (herstel && herstel.focus) { herstel.focus(); } }

    Array.prototype.forEach.call(document.querySelectorAll('.kzw-open'), function (knop) {
      knop.addEventListener('click', function () {
        var woord = knop.getAttribute('data-voorstel') || '';
        if (!woord && knop.id === 'kzw-leeg-knop') { woord = zoek.value.trim(); }
        open(woord);
      });
    });
    document.getElementById('kzw-annuleer').addEventListener('click', sluit);
    document.getElementById('kzw-sluit-klaar').addEventListener('click', sluit);
    // Een klik naast het venster sluit het.
    dialoog.addEventListener('click', function (e) { if (e.target === dialoog) { sluit(); } });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      fout.hidden = true;
      var tekst = document.getElementById('kzw-voorstel').value.trim();
      if (tekst.length < 5) {
        fout.textContent = 'Vertel kort wat je voorstelt.'; fout.hidden = false;
        document.getElementById('kzw-voorstel').focus();
        return;
      }
      verstuur.disabled = true;
      fetch(dialoog.getAttribute('data-url'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          woord: document.getElementById('kzw-woord').value,
          voorstel: tekst,
          naam: document.getElementById('kzw-naam').value,
          contact: document.getElementById('kzw-contact').value,
          website: document.getElementById('kzw-website').value,
          t: geopend
        })
      }).then(function (r) {
        return r.json().catch(function () { return {}; }).then(function (j) { return { ok: r.ok, j: j }; });
      }).then(function (res) {
        if (res.ok && res.j.ok) {
          velden.hidden = true; gedaan.hidden = false;
          document.getElementById('kzw-sluit-klaar').focus();
        } else {
          fout.textContent = res.j.fout || 'Het versturen lukt nu even niet. Probeer het later nog eens.';
          fout.hidden = false; verstuur.disabled = false;
        }
      }).catch(function () {
        fout.textContent = 'Het versturen lukt nu even niet. Controleer je verbinding en probeer het nog eens.';
        fout.hidden = false; verstuur.disabled = false;
      });
    });
  }
})();
</script>
</body>
</html>
        <?php
        return ob_get_clean();
    }
}
