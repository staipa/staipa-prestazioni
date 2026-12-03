<?php
/**
 * Era il plugin: Staipa Script Dove Servono
 * Description: Carica CSS e JavaScript di alcuni plugin (spoiler, Contact Form 7, Quotes Llama, GN Publisher, Worth The Read, Very Simple Event List, animazioni di FSE Pro) solo nelle pagine che li usano davvero. Toglie anche il client REST di WordPress (wp-api) dalle pagine pubbliche: a ogni nuova visita scaricava dal server l'elenco completo delle API.
 * Version: 1.2
 * Author: Stefano Giolo
 * License: GPLv2 or later
 */

if (!defined('ABSPATH')) exit;

/*
 * Come funziona
 * Nei temi a blocchi WordPress genera tutta la pagina (template, articolo,
 * barra laterale, piè di pagina) prima di stampare <head>. Mentre la genera
 * guardiamo ogni blocco: se troviamo il segno di un plugin, i suoi file servono.
 * Se alla fine non l'abbiamo trovato, togliamo i suoi file dalla pagina.
 * Nei temi classici il plugin non fa nulla.
 */
final class Staipa_Script_Dove_Servono {

    /**
     * Per ogni gruppo:
     * - blocks:  prefissi dei nomi dei blocchi che usano il plugin
     * - markers: testi da cercare nel blocco (shortcode prima e HTML dopo la generazione)
     * - scripts / styles: file da togliere quando il plugin non serve
     * - singular: true se il plugin serve sempre negli articoli e nelle pagine singole
     */
    private $groups = [
        'spoiler-gutenberg' => [
            'label'   => 'Spoiler (OTFM Gutenberg Spoiler)',
            'blocks'  => ['otfm/'],
            'markers' => ['otfm-sp', 'wp:otfm/'],
            'scripts' => ['otfm-guten-spoiler-js'],
            'styles'  => ['otfm-guten-spoiler-css'],
        ],
        'simple-spoiler' => [
            'label'   => 'Simple Spoiler',
            'blocks'  => [],
            'markers' => ['[spoiler', 'spoiler-head', 'spoiler-body', 'simple-spoiler'],
            'scripts' => ['simple-spoiler-script'],
            'styles'  => ['simple-spoiler-style'],
        ],
        'contact-form-7' => [
            'label'   => 'Contact Form 7',
            'blocks'  => ['contact-form-7/'],
            'markers' => ['[contact-form-7', 'wpcf7'],
            'scripts' => ['contact-form-7', 'swv'],
            'styles'  => ['contact-form-7'],
        ],
        'quotes-llama' => [
            'label'   => 'Quotes Llama',
            'blocks'  => ['quotes-llama/'],
            'markers' => ['quotes-llama', 'quotes_llama'],
            'scripts' => [],
            'styles'  => ['quotes-llama-css-style'],
        ],
        'gn-publisher' => [
            'label'   => 'GN Publisher (pulsante Segui su Google News)',
            'blocks'  => ['gn-publisher/'],
            'markers' => ['gnfollow', 'gn-follow', 'gnpub'],
            'scripts' => [],
            'styles'  => ['gn-frontend-gnfollow-style'],
        ],
        'worth-the-read' => [
            'label'   => 'Worth The Read (tempo di lettura e barra di avanzamento)',
            'blocks'  => [],
            'markers' => ['wtr-content', 'wtr-time-wrap'],
            'scripts' => ['wtr-js'],
            'styles'  => ['wtr-css', 'redux-extendify-styles'],
        ],
        'very-simple-event-list' => [
            'label'   => 'Very Simple Event List (elenco eventi)',
            'blocks'  => ['vsel/'],
            'markers' => ['[vsel', 'vsel-'],
            'scripts' => [],
            'styles'  => ['vsel-styles'],
        ],
        'aos' => [
            // fse-pro.js contiene solo "AOS.init();": senza la libreria AOS darebbe errore, quindi va tolto insieme.
            'label'   => 'Animazioni allo scorrimento di FSE Pro (AOS)',
            'blocks'  => [],
            'markers' => ['data-aos'],
            'scripts' => ['aos-script', 'fse-pro-script'],
            'styles'  => ['aos-style'],
        ],
    ];

    /** Gruppi trovati nella pagina. */
    private $found = [];

    /** Handle tolti, per il resoconto agli amministratori. */
    private $removed = [];

    /** Script in coda che dipendono da wp-api (se ce ne sono, wp-api non si può togliere). */
    private $api_users = [];

    public function __construct() {
        add_action('after_plugin_row_' . plugin_basename(__FILE__), [$this, 'guide_row']);
        if (is_admin()) {
            return;
        }
        add_filter('render_block', [$this, 'track'], 10, 2);
        add_action('wp_enqueue_scripts', [$this, 'trim'], 9999);
        add_action('wp_enqueue_scripts', [$this, 'drop_rest_client'], 10000);
        add_action('wp_print_footer_scripts', [$this, 'drop_rest_client'], 1);
        // Alcuni plugin aggiungono i loro file più tardi: ricontrolliamo prima della stampa.
        add_action('wp_print_footer_scripts', [$this, 'trim'], 1);
        add_action('wp_print_footer_scripts', [$this, 'report'], 9999);
    }

    /** Registra i plugin usati dal blocco appena generato. */
    public function track($content, $block) {
        $name = isset($block['blockName']) ? (string) $block['blockName'] : '';
        $raw  = isset($block['innerHTML']) ? (string) $block['innerHTML'] : '';
        $html = is_string($content) ? $content : '';

        foreach ($this->groups as $key => $g) {
            if (isset($this->found[$key])) {
                continue;
            }
            foreach ($g['blocks'] as $prefix) {
                if ($name !== '' && strpos($name, $prefix) === 0) {
                    $this->found[$key] = true;
                    continue 2;
                }
            }
            foreach ($g['markers'] as $marker) {
                if (stripos($raw, $marker) !== false || stripos($html, $marker) !== false) {
                    $this->found[$key] = true;
                    continue 2;
                }
            }
        }
        return $content;
    }

    /** Toglie i file dei plugin che la pagina non usa. */
    public function trim() {
        if (!function_exists('wp_is_block_theme') || !wp_is_block_theme()) {
            return;
        }
        if (is_feed() || is_embed()) {
            return;
        }
        foreach ($this->groups as $key => $g) {
            if (isset($this->found[$key])) {
                continue;
            }
            if (!empty($g['singular']) && is_singular()) {
                continue;
            }
            foreach ($g['scripts'] as $h) {
                if (wp_script_is($h, 'enqueued')) {
                    wp_dequeue_script($h);
                    $this->removed['js:' . $h] = true;
                }
            }
            foreach ($g['styles'] as $h) {
                if (wp_style_is($h, 'enqueued')) {
                    wp_dequeue_style($h);
                    $this->removed['css:' . $h] = true;
                }
            }
        }
    }

    /**
     * Client REST di WordPress (wp-api, con Backbone e Underscore).
     * Appena caricato chiede al server /wp-json/wp/v2/, l'elenco completo delle API:
     * circa 200 KB e alcuni secondi di lavoro del server a ogni nuova visita.
     * Nelle pagine pubbliche nessuno lo usa, quindi lo togliamo. Se un altro script
     * in coda dipende da wp-api lo lasciamo stare e lo segnaliamo agli amministratori.
     */
    public function drop_rest_client() {
        if (is_feed() || is_embed() || !wp_script_is('wp-api', 'enqueued')) {
            return;
        }
        $ws = wp_scripts();
        $this->api_users = [];
        foreach ((array) $ws->queue as $h) {
            if ($h !== 'wp-api' && isset($ws->registered[$h]) && in_array('wp-api', (array) $ws->registered[$h]->deps, true)) {
                $this->api_users[] = $h;
            }
        }
        if ($this->api_users) {
            return;
        }
        wp_dequeue_script('wp-api');
        $this->removed['js:wp-api'] = true;
    }

    /** Per gli amministratori: un commento nel codice della pagina con cosa è stato tolto. */
    public function report() {
        if (!current_user_can('manage_options')) {
            return;
        }
        $found = array_keys($this->found);
        echo "\n<!-- Staipa Script Dove Servono: plugin usati [" . esc_html(implode(', ', $found)) . '] | file tolti '
            . count($this->removed) . ': ' . esc_html(implode(', ', array_keys($this->removed)))
            . ($this->api_users ? ' | wp-api lasciato perché richiesto da: ' . esc_html(implode(', ', $this->api_users)) : '') . " -->\n";
    }

    /** Guida rapida nella pagina dei plugin. */
    public function guide_row() {
        $cols = isset($GLOBALS['wp_list_table']) ? $GLOBALS['wp_list_table']->get_column_count() : 4;
        ?>
        <tr class="plugin-update-tr active"><td colspan="<?php echo (int) $cols; ?>" class="plugin-update colspanchange">
            <details style="margin:4px 0 10px 40px">
                <summary style="cursor:pointer"><strong>Guida rapida</strong></summary>
                <p>Nessuna impostazione. Toglie i file di questi plugin dalle pagine che non li usano:</p>
                <ul style="list-style:disc;margin-left:20px">
                    <?php foreach ($this->groups as $g) : ?>
                        <li><?php echo esc_html($g['label']); ?><?php echo !empty($g['singular']) ? ' (resta sempre negli articoli e nelle pagine singole)' : ''; ?></li>
                    <?php endforeach; ?>
                </ul>
                <p>Toglie anche il client REST di WordPress (<code>wp-api</code>) dalle pagine pubbliche: appena caricato scaricava dal server l'elenco completo delle API a ogni nuova visita. Se un altro script ne ha bisogno, viene lasciato e il commento in fondo alla pagina dice quale.</p>
                <p>Se uno spoiler, un modulo o una citazione non funziona più, spegni questo modulo: vuol dire che quel plugin usa un segno che qui non è ancora riconosciuto e va aggiunto all'elenco <code>$groups</code> nel codice (<code>moduli/script-dove-servono/modulo.php</code>).</p>
                <p>Da amministratore, nel codice sorgente di ogni pagina trovi in fondo il commento <code>Staipa Script Dove Servono</code> con l'elenco dei file tolti.</p>
            </details>
        </td></tr>
        <?php
    }
}

new Staipa_Script_Dove_Servono();


/*
 * CSS non urgenti (icone Dashicons e stili della ricerca): per chi non e collegato
 * si caricano senza bloccare la prima visualizzazione della pagina.
 * Prima PageSpeed li segnalava tra le "richieste di blocco del rendering".
 */
add_filter('style_loader_tag', function ($tag, $handle) {
    if (is_admin() || is_user_logged_in()) {
        return $tag;
    }
    if (!in_array($handle, array('dashicons', 'ivory-search-styles'), true)) {
        return $tag;
    }
    $async = str_replace(
        array("media='all'", 'media="all"'),
        array("media='print' onload=\"this.media='all'\"", "media=\"print\" onload=\"this.media='all'\""),
        $tag
    );
    return $async . '<noscript>' . $tag . '</noscript>';
}, 10, 2);
