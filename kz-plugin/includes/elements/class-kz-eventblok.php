<?php
/**
 * KZ-Eventblok Lijst — shortcode [kz_eventblok]
 *
 * Eén element voor de hele lijst evenementen op de homepage, in plaats van
 * losse KZ-Event Blokken. Welke evenementen erin staan kies je in KZ-Studio
 * (Website → EventBlok), uit de evenementenkalender (Toolbox → Evenementen).
 * Die gegevens staan in Supabase; deze klasse haalt ze op via de openbare
 * functie eventblok_ophalen() (KZ-Studio, migratie 0068) met hetzelfde
 * Supabase-adres en dezelfde anon-key als de Link-In-Bio, bewaart ze een
 * minuut en valt bij een storing terug op de laatste goede versie.
 *
 * Elk evenement wordt precies hetzelfde blok als KZ-Event Blok (dezelfde
 * klassen en CSS in style.css). Een evenement met onderdelen ("Onderdeel van"
 * in de kalender) krijgt rechts een driehoekje dat de onderdelen ingesprongen
 * uitklapt (8.46.0); een onderdeel dat ook zelf in de lijst staat, verhuist dan
 * van zijn eigen regel naar die ingesprongen lijst (assets/js/kz-eventblok.js). Vanaf de dag na de einddatum is een
 * evenement "verleden" en krijgt het de lichte variant — dezelfde regel als
 * isVerleden() in KZ-Studio (src/lib/kalender.ts); houd ze gelijk.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class KZ_Element_Eventblok {

    const SHORTCODE = 'kz_eventblok';

    /** De laatste goede lijst, voor als Supabase even niet antwoordt. */
    const OPTIE_LAATST   = 'kz_eventblok_laatst';
    /** Wanneer en met welk resultaat er voor het laatst is opgehaald. */
    const OPTIE_STATUS   = 'kz_eventblok_status';
    const CACHE          = 'kz_eventblok';
    const CACHE_SECONDEN = 60;

    const MAANDEN = array( 'JAN', 'FEB', 'MRT', 'APR', 'MEI', 'JUN', 'JUL', 'AUG', 'SEP', 'OKT', 'NOV', 'DEC' );

    public static function register_shortcode() {
        add_shortcode( self::SHORTCODE, array( __CLASS__, 'render' ) );
    }

    public static function register_vc_map() {
        if ( ! function_exists( 'vc_map' ) ) {
            return;
        }
        vc_map(
            array(
                'name'        => 'KZ-Eventblok Lijst',
                'base'        => self::SHORTCODE,
                'description' => __( 'De evenementen die in KZ-Studio (Website → EventBlok) zijn aangevinkt.', 'kz-plugin' ),
                'category'    => 'Kraonige Zwaone',
                'icon'        => 'kz-icon-event',
                'params'      => array(
                    array(
                        'type'        => 'textfield',
                        'heading'     => __( 'Ruimte tussen de blokken (px)', 'kz-plugin' ),
                        'param_name'  => 'margin_bottom',
                        'std'         => '10',
                        'description' => __( 'Zelfde als de onderste marge van KZ-Event Blok (standaard 10px).', 'kz-plugin' ),
                    ),
                    array(
                        'type'        => 'textfield',
                        'heading'     => __( 'Tekst als de lijst leeg is', 'kz-plugin' ),
                        'param_name'  => 'leeg_tekst',
                        'std'         => '',
                        'description' => __( 'Leeg = niets tonen.', 'kz-plugin' ),
                    ),
                    array(
                        'type'       => 'textfield',
                        'heading'    => __( 'Extra CSS-klasse', 'kz-plugin' ),
                        'param_name' => 'el_class',
                    ),
                ),
            )
        );
    }

    public static function render( $atts ) {
        // Een wijziging in KZ-Studio, en een evenement dat "verleden" wordt,
        // moeten binnen een paar minuten zichtbaar zijn.
        do_action( 'litespeed_control_set_ttl', 300 );
        $atts = shortcode_atts(
            array(
                'margin_bottom' => '10',
                'leeg_tekst'    => '',
                'el_class'      => '',
            ),
            $atts,
            self::SHORTCODE
        );

        $lijst = self::gegevens();
        if ( null === $lijst ) {
            return self::uitleg( 'nog geen gegevens uit KZ-Studio opgehaald' );
        }

        $klasse = trim( 'kz-eventblok-lijst ' . implode( ' ', array_map( 'sanitize_html_class', preg_split( '/\s+/', (string) $atts['el_class'] ) ) ) );

        if ( empty( $lijst ) ) {
            $leeg = trim( (string) $atts['leeg_tekst'] );
            if ( '' === $leeg ) {
                return self::uitleg( 'er staan geen evenementen in het EventBlok' );
            }
            return '<div class="' . esc_attr( $klasse ) . '"><p class="kz-eventblok-leeg">' . esc_html( $leeg ) . '</p></div>';
        }

        $marge = trim( (string) $atts['margin_bottom'] );
        $marge = preg_match( '/^\d+$/', $marge ) ? absint( $marge ) : 10;
        $stijl = ' style="margin-bottom:' . esc_attr( $marge ) . 'px;"';

        $vandaag = apply_filters( 'kz_eventblok_vandaag', current_time( 'Y-m-d' ) );
        $lijst   = array_map(
            function ( $ev ) {
                return $ev + array( 'id' => '', 'ouder' => '', 'sub' => array() );
            },
            $lijst
        );
        $plan = self::indeling( $lijst, $vandaag );
        $uit  = '<div class="' . esc_attr( $klasse ) . '">';
        $eerder_gedaan = false;
        foreach ( $lijst as $ev ) {
            if ( $plan && in_array( $ev['id'] . '|' . $ev['titel'] . '|' . $ev['start'], $plan['eerder'], true ) ) {
                if ( ! $eerder_gedaan ) {
                    $eerder_gedaan = true;
                    $anderen       = array_values( array_filter( $lijst, function ( $x ) use ( $plan ) {
                        return in_array( $x['id'] . '|' . $x['titel'] . '|' . $x['start'], $plan['eerder'], true );
                    } ) );
                    $uit .= self::eerder( $anderen, $stijl, $vandaag );
                }
                continue;
            }
            if ( ! empty( $ev['sub'] ) && '' !== $ev['id'] ) {
                $uit .= self::groep( $ev, $stijl, $vandaag, $plan && $plan['open'] === $ev['id'] );
                continue;
            }
            $rij = self::blok( $ev, $stijl, $vandaag );
            // Een onderdeel dat ook in de lijst staat: weg zodra zijn ouder openklapt.
            if ( '' !== $ev['ouder'] ) {
                $verborgen = $plan && $plan['open'] === $ev['ouder'] ? ' hidden' : '';
                $uit .= '<div class="kz-eventblok-los" data-kz-ouder="' . esc_attr( $ev['ouder'] ) . '"' . $verborgen . '>' . $rij . '</div>';
            } else {
                $uit .= $rij;
            }
        }
        if ( strpos( $uit, 'kz-eventblok-groep' ) !== false ) {
            wp_enqueue_script( 'kz-eventblok' );
        }
        return $uit . '</div>';
    }

    /** Dagen na de einddatum van het hoofdevenement waarin de lijst nog zo staat. */
    const EERDER_DAGEN_NA = 7;

    /**
     * Zijn alle andere hoofdevenementen voorbij en komt (of is) er nog één
     * evenement met onderdelen (5 Dolle Dagen), dan gaan die andere samen in
     * "Eerdere events" en staat dat ene open. Tot en met een week na zijn
     * einddatum; daarna weer de gewone lijst. Een onderdeel telt niet als ander
     * event. Voorbij = vanaf de dag na de einddatum. Gelijk aan
     * eventblokIndeling() in KZ-Studio (src/lib/kalender.ts).
     *
     * @return array{open:string,eerder:string[]}|null
     */
    public static function indeling( array $lijst, $vandaag ) {
        $groep   = null;
        $anderen = array();
        foreach ( $lijst as $ev ) {
            $ev += array( 'id' => '', 'ouder' => '', 'sub' => array() );
            if ( '' !== $ev['ouder'] ) {
                continue;
            }
            if ( ! empty( $ev['sub'] ) && '' !== $ev['id'] ) {
                if ( null !== $groep ) {
                    return null; // Twee hoofdevenementen met onderdelen: geen vaste keuze.
                }
                $groep = $ev;
                continue;
            }
            $anderen[] = $ev;
        }
        if ( null === $groep || empty( $anderen ) ) {
            return null;
        }
        foreach ( $anderen as $ev ) {
            if ( ! self::is_verleden( $ev['start'], $ev['eind'], $vandaag ) ) {
                return null;
            }
        }
        $eind  = '' !== $groep['eind'] ? $groep['eind'] : $groep['start'];
        $tot   = gmdate( 'Y-m-d', strtotime( $eind . ' 12:00:00 UTC' ) + self::EERDER_DAGEN_NA * 86400 );
        if ( $vandaag > $tot ) {
            return null;
        }
        $sleutels = array();
        foreach ( $anderen as $ev ) {
            $sleutels[] = $ev['id'] . '|' . $ev['titel'] . '|' . $ev['start'];
        }
        return array(
            'open'   => $groep['id'],
            'eerder' => $sleutels,
        );
    }

    /** De regel "Eerdere events": dicht, met de voorbije evenementen eronder. */
    private static function eerder( array $anderen, $stijl, $vandaag ) {
        $sub = '';
        foreach ( $anderen as $ev ) {
            $sub .= self::blok( $ev, $stijl, $vandaag );
        }
        $knop = '<button type="button" class="kz-eventblok-pijl" aria-expanded="false" aria-label="' . esc_attr__( 'Toon eerdere events', 'kz-plugin' ) . '">'
            . '<svg viewBox="0 0 24 20" width="26" height="22" aria-hidden="true" focusable="false"><path d="M12 2 L23 18 H1 Z" fill="currentColor"/></svg></button>';
        return '<div class="kz-eventblok-groep kz-eventblok-eerder" data-kz-standaard="dicht" data-kz-id="eerder">'
            . '<div class="KZ-EVENTHOME-BLOK KZ-EVENTHOME--licht kz-eventblok-kop"' . $stijl . '>'
            . '<div class="kz-eventblok-tekst"><div class="KZ-EVENTHOME-TITEL">' . esc_html__( 'EERDERE EVENTS', 'kz-plugin' ) . '</div></div>' . $knop . '</div>'
            . '<div class="kz-eventblok-sub" hidden>' . $sub . '</div>'
            . '</div>';
    }

    /** De binnenkant van een blok: datum en titel. */
    private static function binnenkant( $ev ) {
        $titel = function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $ev['titel'], 'UTF-8' ) : strtoupper( $ev['titel'] );
        return '<div class="KZ-EVENTHOME-DATUM">' . esc_html( self::datum( $ev['start'] ) ) . '</div>'
            . '<div class="KZ-EVENTHOME-TITEL">' . esc_html( $titel ) . '</div>';
    }

    private static function klassen( $ev, $vandaag ) {
        $klassen = 'KZ-EVENTHOME-BLOK';
        if ( self::is_verleden( $ev['start'], $ev['eind'], $vandaag ) ) {
            $klassen .= ' KZ-EVENTHOME--licht';
        }
        return $klassen;
    }

    private static function href( $link ) {
        return 0 === strpos( $link, '/' ) ? home_url( $link ) : $link;
    }

    /** Een gewoon blok: een link als er een adres is, anders een vlak. */
    private static function blok( $ev, $stijl, $vandaag ) {
        $klassen = self::klassen( $ev, $vandaag );
        $binnen  = self::binnenkant( $ev );
        if ( '' !== $ev['link'] ) {
            return '<a class="' . esc_attr( $klassen ) . '" href="' . esc_url( self::href( $ev['link'] ) ) . '"' . $stijl . '>' . $binnen . '</a>';
        }
        return '<div class="' . esc_attr( $klassen ) . '"' . $stijl . '>' . $binnen . '</div>';
    }

    /**
     * Een evenement met onderdelen: het blok met rechts een driehoekje, en
     * daaronder (verborgen tot je uitklapt) de onderdelen, ingesprongen. De
     * tekst blijft een link als er een adres is; het driehoekje klapt uit.
     */
    private static function groep( $ev, $stijl, $vandaag, $open = false ) {
        $klassen = self::klassen( $ev, $vandaag ) . ' kz-eventblok-kop';
        $binnen  = self::binnenkant( $ev );
        $tekst   = '' !== $ev['link']
            ? '<a class="kz-eventblok-tekst" href="' . esc_url( self::href( $ev['link'] ) ) . '">' . $binnen . '</a>'
            : '<div class="kz-eventblok-tekst">' . $binnen . '</div>';
        $knop = '<button type="button" class="kz-eventblok-pijl" aria-expanded="' . ( $open ? 'true' : 'false' ) . '" aria-label="'
            . esc_attr( sprintf( /* translators: %s: titel */ __( 'Toon onderdelen van %s', 'kz-plugin' ), $ev['titel'] ) ) . '">'
            . '<svg viewBox="0 0 24 20" width="26" height="22" aria-hidden="true" focusable="false"><path d="M12 2 L23 18 H1 Z" fill="currentColor"/></svg></button>';

        $sub = '';
        foreach ( $ev['sub'] as $onderdeel ) {
            $sub .= self::blok( $onderdeel, $stijl, $vandaag );
        }

        return '<div class="kz-eventblok-groep' . ( $open ? ' kz-eventblok-open' : '' ) . '" data-kz-standaard="' . ( $open ? 'open' : 'dicht' ) . '" data-kz-id="' . esc_attr( $ev['id'] ) . '">'
            . '<div class="' . esc_attr( $klassen ) . '"' . $stijl . '>' . $tekst . $knop . '</div>'
            . '<div class="kz-eventblok-sub"' . ( $open ? '' : ' hidden' ) . '>' . $sub . '</div>'
            . '</div>';
    }

    /**
     * Verleden = vanaf de dag na de einddatum. Datums als "YYYY-MM-DD", dus
     * een tekstvergelijking is genoeg; vandaag in de tijdzone van de site.
     */
    public static function is_verleden( $start, $eind, $vandaag = null ) {
        $vandaag = null === $vandaag ? current_time( 'Y-m-d' ) : $vandaag;
        $eind    = '' !== $eind ? $eind : $start;
        return '' !== $eind && $vandaag > $eind;
    }

    /** "2026-11-11" → "11 NOV", zoals KZ-Event Blok het toont. */
    private static function datum( $iso ) {
        if ( ! preg_match( '/^\d{4}-(\d{2})-(\d{2})$/', $iso, $m ) ) {
            return '';
        }
        return $m[2] . ' ' . self::MAANDEN[ (int) $m[1] - 1 ];
    }

    /** Voor redacteuren een HTML-commentaar waarom er niets staat; bezoekers zien niets. */
    private static function uitleg( $reden ) {
        if ( ! current_user_can( 'edit_posts' ) ) {
            return '';
        }
        return '<!-- KZ-Eventblok Lijst: ' . esc_html( $reden ) . ' -->';
    }

    // ------------------------------------------------------------------
    // Ophalen
    // ------------------------------------------------------------------

    /**
     * De lijst: uit de cache, anders vers uit Supabase, en als dat mislukt de
     * laatste goede versie. Null als er nog nooit iets is opgehaald.
     *
     * @return array<int,array{titel:string,start:string,eind:string,link:string,id:string,ouder:string,sub:array}>|null
     */
    public static function gegevens() {
        $cache = get_transient( self::CACHE );
        if ( is_array( $cache ) ) {
            return $cache;
        }

        if ( get_transient( self::CACHE . '_fout' ) ) {
            $laatst = get_option( self::OPTIE_LAATST );
            return is_array( $laatst ) ? $laatst : null;
        }

        $vers = self::ophalen();
        if ( is_array( $vers ) ) {
            set_transient( self::CACHE, $vers, self::CACHE_SECONDEN );
            update_option( self::OPTIE_LAATST, $vers, false );
            return $vers;
        }

        $laatst = get_option( self::OPTIE_LAATST );
        if ( is_array( $laatst ) ) {
            set_transient( self::CACHE, $laatst, self::CACHE_SECONDEN );
            return $laatst;
        }
        set_transient( self::CACHE . '_fout', 1, MINUTE_IN_SECONDS );
        return null;
    }

    /** Leegt de cache, zodat het volgende bezoek vers ophaalt. */
    public static function vergeet_cache() {
        delete_transient( self::CACHE );
        delete_transient( self::CACHE . '_fout' );
    }

    /** Roept eventblok_ophalen() aan; geeft de opgeschoonde lijst terug, of null bij een fout. */
    public static function ophalen() {
        $url     = untrailingslashit( (string) get_option( KZ_Link_In_Bio::OPTIE_URL, KZ_Link_In_Bio::STANDAARD_URL ) );
        $sleutel = trim( (string) get_option( KZ_Link_In_Bio::OPTIE_SLEUTEL, '' ) );

        if ( '' === $url || '' === $sleutel ) {
            self::zet_status( false, 'Supabase-adres of anon-key ontbreekt (KZ Plugin → Link-In-Bio).' );
            return null;
        }

        $antwoord = wp_remote_post(
            $url . '/rest/v1/rpc/eventblok_ophalen',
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

        if ( is_wp_error( $antwoord ) ) {
            self::zet_status( false, $antwoord->get_error_message() );
            return null;
        }
        $code = wp_remote_retrieve_response_code( $antwoord );
        $json = json_decode( wp_remote_retrieve_body( $antwoord ), true );
        if ( 200 !== $code || ! is_array( $json ) ) {
            $melding = is_array( $json ) && isset( $json['message'] ) ? $json['message'] : 'HTTP ' . $code;
            self::zet_status( false, $melding );
            return null;
        }

        $schoon = self::schoon( $json );
        self::zet_status( true, count( $schoon ) . ' evenement(en) in het blok' );
        return $schoon;
    }

    private static function zet_status( $ok, $melding ) {
        update_option(
            self::OPTIE_STATUS,
            array(
                'ok'      => (bool) $ok,
                'melding' => (string) $melding,
                'tijd'    => time(),
            ),
            false
        );
    }

    /** Alleen geldige datums, een titel, en een https-adres of een pad op de site. */
    private static function schoon_een( $ev ) {
        if ( ! is_array( $ev ) ) {
            return null;
        }
        $titel = isset( $ev['titel'] ) && is_string( $ev['titel'] ) ? trim( sanitize_text_field( $ev['titel'] ) ) : '';
        $start = isset( $ev['start'] ) && is_string( $ev['start'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $ev['start'] ) ? $ev['start'] : '';
        $eind  = isset( $ev['eind'] ) && is_string( $ev['eind'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $ev['eind'] ) ? $ev['eind'] : $start;
        $link  = isset( $ev['link'] ) && is_string( $ev['link'] ) ? trim( $ev['link'] ) : '';
        if ( '' === $titel || '' === $start ) {
            return null;
        }
        if ( ! preg_match( '#^https://\S+$#i', $link ) && ! preg_match( '#^/\S*$#', $link ) ) {
            $link = '';
        }
        return array(
            'titel' => $titel,
            'start' => $start,
            'eind'  => $eind < $start ? $start : $eind,
            'link'  => $link,
        );
    }

    private static function schoon( array $json ) {
        $schoon = array();
        foreach ( $json as $ev ) {
            $een = self::schoon_een( $ev );
            if ( null === $een ) {
                continue;
            }
            $id = isset( $ev['id'] ) && is_string( $ev['id'] ) && preg_match( '/^[0-9a-f-]{36}$/i', $ev['id'] ) ? $ev['id'] : '';
            $ouder = isset( $ev['ouder'] ) && is_string( $ev['ouder'] ) && preg_match( '/^[0-9a-f-]{36}$/i', $ev['ouder'] ) ? $ev['ouder'] : '';
            $sub = array();
            if ( '' !== $id && isset( $ev['sub'] ) && is_array( $ev['sub'] ) ) {
                foreach ( $ev['sub'] as $onderdeel ) {
                    $o = self::schoon_een( $onderdeel );
                    if ( null !== $o ) {
                        $sub[] = $o;
                    }
                }
            }
            $een['id']    = $id;
            $een['ouder'] = $ouder;
            $een['sub']   = $sub;
            $schoon[]     = $een;
        }
        return $schoon;
    }
}
