=== Staipa Prestazioni ===
Contributors: staipa
Tags: performance, font-display, dequeue, cache, fse pro
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Rende il sito più leggero e veloce, una funzione per interruttore.

== Description ==

Ogni funzione è un modulo da accendere o spegnere in Impostazioni → Staipa Prestazioni, dove c'è anche la guida. I moduli che dipendono da un altro plugin compaiono solo se quel plugin è attivo.

* **Caratteri veloci**: font-display: swap su tutti i caratteri del tema e preload dei caratteri usati in apertura di pagina (elenco modificabile).
* **Script dove servono** (temi a blocchi): CSS e JavaScript di spoiler, Contact Form 7, Quotes Llama, GN Publisher, Worth The Read, Very Simple Event List e animazioni AOS solo nelle pagine che li usano; toglie il client REST di WordPress dalle pagine pubbliche; Dashicons e Ivory Search senza bloccare la pagina.
* **MathJax solo dove serve** (richiede Youngwhan's Simple Latex): MathJax solo dove c'è [math].
* **Banner dei cookie con la cache** (richiede WeePie Cookie Allow): il banner compare anche con le pagine in cache.
* **FSE Pro alleggerito** (richiede FSE Pro): script di FSE Pro solo dove servono, mai i file dell'editor.
* **Svuotamento programmato della cache** (richiede WP Fastest Cache): svuota la cache in date fisse ogni anno alle 3:00.

Emergenza: in wp-config.php `define( 'STAIPA_SPEGNI', 'prestazioni' );` spegne tutto, `'prestazioni/<modulo>'` un solo modulo.

== Changelog ==

= 1.0 =
* Prima versione: riunisce Staipa Caratteri Veloci 1.0.1, Script Dove Servono 1.2, MathJax solo dove serve 1.0, Cookie Banner Cache 1.1, Alleggerisci FSE Pro 1.2 e Fastest Cache Scheduler 1.3.
* L'elenco dei caratteri da anticipare ora si modifica dalle impostazioni.
* Le date di svuotamento della cache sono nella pagina del plugin invece che in Impostazioni → Cache Scheduler.
