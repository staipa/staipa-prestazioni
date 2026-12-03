<?php
/**
 * Era il plugin: Staipa Cookie Banner Cache
 * Description: Il banner di WeePie Cookie Allow viene chiesto al server con un codice di sicurezza (nonce) salvato nella pagina in cache, che scade entro 24 ore. Scaduto il codice, il banner non arriva più. Questo plugin, solo per la richiesta del banner e solo per chi non ha fatto login, sostituisce il codice scaduto con uno valido.
 * Version: 1.1
 * Author: Stefano Giolo
 * License: GPLv2 or later
 */

if (!defined('ABSPATH')) exit;

/*
 * Il codice viene controllato due volte: da WordPress e dalla libreria
 * del plugin dei cookie. Invece di saltare i controlli, prima che partano
 * mettiamo nella richiesta un codice valido per un visitatore anonimo.
 * Il banner è testo pubblico uguale per tutti: non c'è nulla da proteggere.
 */
add_action('plugins_loaded', function () {
    if (!staipa_cbc_is_banner_request()) {
        return;
    }

    // Chi ha fatto login resta soggetto al controllo normale.
    foreach (array_keys($_COOKIE) as $name) {
        if (strpos($name, 'wordpress_logged_in_') === 0) {
            return;
        }
    }

    $_SERVER['HTTP_X_WP_NONCE'] = wp_create_nonce('wp_rest');
}, PHP_INT_MIN);

/** True solo per la richiesta REST che restituisce il banner. */
function staipa_cbc_is_banner_request() {
    $target = 'wpca/v1/fetch-layout';

    if (isset($_GET['rest_route']) && trim((string) $_GET['rest_route'], '/') === $target) {
        return true;
    }

    $path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    return (bool) preg_match('#/' . preg_quote(rest_get_url_prefix(), '#') . '/' . preg_quote($target, '#') . '/?$#', $path);
}
