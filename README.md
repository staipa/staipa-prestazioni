# Staipa Prestazioni

Plugin WordPress che rende il sito più leggero e veloce. Ogni funzione è un **modulo** con il suo interruttore in **Staipa → Prestazioni**, dove trovi anche la guida.

I moduli che si appoggiano a un altro plugin compaiono tra quelli attivabili solo se quel plugin è installato e attivo.

| Modulo | Cosa fa | Richiede |
|---|---|---|
| `caratteri-veloci` | `font-display: swap` su tutti i caratteri del tema e preload dei caratteri che scrivi nell'elenco (vuoto all'inizio: dipendono dal tema) | tema con theme.json |
| `script-dove-servono` | CSS e JS di spoiler, Contact Form 7, Quotes Llama, GN Publisher, Worth The Read, Very Simple Event List e animazioni AOS solo nelle pagine che li usano; toglie `wp-api` dalle pagine pubbliche; Dashicons e Ivory Search caricati senza bloccare la pagina | tema a blocchi |
| `mathjax` | MathJax solo negli articoli che contengono `[math]` | Youngwhan's Simple Latex |
| `banner-cookie` | Il banner dei cookie funziona anche con le pagine in cache (codice di sicurezza scaduto) | WeePie Cookie Allow |
| `svuota-cache` | Svuota tutta la cache in date fisse ogni anno alle 3:00 | WP Fastest Cache |
| `filtri-subito` | Filtri colore (duotone) stampati all'inizio della pagina: immagini e video filtrati non compaiono per un attimo con i colori originali | (tema a blocchi) |

## Emergenza

In `wp-config.php`:

```php
define( 'STAIPA_SPEGNI', 'prestazioni' );                      // spegne tutto il plugin
define( 'STAIPA_SPEGNI', 'prestazioni/script-dove-servono' );  // spegne un solo modulo
```

Più voci separate da virgola; `tutti` spegne tutti i plugin Staipa.

## Da dove viene

Riunisce cinque plugin separati, ora archiviati: Staipa Caratteri Veloci, Staipa Script Dove Servono, Staipa MathJax solo dove serve, Staipa Cookie Banner Cache, Staipa Fastest Cache Scheduler. Dalla 1.1 l'alleggerimento di FSE Pro (plugin richiesto dai temi del suo produttore) e il preload dei caratteri di Globetrotter Pro sono nel plugin su misura del tema. Usa le stesse impostazioni (le date di svuotamento restano nell'opzione `staipa_cache_dates`). Finché uno dei vecchi plugin è attivo, il modulo corrispondente resta fermo.

## Menù Staipa

Le impostazioni sono nella voce **Staipa** della barra laterale dell'amministrazione, condivisa da tutti i plugin Staipa e aperta su Staipa Git Updater. Il menù è nel file `staipa-menu.php`, uguale in ogni plugin: vale la prima copia caricata. I vecchi indirizzi (Impostazioni → …, Strumenti → …) portano alla pagina nuova.

## Aggiornamenti

Si aggiorna da GitHub con [Staipa Git Updater](https://github.com/staipa/staipa-git-updater).
