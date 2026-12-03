<?php
/**
 * Era il plugin: Staipa Alleggerisci FSE Pro
 * Description: Carica gli script di FSE Pro solo nelle pagine che usano davvero i suoi blocchi. Così sparisce anche il codice dell'editor di WordPress che quegli script si portano dietro.
 * Version: 1.2
 * Author: Stefano Giolo
 * License: GPLv2 or later
 */

if (!defined('ABSPATH')) exit;

class StaipaAlleggerisciFsePro {

    /** Blocchi FSE Pro incontrati mentre WordPress genera la pagina. */
    private $used = [];
    private $aos  = false;
    private $removed = [];

    public function __construct() {
        if (is_admin()) {
            return;
        }
        add_filter('render_block', [$this, 'track'], 10, 2);
        // Nei temi a blocchi il template viene generato prima di wp_head,
        // quindi a questo punto sappiamo già quali blocchi ci sono nella pagina.
        add_action('wp_enqueue_scripts', [$this, 'trim'], 9999);
        add_action('wp_footer', [$this, 'report'], 9999);
    }

    public function track($content, $block) {
        $name = $block['blockName'] ?? '';
        if (strpos($name, 'fse-pro/') === 0) {
            $this->used[substr($name, 8)] = true;
        }
        if (!$this->aos && is_string($content) && strpos($content, 'data-aos') !== false) {
            $this->aos = true;
        }

        // Il pulsante di ricerca in testata non ha un nome leggibile dagli screen reader.
        if ($name === 'fse-pro/header-search') {
            // Aggiunge il nome solo ai pulsanti search-controller che non ce l'hanno già.
            $content = preg_replace_callback('/<button\b[^>]*\bsearch-controller\b[^>]*>/', function ($m) {
                return strpos($m[0], 'aria-label') === false
                    ? substr($m[0], 0, -1) . ' aria-label="Cerca nel sito">'
                    : $m[0];
            }, $content);
        }
        return $content;
    }

    public function trim() {
        if (!function_exists('wp_scripts')) {
            return;
        }
        // Solo con i temi a blocchi il template è già generato a questo punto.
        if (!function_exists('wp_is_block_theme') || !wp_is_block_theme()) {
            return;
        }
        $scripts = wp_scripts();
        foreach ($scripts->queue as $handle) {
            if (strpos($handle, 'fse-pro-') !== 0) {
                continue;
            }
            $src = isset($scripts->registered[$handle]) ? (string) $scripts->registered[$handle]->src : '';
            if ($this->is_editor_file($src) || !$this->needed(substr($handle, 8))) {
                wp_dequeue_script($handle);
                $this->removed[] = $handle;
            }
        }
    }

    /**
     * I file inc/blocks/dist/<blocco>/<blocco>.js di FSE Pro servono solo all'editor:
     * registrano i blocchi e si portano dietro React e l'editor di WordPress
     * (icons.js da solo pesa 3,6 MB). Sul sito pubblico non servono mai.
     * Restano i file per il sito: *-front.js, *-view.js, *-script.js.
     */
    private function is_editor_file($src) {
        if (strpos($src, '/inc/blocks/dist/') === false) {
            return false;
        }
        $file = basename(strtok($src, '?'));
        return !preg_match('/(front|view|-script)\.js$/', $file);
    }

    /** Decide se lo script di FSE Pro serve, in base ai blocchi presenti. */
    private function needed($name) {
        if ($name === 'script') {
            return true; // script generale del plugin
        }
        if ($name === 'aos-script') {
            return $this->aos; // animazioni allo scorrimento
        }
        if ($name === 'swiper-script') {
            foreach (array_keys($this->used) as $slug) {
                if (preg_match('/slide|carousel|testimonial/', $slug)) {
                    return true;
                }
            }
            return false;
        }
        if ($name === 'icon-script') {
            return !empty($this->used);
        }

        $base = preg_replace('/-(frontend-script|script-front|custom-script|script|view)$/', '', $name);
        foreach (array_keys($this->used) as $slug) {
            if ($slug === $base || strpos($base, $slug . '-') === 0 || strpos($slug, $base . '-') === 0) {
                return true;
            }
        }
        return false;
    }

    /** Per gli amministratori: un commento nel codice della pagina con cosa è stato tolto. */
    public function report() {
        if (!current_user_can('manage_options')) {
            return;
        }
        printf(
            "\n<!-- Staipa Alleggerisci FSE Pro: blocchi usati [%s] | script tolti %d: %s -->\n",
            esc_html(implode(', ', array_keys($this->used))),
            count($this->removed),
            esc_html(implode(', ', $this->removed))
        );
    }
}

new StaipaAlleggerisciFsePro();
