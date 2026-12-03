<?php
/**
 * Plugin Name: Staipa Prestazioni
 * Description: Rende il sito più leggero e veloce, una funzione per interruttore: caratteri che non bloccano il testo, CSS e JavaScript dei plugin solo dove servono e, se hai i plugin a cui si appoggiano, MathJax solo dove serve, banner dei cookie che funziona con la cache, FSE Pro alleggerito e svuotamento programmato della cache. Impostazioni e guida in Impostazioni → Staipa Prestazioni.
 * Version: 1.0
 * Author: Stefano Giolo
 * Author URI: https://www.stefanogiolo.it
 * License: GPLv2 or later
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Text Domain: staipa-prestazioni
 * GitHub Plugin URI: staipa/staipa-prestazioni
 * Primary Branch: main
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Staipa_Prestazioni {

	const SLUG   = 'prestazioni';
	const OPTION = 'staipa_prestazioni';
	const PAGE   = 'staipa-prestazioni';

	/** Caratteri da scaricare per primi se l'elenco non è mai stato salvato (quelli del tema Globetrotter Pro). */
	const PRELOAD_PREDEFINITI = "assets/fonts/oswald/Oswald-Bold.woff2\nassets/fonts/roboto/Roboto-Regular.woff2";

	/** @var array<string,string> Moduli accesi ma fermi perché è ancora attivo il vecchio plugin. */
	private static $conflitti = array();

	/** @var array<string,bool> Moduli caricati in questa richiesta. */
	private static $caricati = array();

	/**
	 * I moduli: ogni modulo è una cartella in moduli/ con un file modulo.php.
	 * "vecchio":  il plugin separato che il modulo sostituisce.
	 * "richiede": il plugin da cui dipende (cartella e nome); senza, il modulo non compare tra quelli attivabili.
	 */
	public static function moduli() {
		return array(
			'caratteri-veloci'    => array(
				'nome'        => 'Caratteri veloci',
				'descrizione' => 'Il testo compare subito con un carattere di sistema mentre si caricano quelli del tema (font-display: swap) e i caratteri usati in apertura di pagina si scaricano per primi.',
				'vecchio'     => 'staipa-caratteri-veloci/staipa-caratteri-veloci.php',
				'guida'       => '<ul style="list-style:disc;padding-left:20px"><li>Imposta <code>font-display: swap</code> su tutti i caratteri dichiarati dal tema (theme.json) e dalla Libreria font di WordPress: niente più testo invisibile mentre si scaricano i caratteri.</li><li>Aggiunge in <code>&lt;head&gt;</code> un <code>preload</code> per i file elencati qui sotto, percorsi relativi alla cartella del tema. Meglio pochi (il carattere dei titoli e quello del testo): ogni preload toglie banda al resto della pagina.</li><li>I file che non esistono vengono saltati, quindi se cambi tema non succede nulla di male: aggiorna solo l&#039;elenco.</li></ul>',
			),
			'script-dove-servono' => array(
				'nome'        => 'Script dove servono',
				'descrizione' => 'Carica CSS e JavaScript di alcuni plugin (spoiler, Contact Form 7, Quotes Llama, GN Publisher, Worth The Read, Very Simple Event List, animazioni AOS) solo nelle pagine che li usano; toglie il client REST di WordPress dalle pagine pubbliche; carica senza bloccare la pagina le icone Dashicons e gli stili di Ivory Search.',
				'vecchio'     => 'staipa-script-dove-servono/staipa-script-dove-servono.php',
				'tema_blocchi' => true,
			),
			'mathjax'             => array(
				'nome'        => 'MathJax solo dove serve',
				'descrizione' => 'Youngwhan\'s Simple Latex carica MathJax su tutte le pagine: questo modulo lo lascia solo negli articoli e nelle pagine che contengono [math].',
				'vecchio'     => 'staipa-mathjax-solo-dove-serve/staipa-mathjax-solo-dove-serve.php',
				'richiede'    => array( 'youngwhans-simple-latex/', 'Youngwhan\'s Simple Latex' ),
				'guida'       => '<ul style="list-style:disc;padding-left:20px"><li>Nessuna impostazione. Nelle pagine senza <code>[math</code> nel contenuto toglie la riga che carica MathJax.</li><li>Se una formula non compare, controlla che nell&#039;articolo sia scritta con lo shortcode <code>[math]</code> e non dentro un blocco riutilizzabile o un widget: il modulo guarda solo il contenuto dell&#039;articolo o della pagina.</li></ul>',
			),
			'banner-cookie'       => array(
				'nome'        => 'Banner dei cookie con la cache',
				'descrizione' => 'Il banner di WeePie Cookie Allow viene chiesto al server con un codice di sicurezza salvato nella pagina in cache, che scade entro 24 ore: scaduto il codice, il banner non arriva più. Il modulo, solo per quella richiesta e solo per chi non ha fatto l\'accesso, mette un codice valido.',
				'vecchio'     => 'staipa-cookie-banner-cache/staipa-cookie-banner-cache.php',
				'richiede'    => array( 'wp-cookie-allow/', 'WeePie Cookie Allow' ),
				'guida'       => '<ul style="list-style:disc;padding-left:20px"><li>Nessuna impostazione. Serve solo se usi una cache delle pagine (es. WP Fastest Cache).</li><li>Agisce solo sulla richiesta <code>wpca/v1/fetch-layout</code>, che restituisce il testo del banner, uguale per tutti: non c&#039;è nulla da proteggere. Chi ha fatto l&#039;accesso resta soggetto al controllo normale.</li><li>Per provarlo: apri una pagina in finestra anonima il giorno dopo aver svuotato la cache; il banner deve comparire.</li></ul>',
			),
			'fse-pro'             => array(
				'nome'        => 'FSE Pro alleggerito',
				'descrizione' => 'Carica gli script di FSE Pro solo nelle pagine che usano i suoi blocchi; toglie sempre i file che servono solo all\'editor (si portano dietro React e l\'editor di WordPress); dà un nome leggibile dagli screen reader al pulsante di ricerca in testata.',
				'vecchio'     => 'staipa-alleggerisci-fse-pro/staipa-alleggerisci-fse-pro.php',
				'richiede'    => array( 'fse-pro/', 'FSE Pro' ),
				'tema_blocchi' => true,
				'guida'       => '<ul style="list-style:disc;padding-left:20px"><li>Nessuna impostazione. Guarda quali blocchi <code>fse-pro/…</code> ci sono nella pagina e toglie gli script degli altri.</li><li>I file <code>inc/blocks/dist/&lt;blocco&gt;/&lt;blocco&gt;.js</code> servono solo all&#039;editor e non vengono mai caricati sul sito pubblico.</li><li>Da amministratore, in fondo al codice sorgente di ogni pagina trovi il commento <code>Staipa Alleggerisci FSE Pro</code> con i blocchi trovati e gli script tolti.</li><li>Se un carosello, una slide o un&#039;animazione di FSE Pro non funziona più, spegni il modulo e segnala la pagina.</li></ul>',
			),
			'svuota-cache'        => array(
				'nome'        => 'Svuotamento programmato della cache',
				'descrizione' => 'Svuota tutta la cache di WP Fastest Cache in date fisse ogni anno, alle 3 di notte (es. il primo giorno di un periodo in cui deve comparire o sparire qualcosa).',
				'vecchio'     => 'staipa-fastest-cache-scheduler/staipa-fastest-cache-scheduler.php',
				'richiede'    => array( 'wp-fastest-cache/', 'WP Fastest Cache' ),
				'guida'       => '<ul style="list-style:disc;padding-left:20px"><li>Aggiungi le date (giorno e mese) qui sotto: ogni anno, in quel giorno alle 3:00 (fuso del sito), la cache viene svuotata tutta.</li><li>Utile per i contenuti che cambiano in una data: la striscia Pride di Staipa Visitatori, i contenuti a tempo, i banner stagionali.</li><li>Lo svuotamento usa il cron di WordPress: parte alla prima visita dopo le 3:00.</li></ul>',
			),
		);
	}

	public static function init() {
		// I moduli si caricano subito: alcuni (banner dei cookie) devono agganciarsi
		// all'inizio di plugins_loaded, prima di qualunque altro plugin.
		self::carica();
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'registra' ) );
		add_action( 'admin_init', array( __CLASS__, 'pulisci_pianificazione' ) );
		add_action( 'admin_notices', array( __CLASS__, 'avviso_conflitti' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( __CLASS__, 'link_azioni' ) );
		add_filter( 'plugin_row_meta', array( __CLASS__, 'link_meta' ), 10, 2 );
		register_deactivation_hook( __FILE__, array( __CLASS__, 'disattivazione' ) );
	}

	/**
	 * Interruttore di emergenza in wp-config.php:
	 * define( 'STAIPA_SPEGNI', 'prestazioni' );                      spegne tutto il plugin
	 * define( 'STAIPA_SPEGNI', 'prestazioni/script-dove-servono' );  spegne un solo modulo
	 * Più voci separate da virgola; "tutti" spegne tutti i plugin Staipa.
	 */
	public static function spento( $modulo = '' ) {
		if ( ! defined( 'STAIPA_SPEGNI' ) ) {
			return false;
		}
		$lista = array_map( 'trim', explode( ',', (string) STAIPA_SPEGNI ) );
		if ( in_array( 'tutti', $lista, true ) || in_array( self::SLUG, $lista, true ) ) {
			return true;
		}
		return '' !== $modulo && in_array( self::SLUG . '/' . $modulo, $lista, true );
	}

	public static function opzioni() {
		$o = get_option( self::OPTION, array() );
		return is_array( $o ) ? $o : array();
	}

	public static function accesi() {
		$o = self::opzioni();
		$m = isset( $o['moduli'] ) && is_array( $o['moduli'] ) ? $o['moduli'] : array();
		return array_values( array_intersect( $m, array_keys( self::moduli() ) ) );
	}

	/** Elenco dei file di caratteri da scaricare per primi (percorsi relativi al tema). */
	public static function preload() {
		$o     = self::opzioni();
		$testo = isset( $o['preload'] ) ? (string) $o['preload'] : self::PRELOAD_PREDEFINITI;
		return array_values( array_filter( array_map( 'trim', explode( "\n", $testo ) ) ) );
	}

	private static function plugin_attivi() {
		$attivi = (array) get_option( 'active_plugins', array() );
		if ( is_multisite() ) {
			$attivi = array_merge( $attivi, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}
		return $attivi;
	}

	public static function vecchio_attivo( $file ) {
		return '' !== $file && in_array( $file, self::plugin_attivi(), true );
	}

	/** True se il plugin da cui dipende il modulo è attivo (o se il modulo non dipende da nulla). */
	public static function disponibile( $slug ) {
		$m = self::moduli()[ $slug ];
		if ( empty( $m['richiede'] ) ) {
			return true;
		}
		foreach ( self::plugin_attivi() as $file ) {
			if ( 0 === strpos( $file, $m['richiede'][0] ) ) {
				return true;
			}
		}
		return false;
	}

	public static function file_modulo( $slug ) {
		return __DIR__ . '/moduli/' . $slug . '/modulo.php';
	}

	/**
	 * Carica i moduli accesi. Un modulo non si carica se manca il plugin da cui dipende
	 * o finché è attivo il vecchio plugin che sostituisce (si scontrerebbero).
	 */
	public static function carica() {
		if ( self::spento() ) {
			return;
		}
		$accesi = self::accesi();
		foreach ( self::moduli() as $slug => $m ) {
			if ( ! in_array( $slug, $accesi, true ) || self::spento( $slug ) || ! self::disponibile( $slug ) ) {
				continue;
			}
			if ( self::vecchio_attivo( $m['vecchio'] ) ) {
				self::$conflitti[ $slug ] = $m['vecchio'];
				continue;
			}
			require_once self::file_modulo( $slug );
			self::$caricati[ $slug ] = true;
		}
	}

	/**
	 * Lo svuotamento programmato usa un evento del cron di WordPress. Se il modulo
	 * è spento (e il vecchio plugin non c'è più) l'evento non deve restare in giro.
	 */
	public static function pulisci_pianificazione() {
		if ( ! empty( self::$caricati['svuota-cache'] ) || self::vecchio_attivo( self::moduli()['svuota-cache']['vecchio'] ) ) {
			return;
		}
		if ( wp_next_scheduled( 'staipa_clear_cache_event' ) ) {
			wp_unschedule_hook( 'staipa_clear_cache_event' );
		}
	}

	public static function disattivazione() {
		if ( ! self::vecchio_attivo( self::moduli()['svuota-cache']['vecchio'] ) ) {
			wp_unschedule_hook( 'staipa_clear_cache_event' );
		}
		delete_option( 'staipa_cache_scheduler_version' );
	}

	public static function avviso_conflitti() {
		if ( ! self::$conflitti || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		$nomi = array();
		foreach ( self::$conflitti as $slug => $file ) {
			$nomi[] = self::moduli()[ $slug ]['nome'] . ' (disattiva <code>' . esc_html( dirname( $file ) ) . '</code>)';
		}
		echo '<div class="notice notice-warning"><p><strong>Staipa Prestazioni:</strong> questi moduli sono accesi ma restano fermi finché è attivo il vecchio plugin che sostituiscono: ' . wp_kses( implode( '; ', $nomi ), array( 'code' => array() ) ) . '.</p></div>';
	}

	public static function menu() {
		add_options_page( 'Staipa Prestazioni', 'Staipa Prestazioni', 'manage_options', self::PAGE, array( __CLASS__, 'pagina' ) );
	}

	public static function registra() {
		register_setting(
			self::PAGE,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'pulisci' ),
				'default'           => array(),
			)
		);
	}

	public static function pulisci( $valore ) {
		$valore = is_array( $valore ) ? $valore : array();
		$moduli = array();
		if ( isset( $valore['moduli'] ) && is_array( $valore['moduli'] ) ) {
			$moduli = array_values( array_intersect( array_map( 'sanitize_key', $valore['moduli'] ), array_keys( self::moduli() ) ) );
		}
		// I moduli non disponibili non compaiono nel modulo: se erano accesi, restano accesi.
		foreach ( self::accesi() as $slug ) {
			if ( ! self::disponibile( $slug ) && ! in_array( $slug, $moduli, true ) ) {
				$moduli[] = $slug;
			}
		}
		$righe = array();
		$testo = isset( $valore['preload'] ) ? (string) $valore['preload'] : implode( "\n", self::preload() );
		foreach ( explode( "\n", str_replace( "\r", '', $testo ) ) as $riga ) {
			$riga = ltrim( trim( sanitize_text_field( $riga ) ), '/' );
			if ( '' !== $riga && false === strpos( $riga, '..' ) && preg_match( '/\.(woff2?|ttf|otf)$/i', $riga ) ) {
				$righe[] = $riga;
			}
		}
		return array(
			'moduli'  => $moduli,
			'preload' => implode( "\n", array_unique( $righe ) ),
		);
	}

	/** Guida di un modulo: quella scritta qui, oppure la "guida rapida" del vecchio plugin. */
	private static function guida_modulo( $slug ) {
		$m = self::moduli()[ $slug ];
		if ( ! empty( $m['guida'] ) ) {
			return $m['guida'];
		}
		if ( empty( self::$caricati[ $slug ] ) ) {
			return '';
		}
		ob_start();
		do_action( 'after_plugin_row_' . plugin_basename( self::file_modulo( $slug ) ), '', array(), '' );
		$html = (string) ob_get_clean();
		$html = preg_replace( '#<summary[^>]*>.*?</summary>#s', '', $html );
		return trim( wp_kses_post( preg_replace( '#</?(tr|td|details)[^>]*>#', '', $html ) ) );
	}

	public static function url() {
		return admin_url( 'options-general.php?page=' . self::PAGE );
	}

	private static function tema_a_blocchi() {
		return function_exists( 'wp_is_block_theme' ) && wp_is_block_theme();
	}

	public static function pagina() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$accesi = self::accesi();
		$nome   = esc_attr( self::OPTION );
		$mancanti = array();
		?>
		<div class="wrap">
			<h1>Staipa Prestazioni</h1>
			<?php if ( self::spento() ) : ?>
				<div class="notice notice-warning"><p>Il plugin è spento da <code>wp-config.php</code> (costante <code>STAIPA_SPEGNI</code>).</p></div>
			<?php endif; ?>
			<form method="post" action="options.php">
				<?php settings_fields( self::PAGE ); ?>
				<p>Accendi solo i moduli che ti servono: quelli spenti non vengono caricati. Dopo ogni cambio svuota la cache delle pagine.</p>
				<table class="widefat striped" style="max-width:1000px">
					<thead><tr><th style="width:70px">Acceso</th><th>Modulo</th><th style="width:240px">Stato</th></tr></thead>
					<tbody>
					<?php foreach ( self::moduli() as $slug => $m ) : ?>
						<?php
						if ( ! self::disponibile( $slug ) ) {
							$mancanti[ $slug ] = $m;
							continue;
						}
						$on    = in_array( $slug, $accesi, true );
						$stato = $on ? 'Acceso' : 'Spento';
						if ( $on && self::vecchio_attivo( $m['vecchio'] ) ) {
							$stato = 'Fermo: disattiva prima il vecchio plugin <code>' . esc_html( dirname( $m['vecchio'] ) ) . '</code>';
						} elseif ( $on && self::spento( $slug ) ) {
							$stato = 'Spento da wp-config';
						} elseif ( $on && ! empty( $m['tema_blocchi'] ) && ! self::tema_a_blocchi() ) {
							$stato = 'Acceso ma senza effetto: funziona solo con i temi a blocchi';
						}
						?>
						<tr>
							<td><input type="checkbox" id="sp-<?php echo esc_attr( $slug ); ?>" name="<?php echo $nome; ?>[moduli][]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( $on ); ?>></td>
							<td><label for="sp-<?php echo esc_attr( $slug ); ?>"><strong><?php echo esc_html( $m['nome'] ); ?></strong></label><br><?php echo esc_html( $m['descrizione'] ); ?> <a href="#guida-<?php echo esc_attr( $slug ); ?>">Guida</a></td>
							<td><?php echo wp_kses( $stato, array( 'code' => array() ) ); ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<?php if ( $mancanti ) : ?>
					<p style="max-width:1000px"><strong>Non disponibili su questo sito</strong> (compaiono quando installi e attivi il plugin a cui si appoggiano):</p>
					<ul style="list-style:disc;padding-left:20px;max-width:1000px">
						<?php foreach ( $mancanti as $m ) : ?>
							<li><?php echo esc_html( $m['nome'] ); ?>: richiede <strong><?php echo esc_html( $m['richiede'][1] ); ?></strong>.</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>

				<h2>Caratteri da scaricare per primi</h2>
				<p style="max-width:1000px">Usato dal modulo Caratteri veloci. Un file per riga, percorso relativo alla cartella del tema (es. <code>assets/fonts/roboto/Roboto-Regular.woff2</code>). Lascia vuoto per non anticipare nessun carattere.</p>
				<textarea name="<?php echo $nome; ?>[preload]" rows="4" class="large-text code" style="max-width:1000px"><?php echo esc_textarea( implode( "\n", self::preload() ) ); ?></textarea>
				<?php
				$righe = array();
				foreach ( self::preload() as $file ) {
					$c = file_exists( get_stylesheet_directory() . '/' . $file ) || file_exists( get_template_directory() . '/' . $file );
					$righe[] = '<code>' . esc_html( $file ) . '</code> ' . ( $c ? '✓ trovato nel tema' : '✗ non trovato nel tema attivo: viene saltato' );
				}
				if ( $righe ) {
					echo '<p>' . implode( '<br>', $righe ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
				}
				?>
				<?php submit_button( 'Salva' ); ?>
			</form>

			<?php if ( ! empty( self::$caricati['svuota-cache'] ) && isset( $GLOBALS['staipa_prestazioni_svuota_cache'] ) ) : ?>
				<h2 id="date">Date di svuotamento della cache</h2>
				<?php $GLOBALS['staipa_prestazioni_svuota_cache']->settings_page(); ?>
			<?php endif; ?>

			<h2 id="guida">Guida</h2>
			<p style="max-width:1000px"><strong>Emergenza:</strong> in <code>wp-config.php</code>, <code>define( 'STAIPA_SPEGNI', 'prestazioni' );</code> spegne tutto il plugin; <code>define( 'STAIPA_SPEGNI', 'prestazioni/script-dove-servono' );</code> spegne un solo modulo. Più voci separate da virgola; <code>tutti</code> spegne tutti i plugin Staipa.</p>
			<p style="max-width:1000px">Nomi dei moduli per l'interruttore: <?php echo esc_html( implode( ', ', array_keys( self::moduli() ) ) ); ?>.</p>
			<?php foreach ( self::moduli() as $slug => $m ) : ?>
				<div id="guida-<?php echo esc_attr( $slug ); ?>" style="max-width:1000px;background:#fff;border:1px solid #dcdcde;border-radius:6px;padding:2px 16px 10px;margin:0 0 14px">
					<h3><?php echo esc_html( $m['nome'] ); ?><?php echo ! empty( $m['richiede'] ) ? ' <span style="font-weight:400;font-size:13px">(richiede ' . esc_html( $m['richiede'][1] ) . ')</span>' : ''; ?></h3>
					<?php
					$guida = self::guida_modulo( $slug );
					echo '' !== $guida ? $guida : '<p>' . esc_html( $m['descrizione'] ) . '</p><p><em>La guida completa compare qui quando il modulo è acceso.</em></p>'; // phpcs:ignore WordPress.Security.EscapeOutput
					?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	public static function link_azioni( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">Impostazioni</a>' );
		return $links;
	}

	public static function link_meta( $meta, $file ) {
		if ( plugin_basename( __FILE__ ) === $file ) {
			$meta[] = '<a href="' . esc_url( self::url() ) . '#guida">Guida</a>';
		}
		return $meta;
	}
}

Staipa_Prestazioni::init();
