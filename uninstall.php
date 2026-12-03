<?php
/**
 * Pulizia alla cancellazione del plugin (non alla semplice disattivazione).
 * Se è ancora attivo il vecchio Staipa Fastest Cache Scheduler, le sue date restano.
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
delete_option( 'staipa_prestazioni' );
if ( ! in_array( 'staipa-fastest-cache-scheduler/staipa-fastest-cache-scheduler.php', (array) get_option( 'active_plugins', array() ), true ) ) {
	wp_unschedule_hook( 'staipa_clear_cache_event' );
	delete_option( 'staipa_cache_dates' );
	delete_option( 'staipa_cache_scheduler_version' );
}
