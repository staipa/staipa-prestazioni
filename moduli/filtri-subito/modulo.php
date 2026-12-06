<?php
/**
 * Modulo: Filtri colore subito
 * Description: Stampa i filtri duotone di WordPress all'inizio della pagina invece che in fondo, così le immagini e i video con il filtro colore non compaiono per un attimo con i colori originali.
 * Author: Stefano Giolo
 * License: GPLv2 or later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * WordPress (dalla 6.3) stampa le definizioni SVG dei filtri duotone in wp_footer.
 * Le immagini e i video di copertina le richiamano con filter:url(#wp-duotone-…):
 * finché il browser non ha ricevuto il fondo della pagina il filtro non esiste
 * e l'elemento si vede con i colori originali. Su una connessione lenta si nota.
 *
 * Nei temi a blocchi il contenuto della pagina viene generato prima di <head>,
 * quindi all'apertura di <body> WordPress sa già quali filtri servono:
 * spostiamo la stampa lì. Se WordPress cambia il nome della funzione,
 * il modulo non fa nulla e resta il comportamento normale.
 */
add_action(
	'wp',
	function () {
		if ( is_admin() || ! class_exists( 'WP_Duotone' ) || ! method_exists( 'WP_Duotone', 'output_footer_assets' ) ) {
			return;
		}
		$cb = array( 'WP_Duotone', 'output_footer_assets' );
		$p  = has_action( 'wp_footer', $cb );
		if ( false === $p ) {
			return;
		}
		remove_action( 'wp_footer', $cb, $p );
		add_action( 'wp_body_open', $cb, 1 );
		// Se il tema non chiama wp_body_open, il fondo pagina resta la rete di sicurezza.
		add_action(
			'wp_footer',
			function () use ( $cb ) {
				if ( ! did_action( 'wp_body_open' ) ) {
					call_user_func( $cb );
				}
			},
			$p
		);
	}
);
