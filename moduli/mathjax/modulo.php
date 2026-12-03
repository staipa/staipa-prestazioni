<?php
/**
 * Era il plugin: Staipa MathJax solo dove serve
 * Description: Youngwhan's Simple Latex carica MathJax su tutte le pagine. Questo plugin lo lascia solo negli articoli e nelle pagine che contengono [math].
 * Version: 1.0
 * Author: Stefano Giolo
 * License: GPLv2 or later
 */

if (!defined('ABSPATH')) exit;

add_action('wp_head', function () {
    if (is_admin()) {
        return;
    }

    // Serve solo in un articolo o pagina singola che contiene una formula.
    if (is_singular()) {
        $post = get_queried_object();
        if ($post instanceof WP_Post && stripos($post->post_content, '[math') !== false) {
            return;
        }
    }

    // Altrimenti togliamo dal wp_head la funzione che stampa MathJax.
    global $wp_filter;
    if (empty($wp_filter['wp_head'])) {
        return;
    }
    foreach ($wp_filter['wp_head']->callbacks as $priority => $callbacks) {
        foreach ($callbacks as $callback) {
            $fn = $callback['function'];
            if (is_array($fn) && is_object($fn[0]) && $fn[1] === 'yw_mathjax' && $fn[0] instanceof YW_LATEX) {
                remove_action('wp_head', $fn, $priority);
            }
        }
    }
}, 0);
