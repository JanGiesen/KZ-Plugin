<?php
/**
 * Instellingenpagina voor KZ-Plugin.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class KZ_Admin {

    /** @var KZ_Plugin_Updater */
    private $updater;

    /** Elementen-metadata voor het overzicht + aan/uit-schakelaars. */
    private $elements = array(
        'post_carousel'    => array(
            'label'     => 'KZ-PostCarrousel',
            'shortcode' => 'kz_post_doorscroll',
            'params'    => 'featured_image, images, max_width',
        ),
        'button'           => array(
            'label'     => 'KZ-Knop',
            'shortcode' => 'kz_knop',
            'params'    => 'text, link, color, align, margins, margin',
        ),
        'eventhome_block'  => array(
            'label'     => 'KZ-Event Blok',
            'shortcode' => 'kz_eventhome_blok',
            'params'    => 'date, title, link, past, margin_bottom',
        ),
        'eventblok'        => array(
            'label'     => 'KZ-Eventblok Lijst',
            'shortcode' => 'kz_eventblok',
            'params'    => 'margin_bottom, leeg_tekst, el_class',
        ),
        'header_link'      => array(
            'label'     => 'KZ-Header Link',
            'shortcode' => 'kz_header_link',
            'params'    => 'text, link, color, align, margins',
        ),
        'hover_image'      => array(
            'label'     => 'KZ-Hover Afbeelding',
            'shortcode' => 'kz_hoverafbeelding',
            'params'    => 'image, link, width, align, margins',
        ),
        'tab_widget'       => array(
            'label'     => 'KZ-Tab Widget',
            'shortcode' => 'kz_tab_widget',
            'params'    => 'widget_id, years (param_group)',
        ),
        'vindt_grid'       => array(
            'label'     => 'KZ-Vindt Grid',
            'shortcode' => 'kz_vindt_grid',
            'params'    => 'columns, column_headers, inverted, items (param_group)',
        ),
        'ticket'           => array(
            'label'     => 'KZ-Ticket',
            'shortcode' => 'kz_ticket',
            'params'    => 'logo_type, main_text, subtitle, link, color_preset, max_width, el_class',
        ),
        'recent_galleries' => array(
            'label'     => 'KZ-Recente Galerijen',
            'shortcode' => 'kz_recente_galerijen',
            'params'    => 'aantal, columns, show_title, text_color',
        ),
        'recent_albums'    => array(
            'label'     => 'KZ-Recente Albums',
            'shortcode' => 'kz_recente_albums',
            'params'    => 'aantal, columns, sortering (galerij, aangemaakt, naam_af, naam_op), uitsluiten, show_title, text_color, titel_grootte',
        ),
        'recent_products'  => array(
            'label'     => 'KZ-Winkel Producten',
            'shortcode' => 'kz_winkel_producten',
            'params'    => 'min_aantal, max_aantal, columns, show_photo, show_name, show_price, text_color, price_color, photo_border',
        ),
        'event_info'       => array(
            'label'     => 'KZ-Evenement Info',
            'shortcode' => 'kz_evenement_info',
            'params'    => 'bron, categorie, label, titel, content, feiten (param_group), show_logo, variant, seizoen, datum, dag_tekst, tijd, link, knop_tekst, status, verkoop_start, kleine_tekst, max_width, el_class',
        ),
        'event_overview'   => array(
            'label'     => 'KZ-Evenementen Overzicht',
            'shortcode' => 'kz_evenementen_overzicht',
            'params'    => 'kolommen, categorie, reeks, sortering, max_aantal, leeg_tekst, el_class',
        ),
        'motto'            => array(
            'label'     => 'KZ-Motto',
            'shortcode' => 'kz_motto',
            'params'    => 'variant (seizoen, kraonig, elfelf, keuze), breedte, marge_boven, marge_onder, el_class',
        ),
        'pagina'           => array(
            'label'     => 'KZ-Pagina',
            'shortcode' => 'kz_pagina',
            'params'    => 'pagina, breedte (vol, kolom)',
        ),
        'groeperingen'     => array(
            'label'     => 'KZ-Groeperingen',
            'shortcode' => 'kz_groeperingen',
            'params'    => 'aantal, sortering, toon_titel, tekstkleur, cirkel, rand, rij_ruimte, post_type, kolommen, kolommen_tablet, kolommen_mobiel, ruimte, el_class',
        ),
        'nieuws'           => array(
            'label'     => 'KZ-Nieuws',
            'shortcode' => 'kz_nieuws',
            'params'    => 'per_pagina, paginering, max_aantal, categorie, sortering, verhouding, toon_datum, toon_titel, toon_samenvatting, woorden, tekstkleur, paginering_kleur, leeg_tekst, post_type, kolommen, kolommen_tablet, kolommen_mobiel, ruimte, el_class',
        ),
    );

    public function __construct( KZ_Plugin_Updater $updater ) {
        $this->updater = $updater;
        add_action( 'admin_menu', array( $this, 'add_menu' ) );
        add_action( 'admin_post_kz_plugin_save_settings', array( $this, 'save_settings' ) );
        add_action( 'admin_post_kz_plugin_check_updates', array( $this, 'handle_check_updates' ) );
        add_action( 'admin_post_kz_plugin_link_in_bio_verversen', array( $this, 'handle_link_in_bio_verversen' ) );
        add_action( 'admin_post_kz_plugin_motto_verversen', array( $this, 'handle_motto_verversen' ) );
        add_action( 'admin_post_kz_plugin_eventblok_verversen', array( $this, 'handle_eventblok_verversen' ) );
        add_action( 'admin_post_kz_plugin_paginas_verversen', array( $this, 'handle_paginas_verversen' ) );
        add_action( 'admin_post_kz_plugin_fotos_kopieren', array( $this, 'handle_fotos_kopieren' ) );
    }

    public static function get_disabled_elements() {
        $disabled = get_option( 'kz_plugin_disabled_elements', array() );
        return is_array( $disabled ) ? $disabled : array();
    }

    public static function is_element_enabled( $key ) {
        return ! in_array( $key, self::get_disabled_elements(), true );
    }

    public function add_menu() {
        add_menu_page(
            'KZ Plugin',
            'KZ Plugin',
            'manage_options',
            'kz-plugin',
            array( $this, 'render_page' ),
            'dashicons-admin-generic',
            58
        );
    }

    public function save_settings() {
        check_admin_referer( 'kz_plugin_settings' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Geen toegang' );
        }

        $disabled = array();
        if ( isset( $_POST['kz_enabled'] ) && is_array( $_POST['kz_enabled'] ) ) {
            $enabled_keys = array_map( 'sanitize_key', wp_unslash( $_POST['kz_enabled'] ) );
        } else {
            $enabled_keys = array();
        }
        foreach ( array_keys( $this->elements ) as $key ) {
            if ( ! in_array( $key, $enabled_keys, true ) ) {
                $disabled[] = $key;
            }
        }
        update_option( 'kz_plugin_disabled_elements', $disabled );

        // Het token staat niet meer leesbaar in het formulier: leeg laten = niets
        // wijzigen, het vinkje "wissen" haalt het weg.
        if ( ! empty( $_POST['kz_github_token_wissen'] ) ) {
            delete_option( 'kz_github_token' );
        } elseif ( isset( $_POST['kz_github_token'] ) && '' !== trim( wp_unslash( $_POST['kz_github_token'] ) ) ) {
            update_option( 'kz_github_token', sanitize_text_field( wp_unslash( $_POST['kz_github_token'] ) ), false );
        }

        if ( isset( $_POST['kz_link_in_bio_supabase_url'] ) ) {
            update_option( KZ_Link_In_Bio::OPTIE_URL, untrailingslashit( esc_url_raw( trim( wp_unslash( $_POST['kz_link_in_bio_supabase_url'] ) ), array( 'https' ) ) ) );
        }
        if ( isset( $_POST['kz_link_in_bio_supabase_key'] ) ) {
            update_option( KZ_Link_In_Bio::OPTIE_SLEUTEL, sanitize_text_field( wp_unslash( $_POST['kz_link_in_bio_supabase_key'] ) ), false );
        }
        // Adres en sleutel zijn gedeeld: na opslaan alles opnieuw ophalen.
        KZ_Link_In_Bio::vergeet_cache();
        KZ_Element_Motto::vergeet_cache();
        KZ_Element_Eventblok::vergeet_cache();
        KZ_Element_Pagina::vergeet_cache();

        wp_safe_redirect( add_query_arg( array( 'page' => 'kz-plugin', 'kz_saved' => '1' ), admin_url( 'admin.php' ) ) );
        exit;
    }

    public function handle_check_updates() {
        check_admin_referer( 'kz_plugin_check_updates' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Geen toegang' );
        }

        $this->updater->clear_cache();
        $this->updater->get_latest_release( true );

        if ( function_exists( 'wp_update_plugins' ) ) {
            delete_site_transient( 'update_plugins' );
            wp_update_plugins();
        }

        wp_safe_redirect( add_query_arg( array( 'page' => 'kz-plugin', 'kz_checked' => '1' ), admin_url( 'admin.php' ) ) );
        exit;
    }

    /** Haalt de Link-In-Bio meteen opnieuw op, zonder op de cache te wachten. */
    public function handle_link_in_bio_verversen() {
        check_admin_referer( 'kz_plugin_link_in_bio_verversen' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Geen toegang' );
        }

        KZ_Link_In_Bio::vergeet_cache();
        KZ_Link_In_Bio::gegevens();

        wp_safe_redirect( add_query_arg( array( 'page' => 'kz-plugin', 'kz_link_ververst' => '1' ), admin_url( 'admin.php' ) ) . '#kz-link-in-bio' );
        exit;
    }

    /** Haalt de motto's meteen opnieuw op, zonder op de cache te wachten. */
    public function handle_motto_verversen() {
        check_admin_referer( 'kz_plugin_motto_verversen' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Geen toegang' );
        }

        KZ_Element_Motto::vergeet_cache();
        KZ_Element_Motto::gegevens();

        wp_safe_redirect( add_query_arg( array( 'page' => 'kz-plugin', 'kz_motto_ververst' => '1' ), admin_url( 'admin.php' ) ) . '#kz-motto' );
        exit;
    }

    /** Haalt het EventBlok meteen opnieuw op, zonder op de cache te wachten. */
    public function handle_eventblok_verversen() {
        check_admin_referer( 'kz_plugin_eventblok_verversen' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Geen toegang' );
        }

        KZ_Element_Eventblok::vergeet_cache();
        KZ_Element_Eventblok::gegevens();

        wp_safe_redirect( add_query_arg( array( 'page' => 'kz-plugin', 'kz_eventblok_ververst' => '1' ), admin_url( 'admin.php' ) ) . '#kz-eventblok' );
        exit;
    }

    /** Leegt de cache van alle KZ-Pagina's; het volgende bezoek haalt vers op. */
    public function handle_paginas_verversen() {
        check_admin_referer( 'kz_plugin_paginas_verversen' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Geen toegang' );
        }

        KZ_Element_Pagina::vergeet_cache();

        wp_safe_redirect( add_query_arg( array( 'page' => 'kz-plugin', 'kz_paginas_ververst' => '1' ), admin_url( 'admin.php' ) ) . '#kz-paginas' );
        exit;
    }

    /** Kopieert meteen een ronde foto's, zonder op WP-Cron te wachten. */
    public function handle_fotos_kopieren() {
        check_admin_referer( 'kz_plugin_fotos_kopieren' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Geen toegang' );
        }

        $telling = KZ_Spiegel::kopieren( true );

        wp_safe_redirect(
            add_query_arg(
                array(
                    'page'             => 'kz-plugin',
                    'kz_fotos_gelukt'  => (int) $telling['gelukt'],
                    'kz_fotos_mislukt' => (int) $telling['mislukt'],
                ),
                admin_url( 'admin.php' )
            ) . '#kz-fotos'
        );
        exit;
    }

    public function render_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $disabled_elements = self::get_disabled_elements();
        $github_token      = get_option( 'kz_github_token', '' );
        $latest_release    = $this->updater->get_latest_release();
        $current_version   = $this->updater->get_current_version();
        $link_url          = get_option( KZ_Link_In_Bio::OPTIE_URL, KZ_Link_In_Bio::STANDAARD_URL );
        $link_sleutel      = get_option( KZ_Link_In_Bio::OPTIE_SLEUTEL, '' );
        $link_status       = get_option( KZ_Link_In_Bio::OPTIE_STATUS );
        $motto_status      = get_option( KZ_Element_Motto::OPTIE_STATUS );
        $eventblok_status  = get_option( KZ_Element_Eventblok::OPTIE_STATUS );
        $pagina_status     = get_option( KZ_Element_Pagina::OPTIE_STATUS );
        $fotos             = KZ_Spiegel::overzicht();
        ?>
        <div class="wrap kz-plugin-admin">
            <h1>KZ Plugin</h1>

            <?php if ( isset( $_GET['kz_saved'] ) ) : ?>
                <div class="notice notice-success is-dismissible"><p>Instellingen opgeslagen.</p></div>
            <?php endif; ?>
            <?php if ( isset( $_GET['kz_checked'] ) ) : ?>
                <div class="notice notice-success is-dismissible"><p>Update-controle uitgevoerd.</p></div>
            <?php endif; ?>
            <?php if ( isset( $_GET['kz_link_ververst'] ) ) : ?>
                <div class="notice notice-success is-dismissible"><p>Link-In-Bio opnieuw opgehaald.</p></div>
            <?php endif; ?>
            <?php if ( isset( $_GET['kz_motto_ververst'] ) ) : ?>
                <div class="notice notice-success is-dismissible"><p>Motto's opnieuw opgehaald.</p></div>
            <?php endif; ?>
            <?php if ( isset( $_GET['kz_eventblok_ververst'] ) ) : ?>
                <div class="notice notice-success is-dismissible"><p>EventBlok opnieuw opgehaald.</p></div>
            <?php endif; ?>
            <?php if ( isset( $_GET['kz_fotos_gelukt'] ) ) : ?>
                <div class="notice notice-success is-dismissible"><p>
                    <?php
                    echo esc_html(
                        sprintf(
                            'Foto\'s gekopieerd: %d gelukt, %d mislukt.',
                            absint( $_GET['kz_fotos_gelukt'] ),
                            isset( $_GET['kz_fotos_mislukt'] ) ? absint( $_GET['kz_fotos_mislukt'] ) : 0
                        )
                    );
                    ?>
                </p></div>
            <?php endif; ?>
            <?php if ( isset( $_GET['kz_paginas_ververst'] ) ) : ?>
                <div class="notice notice-success is-dismissible"><p>Cache van de pagina's geleegd; het volgende bezoek haalt ze vers op.</p></div>
            <?php endif; ?>

            <h2>Updates</h2>
            <table class="widefat" style="max-width: 700px;">
                <tbody>
                    <tr>
                        <td><strong>Huidige versie</strong></td>
                        <td><?php echo esc_html( $current_version ); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Laatst gevonden release</strong></td>
                        <td>
                            <?php
                            if ( $latest_release ) {
                                echo esc_html( $latest_release['version'] );
                                if ( version_compare( $latest_release['version'], $current_version, '>' ) ) {
                                    echo ' &mdash; <span style="color:#d63638;">nieuwe versie beschikbaar</span>';
                                } else {
                                    echo ' &mdash; up-to-date';
                                }
                            } else {
                                echo 'Geen release gevonden (of nog niet gecontroleerd).';
                            }
                            ?>
                        </td>
                    </tr>
                </tbody>
            </table>

            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top: 10px;">
                <?php wp_nonce_field( 'kz_plugin_check_updates' ); ?>
                <input type="hidden" name="action" value="kz_plugin_check_updates" />
                <button type="submit" class="button button-secondary">Nu controleren op updates</button>
            </form>

            <h2 style="margin-top: 30px;">Elementen</h2>
            <p>Overzicht van alle shortcodes/WPBakery-elementen. Uitzetten laat de shortcode geregistreerd (bestaande content blijft dus intact) maar de elementweergave wordt leeg.</p>

            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <?php wp_nonce_field( 'kz_plugin_settings' ); ?>
                <input type="hidden" name="action" value="kz_plugin_save_settings" />

                <table class="widefat striped">
                    <thead>
                        <tr>
                            <th style="width: 80px;">Aan/Uit</th>
                            <th>Element</th>
                            <th>Shortcode</th>
                            <th>Parameters</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $this->elements as $key => $el ) : ?>
                            <tr>
                                <td>
                                    <label class="screen-reader-text" for="kz-el-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $el['label'] ); ?></label>
                                    <input type="checkbox" id="kz-el-<?php echo esc_attr( $key ); ?>" name="kz_enabled[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( ! in_array( $key, $disabled_elements, true ) ); ?> />
                                </td>
                                <td><strong><?php echo esc_html( $el['label'] ); ?></strong></td>
                                <td><code>[<?php echo esc_html( $el['shortcode'] ); ?>]</code></td>
                                <td>
                                    <?php if ( '' !== trim( (string) $el['params'] ) ) : ?>
                                        <details><summary>Toon</summary><?php echo esc_html( $el['params'] ); ?></details>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <h2 id="kz-link-in-bio" style="margin-top: 30px;">Koppeling met KZ-Studio &amp; Link-In-Bio</h2>
                <p>
                    De pagina op <a href="<?php echo esc_url( KZ_Link_In_Bio::pagina_url() ); ?>" target="_blank" rel="noopener"><?php echo esc_html( KZ_Link_In_Bio::HOST ); ?></a>
                    (en als reserve op <a href="<?php echo esc_url( home_url( '/' . KZ_Link_In_Bio::PAD . '/' ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( '/' . KZ_Link_In_Bio::PAD . '/' ); ?></a>).
                    De inhoud beheer je in KZ-Studio onder Website &rarr; Link-In-Bio; deze site haalt die elke minuut op.
                    Vul hier het Supabase-adres en de <strong>anon</strong>-key van KZ-Studio in (Supabase &rarr; Project Settings &rarr; API) &mdash; nooit de service-role key.
                </p>
                <table class="form-table" role="presentation" style="max-width: 700px;">
                    <tr>
                        <th scope="row"><label for="kz-link-url">Supabase-adres</label></th>
                        <td><input type="url" id="kz-link-url" name="kz_link_in_bio_supabase_url" value="<?php echo esc_attr( $link_url ); ?>" class="regular-text" placeholder="https://….supabase.co" /></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="kz-link-sleutel">Anon-key</label></th>
                        <td><input type="text" id="kz-link-sleutel" name="kz_link_in_bio_supabase_key" value="<?php echo esc_attr( $link_sleutel ); ?>" class="large-text code" autocomplete="off" spellcheck="false" placeholder="eyJ…" /></td>
                    </tr>
                    <tr>
                        <th scope="row">Laatst opgehaald</th>
                        <td>
                            <?php
                            if ( is_array( $link_status ) ) {
                                echo esc_html( wp_date( 'j F Y H:i:s', (int) $link_status['tijd'] ) ) . ' &mdash; ';
                                if ( $link_status['ok'] ) {
                                    echo '<span style="color:#008a20;">gelukt</span> (' . esc_html( $link_status['melding'] ) . ')';
                                } else {
                                    echo '<span style="color:#d63638;">mislukt</span>: ' . esc_html( $link_status['melding'] );
                                }
                            } else {
                                echo 'Nog niet.';
                            }
                            ?>
                        </td>
                    </tr>
                </table>

                <h2 style="margin-top: 30px;">GitHub-token (optioneel)</h2>
                <p>Alleen nodig zolang de plugin-repository privé is. Fine-grained token met alleen leestoegang tot deze repo.</p>
                <input type="password" name="kz_github_token" value="" class="regular-text" autocomplete="off" placeholder="<?php echo $github_token ? esc_attr__( 'Opgeslagen (leeg laten = ongewijzigd)', 'kz-plugin' ) : 'ghp_...'; ?>" />
                <?php if ( $github_token ) : ?>
                    <label style="margin-left:10px;"><input type="checkbox" name="kz_github_token_wissen" value="1" /> Token wissen</label>
                <?php endif; ?>

                <p class="submit">
                    <button type="submit" class="button button-primary">Instellingen opslaan</button>
                </p>
            </form>

            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <?php wp_nonce_field( 'kz_plugin_link_in_bio_verversen' ); ?>
                <input type="hidden" name="action" value="kz_plugin_link_in_bio_verversen" />
                <button type="submit" class="button button-secondary">Link-In-Bio nu opnieuw ophalen</button>
            </form>

            <h2 id="kz-motto" style="margin-top: 30px;">Motto</h2>
            <p>
                De .svg's van het element KZ-Motto en welke er bij &ldquo;Keuze&rdquo; getoond wordt, beheer je in KZ-Studio onder Website &rarr; Overig &rarr; Motto.
                Deze site haalt die elke minuut op, met het Supabase-adres en de anon-key van de koppeling hierboven.
            </p>
            <p>
                <strong>Laatst opgehaald:</strong>
                <?php
                if ( is_array( $motto_status ) ) {
                    echo esc_html( wp_date( 'j F Y H:i:s', (int) $motto_status['tijd'] ) ) . ' &mdash; ';
                    if ( $motto_status['ok'] ) {
                        echo '<span style="color:#008a20;">gelukt</span> (' . esc_html( $motto_status['melding'] ) . ')';
                    } else {
                        echo '<span style="color:#d63638;">mislukt</span>: ' . esc_html( $motto_status['melding'] );
                    }
                } else {
                    echo 'Nog niet.';
                }
                ?>
            </p>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <?php wp_nonce_field( 'kz_plugin_motto_verversen' ); ?>
                <input type="hidden" name="action" value="kz_plugin_motto_verversen" />
                <button type="submit" class="button button-secondary">Motto's nu opnieuw ophalen</button>
            </form>

            <h2 id="kz-eventblok" style="margin-top: 30px;">EventBlok</h2>
            <p>
                Welke evenementen het element KZ-Eventblok Lijst (<code>[kz_eventblok]</code>) toont, kies je in KZ-Studio onder Website &rarr; EventBlok.
                Deze site haalt die elke minuut op, met het Supabase-adres en de anon-key van de koppeling hierboven.
            </p>
            <p>
                <strong>Laatst opgehaald:</strong>
                <?php
                if ( is_array( $eventblok_status ) ) {
                    echo esc_html( wp_date( 'j F Y H:i:s', (int) $eventblok_status['tijd'] ) ) . ' &mdash; ';
                    if ( $eventblok_status['ok'] ) {
                        echo '<span style="color:#008a20;">gelukt</span> (' . esc_html( $eventblok_status['melding'] ) . ')';
                    } else {
                        echo '<span style="color:#d63638;">mislukt</span>: ' . esc_html( $eventblok_status['melding'] );
                    }
                } else {
                    echo 'Nog niet.';
                }
                ?>
            </p>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <?php wp_nonce_field( 'kz_plugin_eventblok_verversen' ); ?>
                <input type="hidden" name="action" value="kz_plugin_eventblok_verversen" />
                <button type="submit" class="button button-secondary">EventBlok nu opnieuw ophalen</button>
            </form>

            <h2 id="kz-paginas" style="margin-top: 30px;">Pagina's</h2>
            <p>
                Pagina's met het element KZ-Pagina (zoals <code>[kz_pagina pagina="5dd"]</code>) beheer je in KZ-Studio onder Website &rarr; Pagina's.
                Na Publiceren daar haalt deze site de nieuwe versie binnen een minuut op, met het Supabase-adres en de anon-key van de koppeling hierboven.
            </p>
            <?php if ( is_array( $pagina_status ) && $pagina_status ) : ?>
                <table class="widefat" style="max-width: 700px;">
                    <tbody>
                        <?php foreach ( $pagina_status as $slug => $st ) : ?>
                            <tr>
                                <td><strong><?php echo esc_html( $slug ); ?></strong></td>
                                <td>
                                    <?php
                                    echo esc_html( wp_date( 'j F Y H:i:s', (int) $st['tijd'] ) ) . ' &mdash; ';
                                    if ( $st['ok'] ) {
                                        echo '<span style="color:#008a20;">gelukt</span> (' . esc_html( $st['melding'] ) . ')';
                                    } else {
                                        echo '<span style="color:#d63638;">mislukt</span>: ' . esc_html( $st['melding'] );
                                    }
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else : ?>
                <p><strong>Laatst opgehaald:</strong> nog niet.</p>
            <?php endif; ?>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top: 10px;">
                <?php wp_nonce_field( 'kz_plugin_paginas_verversen' ); ?>
                <input type="hidden" name="action" value="kz_plugin_paginas_verversen" />
                <button type="submit" class="button button-secondary">Cache van pagina's legen</button>
            </form>

            <h2 id="kz-fotos" style="margin-top: 30px;">Foto's uit KZ-Studio</h2>
            <p>
                De foto's van Pagina's, de Link-In-Bio en het Motto staan in Supabase. Deze site bewaart er een kopie van in
                <code>wp-content/uploads/<?php echo esc_html( KZ_Spiegel::MAP ); ?>/</code> en toont die zodra hij er is,
                zodat de foto's ook blijven staan als Supabase even plat ligt. Nieuwe foto's worden binnen een paar minuten
                vanzelf gekopieerd; kopieën die <?php echo esc_html( KZ_Spiegel::BEWAAR_DAGEN ); ?> dagen nergens meer getoond zijn, worden opgeruimd.
            </p>
            <p>
                <strong>Gekopieerd:</strong> <?php echo esc_html( $fotos['gekopieerd'] ); ?> (<?php echo esc_html( size_format( $fotos['bytes'] ) ? size_format( $fotos['bytes'] ) : '0 B' ); ?>)
                &mdash; <strong>wacht nog:</strong> <?php echo esc_html( $fotos['wachtend'] ); ?>
            </p>
            <?php if ( $fotos['fouten'] ) : ?>
                <table class="widefat" style="max-width: 700px;">
                    <tbody>
                        <?php foreach ( array_slice( $fotos['fouten'], 0, 10 ) as $fout ) : ?>
                            <tr>
                                <td style="word-break: break-all;"><code><?php echo esc_html( $fout['url'] ); ?></code></td>
                                <td><span style="color:#d63638;">mislukt</span> (<?php echo esc_html( $fout['pogingen'] ); ?>&times;): <?php echo esc_html( $fout['fout'] ); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top: 10px;">
                <?php wp_nonce_field( 'kz_plugin_fotos_kopieren' ); ?>
                <input type="hidden" name="action" value="kz_plugin_fotos_kopieren" />
                <button type="submit" class="button button-secondary">Foto's nu kopiëren</button>
            </form>
        </div>
        <?php
    }
}
