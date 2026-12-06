=== Staipa Prestazioni ===
Contributors: staipa
Tags: performance, font-display, dequeue, cache
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Rende il sito più leggero e veloce, una funzione per interruttore.

== Description ==

Ogni funzione è un modulo da accendere o spegnere in Staipa → Prestazioni, dove c'è anche la guida. I moduli che dipendono da un altro plugin compaiono solo se quel plugin è attivo.

* **Caratteri veloci**: font-display: swap su tutti i caratteri del tema e preload dei caratteri che scrivi nell'elenco (vuoto all'inizio, perché dipendono dal tema).
* **Script dove servono** (temi a blocchi): CSS e JavaScript di spoiler, Contact Form 7, Quotes Llama, GN Publisher, Worth The Read, Very Simple Event List e animazioni AOS solo nelle pagine che li usano; toglie il client REST di WordPress dalle pagine pubbliche; Dashicons e Ivory Search senza bloccare la pagina.
* **MathJax solo dove serve** (richiede Youngwhan's Simple Latex): MathJax solo dove c'è [math].
* **Banner dei cookie con la cache** (richiede WeePie Cookie Allow): il banner compare anche con le pagine in cache.
* **Filtri colore subito** (temi a blocchi): i filtri duotone di WordPress vengono stampati all'inizio della pagina, così immagini e video filtrati non compaiono per un attimo con i colori originali.
* **Svuotamento programmato della cache** (richiede WP Fastest Cache): svuota la cache in date fisse ogni anno alle 3:00.

Emergenza: in wp-config.php `define( 'STAIPA_SPEGNI', 'prestazioni' );` spegne tutto, `'prestazioni/<modulo>'` un solo modulo.

== Changelog ==

= 1.3 =
* Nuovo modulo "Filtri colore subito": stampa i filtri duotone di WordPress all'inizio della pagina, così immagini e video con il filtro colore non compaiono per un attimo con i colori originali.

= 1.2 =
* Le impostazioni sono nel menù **Staipa** della barra laterale dell'amministrazione (Staipa → …), che si apre su Staipa Git Updater. I vecchi indirizzi in Impostazioni e Strumenti portano alla pagina nuova; dopo il salvataggio compare di nuovo "Impostazioni salvate".

= 1.1 =
* Tolto il modulo FSE Pro alleggerito: dipende dal tema e passa nel plugin su misura del tema.
* L'elenco dei caratteri da anticipare parte vuoto invece che con i caratteri di Globetrotter Pro.

= 1.0 =
* Prima versione: riunisce Staipa Caratteri Veloci 1.0.1, Script Dove Servono 1.2, MathJax solo dove serve 1.0, Cookie Banner Cache 1.1, Alleggerisci FSE Pro 1.2 e Fastest Cache Scheduler 1.3.
* L'elenco dei caratteri da anticipare ora si modifica dalle impostazioni.
* Le date di svuotamento della cache sono nella pagina del plugin invece che in Staipa → Cache Scheduler.
